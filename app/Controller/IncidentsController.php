<?php

namespace app\Controller;

use app\IncidentImpact;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class IncidentsController extends RapiEntityController
{
    private const EXPORT_COLUMNS = [
        ['name' => 'id', 'label' => 'ID Kejadian'],
        ['name' => 'title', 'label' => 'Nama Kejadian'],
        ['name' => 'category', 'label' => 'Kategori'],
        ['name' => 'dateOccurred', 'label' => 'Waktu Kejadian'],
        ['name' => 'status', 'label' => 'Status'],
        ['name' => 'severityLevel', 'label' => 'Tingkat Keparahan'],
        ['name' => 'locationAddress', 'label' => 'Alamat'],
        ['name' => 'latitude', 'label' => 'Latitude'],
        ['name' => 'longitude', 'label' => 'Longitude'],
        ['name' => 'reporterName', 'label' => 'Nama Pelapor'],
        ['name' => 'reporterCallsign', 'label' => 'Callsign Pelapor'],
        ['name' => 'reporterPhone', 'label' => 'Telepon Pelapor'],
        ['name' => 'victimsSummary', 'label' => 'Ringkasan Korban'],
        ['name' => 'victimNames', 'label' => 'Nama Korban'],
        ['name' => 'priorityNeeds', 'label' => 'Kebutuhan Prioritas'],
        ['name' => 'damagedFacilities', 'label' => 'Fasilitas Rusak'],
        ['name' => 'impactedLivelihoods', 'label' => 'Mata Pencaharian Terdampak'],
        ['name' => 'conditionUpdates', 'label' => 'Update Kondisi'],
        ['name' => 'media', 'label' => 'Foto/Video'],
        ['name' => 'createdAt', 'label' => 'Dibuat'],
        ['name' => 'updatedAt', 'label' => 'Diperbarui'],
    ];

    public function __construct()
    {
        $this->judul = 'Incidents';
        $this->allowedWhere = ['id', 'category', 'status', 'severityLevel', 'reporterMemberId', 'createdBy', 'createdRole'];
        $this->selectFilter = [];
        $this->fulltext = '`title`, `category`, `description`, `status`, `severityLevel`, `reporterCallsign`, `reporterName`';
        $this->mainModel = 'app\\Model\\Incident';
        $this->hapusHuruf = [];
        $this->formatUang = [];
        $this->except = [];
        $this->exceptExcel = [];
        $this->tambahan = ['files' => [], 'select' => [], 'options' => []];
        $this->Icon = 'fa fa-exclamation-triangle';
        $this->Link = 'Incidents';
        $this->files = [];
        $this->SortBy = 'createdAt';
        $this->selectWhere = [];
        $this->jsonFields = [
            'location',
            'victimsSummary',
            'taggedMemberIds',
            'damagedFacilities',
            'impactedLivelihoods',
            'conditionUpdates',
        ];
        $this->memberScopedMutations = true;
    }

    public function setModelBefore($model)
    {
        $variant = $this->requestValue('variant');

        if ($variant === 'active') {
            $model = $this->addCondition($model, 'incidents.status != ?', 'completed');
        }

        if ($variant === 'critical') {
            $model = $this->addCondition($model, 'incidents.severityLevel = ? AND incidents.status != ?', 'high', 'completed');
        }

        $date = $this->requestValue('date');
        $dateFrom = $this->requestValue('dateFrom') ?: $date;
        $dateTo = $this->requestValue('dateTo') ?: $date;

        if ($dateFrom) {
            $model = $this->addCondition($model, 'LEFT(incidents.dateOccurred, 10) >= ?', $dateFrom);
        }

        if ($dateTo) {
            $model = $this->addCondition($model, 'LEFT(incidents.dateOccurred, 10) <= ?', $dateTo);
        }

        $model = $this->addInCondition($model, 'incidents.category', $this->csvValues($this->requestValue('categories')));
        $model = $this->addInCondition($model, 'incidents.severityLevel', $this->csvValues($this->requestValue('severities')));
        $model = $this->addInCondition($model, 'incidents.status', $this->csvValues($this->requestValue('statuses')));
        $model = $this->addInCondition($model, "JSON_UNQUOTE(JSON_EXTRACT(incidents.location, '$.province'))", $this->csvValues($this->requestValue('province')));
        $model = $this->addInCondition($model, "JSON_UNQUOTE(JSON_EXTRACT(incidents.location, '$.city'))", $this->csvValues($this->requestValue('city')));

        $districts = array_merge(
            $this->csvValues($this->requestValue('districts')),
            $this->csvValues($this->requestValue('district'))
        );
        $model = $this->addInCondition($model, "JSON_UNQUOTE(JSON_EXTRACT(incidents.location, '$.district'))", $districts);

        return $model;
    }

    public function afterDelete($data, $model): void
    {
        $db = $model->getDB();
        $remainingIncidents = $db->safeQuery(
            'SELECT COUNT(*) AS total FROM `incidents` WHERE `deletedAt` IS NULL'
        );

        if ((int) ($remainingIncidents[0]->total ?? 0) > 0) {
            return;
        }

        // When the final incident is removed, clear every stored map-marker
        // layer as requested. The API CRUD transaction keeps this cascade
        // atomic with the incident soft delete.
        $now = date('Y-m-d H:i:s');
        foreach (['shelters', 'evacuation_points', 'custom_markers'] as $table) {
            $db->safeQuery(
                "UPDATE `{$table}` SET `deletedAt` = ?, `updatedAt` = ? WHERE `deletedAt` IS NULL",
                [$now, $now]
            );
        }
    }

    public function BeforeInsert($model, $Request)
    {
        $Request = parent::BeforeInsert($model, $Request);
        $this->normalizeImpactInput($Request);
        return $Request;
    }

    public function BeforeUpdate($model, $Request)
    {
        $current = $this->decodeValue($Request->cek['conditionUpdates'] ?? []);
        $input = $Request->input ?? (object) [];

        if (property_exists($input, 'conditionUpdates')) {
            $incoming = $this->decodeValue($input->conditionUpdates);
            if (count($incoming) < count($current)) {
                throw new \InvalidArgumentException('Update kondisi bersifat append-only.');
            }

            foreach ($current as $index => $row) {
                if ($this->conditionSignature($row) !== $this->conditionSignature($incoming[$index] ?? null)) {
                    throw new \InvalidArgumentException('Riwayat update kondisi lama tidak boleh diubah.');
                }
            }

            $actor = $this->currentActor();
            $append = array_slice($incoming, count($current));
            $normalizedAppend = IncidentImpact::conditionUpdates($append, $actor);
            $input->conditionUpdates = array_merge($current, $normalizedAppend);
        }

        $this->normalizeImpactInput($Request);
        return parent::BeforeUpdate($model, $Request);
    }

    private function normalizeImpactInput($Request): void
    {
        if (!isset($Request->input)) {
            return;
        }

        if (property_exists($Request->input, 'damagedFacilities')) {
            $Request->input->damagedFacilities = IncidentImpact::facilities($this->decodeValue($Request->input->damagedFacilities));
        }
        if (property_exists($Request->input, 'impactedLivelihoods')) {
            $Request->input->impactedLivelihoods = IncidentImpact::livelihoods($this->decodeValue($Request->input->impactedLivelihoods));
        }
        if (property_exists($Request->input, 'photoUrl') && $Request->input->photoUrl === '') {
            // RapiEntityModel filters empty strings from update payloads. Use
            // NULL so an explicit media removal can clear the legacy primary
            // photo reference as well as its related row.
            $Request->input->photoUrl = null;
        }
        if (property_exists($Request->input, 'conditionUpdates') && !property_exists($Request, 'cek')) {
            $Request->input->conditionUpdates = IncidentImpact::conditionUpdates(
                $this->decodeValue($Request->input->conditionUpdates),
                $this->currentActor()
            );
        }
    }

    private function decodeValue($value): array
    {
        if (is_array($value) || is_object($value)) {
            // JSON requests may arrive as an array containing stdClass rows.
            // Re-encode/decode once so nested impact and condition rows have
            // one predictable associative-array shape for validation.
            return json_decode(json_encode($value), true) ?: [];
        }
        if (is_string($value) && trim($value) !== '') {
            $decoded = json_decode($value, true);
            return is_array($decoded) ? $decoded : [];
        }
        return [];
    }

    private function conditionSignature($row): string
    {
        if (is_object($row)) {
            $row = json_decode(json_encode($row), true) ?: [];
        }

        if (!is_array($row)) {
            return '';
        }

        // Compare only the append-only business fields. Actor metadata is
        // server-owned, and associative JSON key order must not make an
        // unchanged history look modified during an incident edit.
        $signature = [
            'id' => (string) ($row['id'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
            'occurredAt' => (string) ($row['occurredAt'] ?? ''),
        ];

        if (array_key_exists('notes', $row)) {
            $signature['notes'] = (string) ($row['notes'] ?? '');
        }

        if (array_key_exists('mediaIds', $row)) {
            $mediaIds = is_array($row['mediaIds']) ? array_values(array_map('strval', $row['mediaIds'])) : [];
            sort($mediaIds);
            $signature['mediaIds'] = $mediaIds;
        }

        return json_encode($signature, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
    }

    private function currentActor(): array
    {
        $user = $_SESSION['admin'] ?? null;
        $id = (string) ($user->id ?? 'system');
        $label = (string) ($user->displayLabel ?? $user->display_label ?? $user->name ?? $user->email ?? $id);
        $callsign = (string) ($user->callsign ?? $user->callSign ?? '');
        $actor = ['id' => $id, 'label' => $label !== '' ? $label : 'Petugas'];
        if ($callsign !== '') {
            $actor['callsign'] = $callsign;
        }
        return $actor;
    }

    private function csvValues($value)
    {
        if (empty($value)) {
            return [];
        }

        if (is_array($value)) {
            return array_values(array_filter($value, fn($item) => $item !== null && $item !== ''));
        }

        return array_values(array_filter(array_map('trim', explode(',', $value)), fn($item) => $item !== ''));
    }

    private function addInCondition($model, $column, $values)
    {
        if (empty($values)) {
            return $model;
        }

        $where = $model->getStatement();
        $where->in("{$column} IN (?*)", $values);
        $model->setStatement($where);

        return $model;
    }

    public function setExportFields($fields)
    {
        return collect(self::EXPORT_COLUMNS)->map(function ($column) {
            return (object) [
                'name' => $column['name'],
                'label' => $column['label'],
            ];
        });
    }

    public function exportXLSX($data)
    {
        try {
            $request = is_array($data['request'] ?? null) ? $data['request'] : [];
            $loggedFilters = [];
            foreach (['q', 'dateFrom', 'dateTo', 'categories', 'severities', 'statuses', 'districts', 'SortBy', 'SortWith', 'limit'] as $key) {
                if (array_key_exists($key, $request)) {
                    $loggedFilters[$key] = $request[$key];
                }
            }

            $this->GetDB()->insert('log', [
                'tipe' => 'Normal',
                'entitas' => 'incidents',
                'aksi' => 'Export Excel',
                'tambahan' => json_encode([
                    'filters' => $loggedFilters,
                    'rowCount' => count($data['data'] ?? []),
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR),
                'idAnggota' => $_SESSION['admin']->id ?? null,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $error) {
            // Audit logging must never prevent an authorized export from completing.
        }

        $spreadsheet = new Spreadsheet();
        $temporaryPath = tempnam(sys_get_temp_dir(), 'rapi-incidents-export-');
        if ($temporaryPath === false) {
            throw new \RuntimeException('Tidak dapat menyiapkan file export sementara.');
        }

        try {
            $processed = $this->setModelForExcel($data['data']);
            $incidentRows = [];
            $incidentIds = [];
            foreach ($processed as $row) {
                $incidentRows[] = $this->valuesForFields($row, self::EXPORT_COLUMNS);
                $incidentIds[] = (string) ($row->id ?? '');
            }

            $metadata = [
                ['Tanggal Export', date('d/m/Y H:i:s')],
            ];
            foreach ($data['filter'] as $filter) {
                $value = $data['request'][$filter->name] ?? '-';
                $metadata[] = [$filter->label, is_array($value) ? implode(', ', $value) : $value];
            }
            $metadata[] = ['Pencarian', $data['request']['q'] ?? '-'];
            $metadata[] = ['Urut Berdasarkan', $data['request']['SortBy'] ?? '-'];
            $metadata[] = ['Urut Dengan', $data['request']['SortWith'] ?? '-'];
            $metadata[] = ['Limit Data', $data['request']['limit'] ?? '-'];

            $incidentSheet = $spreadsheet->getActiveSheet();
            $incidentSheet->setTitle('Incidents');
            $this->writeStyledExcelTable(
                $incidentSheet,
                'Export Data Incidents',
                array_map(fn($field) => $field['label'], self::EXPORT_COLUMNS),
                $incidentRows,
                $metadata
            );

            $incidentIds = array_values(array_filter(array_unique($incidentIds)));
            $victims = $this->fetchRelatedRows('victims', ['id', 'incidentId', 'fullName', 'ageRange', 'gender', 'conditionStatus', 'evacuationLocation', 'notes', 'createdAt', 'updatedAt'], $incidentIds);
            $needs = $this->fetchRelatedRows('needs', ['id', 'incidentId', 'category', 'itemName', 'quantityRequired', 'unit', 'quantityFulfilled', 'priorityLevel', 'notes', 'createdAt', 'updatedAt'], $incidentIds);
            $photos = $this->fetchRelatedRows('photos', ['id', 'incidentId', 'url', 'caption', 'mediaType', 'mimeType', 'durationSeconds', 'thumbnailUrl', 'uploadedAt', 'uploadedBy'], $incidentIds);

            $detailSheets = [
                [
                    'name' => 'Victims',
                    'headers' => ['Incident ID', 'ID', 'Nama', 'Rentang Usia', 'Gender', 'Kondisi', 'Lokasi Evakuasi', 'Catatan', 'Dibuat', 'Diperbarui'],
                    'rows' => array_map(fn($row) => [$row->incidentId ?? '', $row->id ?? '', $row->fullName ?? '', $row->ageRange ?? '', $row->gender ?? '', $row->conditionStatus ?? '', $row->evacuationLocation ?? '', $row->notes ?? '', $row->createdAt ?? '', $row->updatedAt ?? ''], $victims),
                ],
                [
                    'name' => 'Needs',
                    'headers' => ['Incident ID', 'ID', 'Kategori', 'Nama Kebutuhan', 'Jumlah', 'Satuan', 'Terpenuhi', 'Prioritas', 'Catatan', 'Dibuat', 'Diperbarui'],
                    'rows' => array_map(fn($row) => [$row->incidentId ?? '', $row->id ?? '', $row->category ?? '', $row->itemName ?? '', $row->quantityRequired ?? '', $row->unit ?? '', $row->quantityFulfilled ?? '', $row->priorityLevel ?? '', $row->notes ?? '', $row->createdAt ?? '', $row->updatedAt ?? ''], $needs),
                ],
                [
                    'name' => 'Facilities',
                    'headers' => ['Incident ID', 'ID', 'Kategori', 'Nama', 'Tingkat Kerusakan', 'Jumlah', 'Status Operasional', 'Status Pemulihan', 'Catatan'],
                    'rows' => $this->impactSheetRows($processed, 'damagedFacilities', false),
                ],
                [
                    'name' => 'Livelihoods',
                    'headers' => ['Incident ID', 'ID', 'Kategori', 'Nama', 'Tingkat Dampak', 'Orang Terdampak', 'Status Pemulihan', 'Catatan'],
                    'rows' => $this->impactSheetRows($processed, 'impactedLivelihoods', true),
                ],
                [
                    'name' => 'Condition Updates',
                    'headers' => ['Incident ID', 'ID', 'Status', 'Waktu', 'Actor ID', 'Actor Label', 'Callsign', 'Catatan'],
                    'rows' => $this->conditionSheetRows($processed),
                ],
                [
                    'name' => 'Media',
                    'headers' => ['Incident ID', 'ID', 'Jenis', 'MIME', 'Durasi (detik)', 'Caption', 'Media Key', 'Thumbnail Key', 'Waktu Upload', 'Uploader'],
                    'rows' => array_map(fn($row) => [$row->incidentId ?? '', $row->id ?? '', $row->mediaType ?? 'photo', $row->mimeType ?? '', $row->durationSeconds ?? '', $row->caption ?? '', $row->url ?? '', $row->thumbnailUrl ?? '', $row->uploadedAt ?? '', $row->uploadedBy ?? ''], $photos),
                ],
            ];

            foreach ($detailSheets as $detail) {
                $sheet = $spreadsheet->createSheet();
                $sheet->setTitle($detail['name']);
                $this->writeStyledExcelTable(
                    $sheet,
                    "Detail {$detail['name']}",
                    $detail['headers'],
                    $detail['rows'],
                    [
                        ['Scope', 'Mengikuti filter sheet Incidents'],
                        ['Jumlah Baris Data', (string) count($detail['rows'])],
                    ]
                );
            }

            $writer = new Xlsx($spreadsheet);
            $writer->setPreCalculateFormulas(false);
            $writer->save($temporaryPath);
            $filename = 'incidents-' . date('Ymd-His') . '.xlsx';
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: no-store, no-cache, must-revalidate');
            header('Pragma: no-cache');
            header('Content-Length: ' . (string) filesize($temporaryPath));
            readfile($temporaryPath);
        } finally {
            if (is_file($temporaryPath)) @unlink($temporaryPath);
            $spreadsheet->disconnectWorksheets();
        }
    }

    private function valuesForFields($row, array $fields): array
    {
        return array_map(fn($field) => $row->{$field['name']} ?? '', $fields);
    }

    private function impactSheetRows($rows, string $field, bool $livelihood): array
    {
        $output = [];
        foreach ($rows as $row) {
            $items = $this->decodeJsonValue($row->{$field} ?? null);
            foreach (is_array($items) ? $items : [] as $item) {
                $item = is_object($item) ? (array) $item : $item;
                if (!is_array($item)) continue;
                $actor = (string) ($row->id ?? '');
                $output[] = $livelihood
                    ? [$actor, $item['id'] ?? '', $item['category'] ?? '', $item['name'] ?? '', $item['impactLevel'] ?? '', $item['affectedPeople'] ?? '', $item['recoveryStatus'] ?? '', $item['notes'] ?? '']
                    : [$actor, $item['id'] ?? '', $item['category'] ?? '', $item['name'] ?? '', $item['damageLevel'] ?? '', $item['quantity'] ?? '', $item['operationalStatus'] ?? '', $item['recoveryStatus'] ?? '', $item['notes'] ?? ''];
            }
        }
        return $output;
    }

    private function conditionSheetRows($rows): array
    {
        $output = [];
        foreach ($rows as $row) {
            $items = $this->decodeJsonValue($row->conditionUpdates ?? null);
            foreach (is_array($items) ? $items : [] as $item) {
                $item = is_object($item) ? (array) $item : $item;
                if (!is_array($item)) continue;
                $actor = is_array($item['actor'] ?? null) ? $item['actor'] : [];
                $output[] = [$row->id ?? '', $item['id'] ?? '', $item['status'] ?? '', $item['occurredAt'] ?? '', $actor['id'] ?? '', $actor['label'] ?? ($item['updatedBy'] ?? ''), $actor['callsign'] ?? '', $item['notes'] ?? ''];
            }
        }
        return $output;
    }

    public function setModelForExcel($data)
    {
        $rows = collect($data);
        $incidentIds = $rows
            ->map(fn($row) => $row->id ?? null)
            ->filter(fn($id) => $id !== null && $id !== '')
            ->values()
            ->all();

        if (empty($incidentIds)) {
            return $rows;
        }

        $victims = $this->fetchRelatedRows('victims', ['incidentId', 'fullName'], $incidentIds);
        $needs = $this->fetchRelatedRows('needs', ['incidentId', 'itemName', 'priorityLevel', 'quantityRequired', 'quantityFulfilled', 'unit'], $incidentIds);
        $photos = $this->fetchRelatedRows('photos', ['incidentId', 'url', 'caption', 'uploadedAt', 'mediaType'], $incidentIds);

        $victimsByIncident = $this->groupByIncident($victims);
        $needsByIncident = $this->groupByIncident($needs);
        $photosByIncident = $this->groupByIncident($photos);

        return $rows->map(function ($row) use ($victimsByIncident, $needsByIncident, $photosByIncident) {
            $incidentId = (string) ($row->id ?? '');
            $location = $this->decodeJsonValue($row->location ?? null);
            $victimRows = $victimsByIncident[$incidentId] ?? [];
            $needRows = $needsByIncident[$incidentId] ?? [];
            $photoRows = $photosByIncident[$incidentId] ?? [];

            $row->locationAddress = $this->readValue($location, 'fullAddress');
            $row->latitude = $this->readValue($location, 'latitude');
            $row->longitude = $this->readValue($location, 'longitude');
            $row->reporterPhone = $row->reporterManualPhone ?? '';
            $row->victimNames = implode('; ', array_values(array_filter(array_map(
                fn($victim) => (string) ($victim->fullName ?? ''),
                $victimRows
            ))));
            $row->priorityNeeds = implode('; ', array_values(array_filter(array_map(
                fn($need) => $this->formatNeedForExport($need),
                $needRows
            ))));
            $row->media = implode('; ', array_values(array_filter(array_map(
                fn($photo) => $this->formatMediaForExport($photo),
                $photoRows
            ))));
            $row->victimsSummary = $this->jsonForExport($row->victimsSummary ?? null);
            $row->damagedFacilities = $this->jsonForExport($row->damagedFacilities ?? null);
            $row->impactedLivelihoods = $this->jsonForExport($row->impactedLivelihoods ?? null);
            $row->conditionUpdates = $this->jsonForExport($row->conditionUpdates ?? null);

            return $row;
        });
    }

    private function fetchRelatedRows($table, array $columns, array $incidentIds)
    {
        if (empty($incidentIds)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($incidentIds), '?'));
        $columnSql = implode(', ', array_map(fn($column) => "`{$column}`", $columns));

        try {
            return $this->GetDB()->safeQuery(
                "SELECT {$columnSql} FROM `{$table}` WHERE `incidentId` IN ({$placeholders})",
                $incidentIds
            );
        } catch (\Throwable $error) {
            if ($table !== 'photos') {
                throw $error;
            }

            return $this->GetDB()->safeQuery(
                "SELECT `incidentId`, `url`, `caption`, `uploadedAt` FROM `photos` WHERE `incidentId` IN ({$placeholders})",
                $incidentIds
            );
        }
    }

    private function groupByIncident(array $rows)
    {
        $grouped = [];
        foreach ($rows as $row) {
            $key = (string) ($row->incidentId ?? '');
            $grouped[$key][] = $row;
        }

        return $grouped;
    }

    private function decodeJsonValue($value)
    {
        if (is_object($value) || is_array($value)) {
            return $value;
        }

        if (!is_string($value) || trim($value) === '') {
            return [];
        }

        $decoded = json_decode($value, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : [];
    }

    private function readValue($value, $key)
    {
        if (is_array($value)) {
            return $value[$key] ?? '';
        }

        return is_object($value) ? ($value->{$key} ?? '') : '';
    }

    private function jsonForExport($value)
    {
        if ($value === null || $value === '' || $value === []) {
            return '';
        }

        if (is_string($value)) {
            $decoded = json_decode($value);
            if (json_last_error() === JSON_ERROR_NONE) {
                $value = $decoded;
            }
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
    }

    private function formatNeedForExport($need)
    {
        $item = trim((string) ($need->itemName ?? ''));
        if ($item === '') {
            return '';
        }

        $priority = (string) ($need->priorityLevel ?? '');
        $required = (string) ($need->quantityRequired ?? '0');
        $fulfilled = (string) ($need->quantityFulfilled ?? '0');
        $unit = (string) ($need->unit ?? '');
        $priorityLabel = $priority !== '' ? " [{$priority}]" : '';
        $quantityLabel = "{$fulfilled}/{$required}";
        $unitLabel = $unit !== '' ? " {$unit}" : '';

        return "{$item}{$priorityLabel} {$quantityLabel}{$unitLabel}";
    }

    private function formatMediaForExport($photo)
    {
        $url = trim((string) ($photo->url ?? ''));
        $caption = trim((string) ($photo->caption ?? ''));
        $mediaType = trim((string) ($photo->mediaType ?? ''));
        if ($url === '' && $caption === '' && $mediaType === '') {
            return '';
        }

        $typeLabel = $mediaType !== '' ? "[{$mediaType}] " : '';
        return $typeLabel . ($caption !== '' ? $caption . ' - ' : '') . $url;
    }
}
