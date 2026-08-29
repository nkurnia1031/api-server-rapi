<?php

namespace app\Controller;

use app\IncidentImpact;
use InvalidArgumentException;
use Throwable;

/**
 * Aggregate write boundary for the Lapor Kejadian workflow.
 *
 * The legacy frontend used several independent CRUD requests. This endpoint
 * keeps the report and its child records in one database transaction and uses
 * the client incident id as an idempotency key for safe retries.
 */
class IncidentReportsController extends \app\Controller
{
    private const MAX_PHOTO_BYTES = 5242880;
    private const MAX_VIDEO_BYTES = 52428800;
    private const MAX_VIDEO_SECONDS = 120;

    /** @var array<string, array<string, true>> */
    private array $columnCache = [];

    /**
     * Accept a multipart report submission.
     *
     * The JSON field is named `report`; uploaded images use `photos[]`.
     */
    public function Submit($Request, $Session, $blade)
    {
        header('Content-Type: application/json');

        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST') {
            http_response_code(405);
            echo json_encode(['status' => false, 'data' => ['msg' => 'Metode request tidak didukung.']]);
            return;
        }

        $uploadedPaths = [];
        $incidentId = null;

        try {
            $user = $Session['admin'] ?? ($_SESSION['admin'] ?? null);
            if (!$user) {
                throw new InvalidArgumentException('Sesi tidak ditemukan.');
            }

            $payload = $this->decodePayload($Request);
            $incidentId = $this->requiredId($payload['incident']['id'] ?? null, 'incident.id');
            $db = $this->GetDB();

            // A committed request that lost its response is a successful retry.
            $existing = $db->safeQuery(
                'SELECT * FROM `incidents` WHERE `id` = ? LIMIT 1',
                [$incidentId]
            );
            if (!empty($existing)) {
                $this->respond(true, ['msg' => 'Laporan sudah tersimpan.', 'data' => $existing[0], 'idempotent' => true]);
                return;
            }

            $db->beginTransaction();

            try {
                $now = date('Y-m-d H:i:s');
                $actorId = (string) ($user->id ?? '');
                $actorRole = (string) ($user->role ?? '');

                if ($actorId === '' || !in_array($actorRole, ['admin', 'member'], true)) {
                    throw new InvalidArgumentException('Sesi tidak memiliki izin submit laporan.');
                }

                $incident = $this->incidentRow($payload['incident'], $incidentId, $actorId, $actorRole, $now);
                $db->insert('incidents', $this->filterColumns($db, 'incidents', $incident));

                foreach ($this->childRows($payload['activities'] ?? [], 'activity', $incidentId, $actorId, $now) as $activity) {
                    $db->insert('activity_logs', $this->filterColumns($db, 'activity_logs', $activity));
                }

                foreach ($this->childRows($payload['victims'] ?? [], 'victim', $incidentId, $actorId, $now) as $victim) {
                    $db->insert('victims', $this->filterColumns($db, 'victims', $victim));
                }

                foreach ($this->childRows($payload['needs'] ?? [], 'need', $incidentId, $actorId, $now) as $need) {
                    $db->insert('needs', $this->filterColumns($db, 'needs', $need));
                }

                $photos = $this->storePhotos(
                    $db,
                    is_array($payload['photos'] ?? null) ? $payload['photos'] : [],
                    $incidentId,
                    $actorId,
                    $now,
                    $uploadedPaths
                );

                foreach ($photos as $photo) {
                    $db->insert('photos', $this->filterColumns($db, 'photos', $photo));
                }

                if (!empty($photos[0]['url'])) {
                    $db->update(
                        'incidents',
                        $this->filterColumns($db, 'incidents', ['photoUrl' => $photos[0]['url'], 'updatedAt' => $now]),
                        ['id' => $incidentId]
                    );
                    $incident['photoUrl'] = $photos[0]['url'];
                    $incident['updatedAt'] = $now;
                }

                $db->commit();
            } catch (Throwable $error) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }

                $this->removeUploadedFiles($uploadedPaths);

                // A concurrent retry may have committed the same id while
                // this transaction was in progress. Treat that duplicate as
                // a successful idempotent replay instead of a 500 response.
                $existingAfterFailure = $db->safeQuery(
                    'SELECT * FROM `incidents` WHERE `id` = ? LIMIT 1',
                    [$incidentId]
                );
                if (!empty($existingAfterFailure)) {
                    $this->respond(true, [
                        'msg' => 'Laporan sudah tersimpan.',
                        'data' => $existingAfterFailure[0],
                        'idempotent' => true,
                    ]);
                    return;
                }

                throw $error;
            }

            $this->respond(true, [
                'msg' => 'Laporan berhasil disimpan.',
                'data' => $incident,
                'idempotent' => false,
            ]);
        } catch (InvalidArgumentException $error) {
            $this->removeUploadedFiles($uploadedPaths);
            http_response_code(422);
            $this->respond(false, ['msg' => $error->getMessage()]);
        } catch (Throwable $error) {
            $this->removeUploadedFiles($uploadedPaths);
            error_log('Incident report aggregate submit failed' . ($incidentId ? " for {$incidentId}" : ''));
            http_response_code(500);
            $this->respond(false, ['msg' => 'Laporan belum dapat disimpan secara utuh. Silakan coba lagi.']);
        }
    }

    private function decodePayload($Request): array
    {
        $raw = $Request->report ?? null;

        if (is_array($raw)) {
            $payload = $raw;
        } elseif (is_object($raw)) {
            $payload = json_decode(json_encode($raw), true);
        } elseif (is_string($raw) && trim($raw) !== '') {
            $payload = json_decode($raw, true);
        } else {
            $payload = null;
        }

        if (!is_array($payload) || !is_array($payload['incident'] ?? null)) {
            throw new InvalidArgumentException('Payload laporan tidak valid.');
        }

        return $payload;
    }

    private function incidentRow(array $input, string $incidentId, string $actorId, string $actorRole, string $now): array
    {
        $location = $input['location'] ?? null;
        $victimsSummary = $input['victimsSummary'] ?? null;

        if (!is_array($location) || !is_array($victimsSummary)) {
            throw new InvalidArgumentException('Lokasi dan ringkasan korban wajib berbentuk object.');
        }

        return [
            'id' => $incidentId,
            'title' => $this->requiredText($input['title'] ?? null, 'Judul kejadian'),
            'category' => $this->requiredText($input['category'] ?? null, 'Kategori kejadian'),
            'description' => $this->text($input['description'] ?? ''),
            'location' => $this->json($location, 'Lokasi kejadian'),
            'dateOccurred' => $this->requiredText($input['dateOccurred'] ?? null, 'Waktu kejadian'),
            'status' => $this->requiredText($input['status'] ?? null, 'Status kejadian'),
            'severityLevel' => $this->requiredText($input['severityLevel'] ?? null, 'Tingkat keparahan'),
            'victimsSummary' => $this->json($victimsSummary, 'Ringkasan korban'),
            'reporterMemberId' => $this->nullableText($input['reporterMemberId'] ?? null),
            'reporterManualName' => $this->nullableText($input['reporterManualName'] ?? null),
            'reporterManualCallsign' => $this->nullableText($input['reporterManualCallsign'] ?? null),
            'reporterManualPhone' => $this->nullableText($input['reporterManualPhone'] ?? null),
            'reporterCallsign' => $this->text($input['reporterCallsign'] ?? ''),
            'reporterName' => $this->text($input['reporterName'] ?? ''),
            'photoUrl' => $this->nullableText($input['photoUrl'] ?? null),
            'damagedFacilities' => $this->json(IncidentImpact::facilities($input['damagedFacilities'] ?? []), 'Fasilitas rusak'),
            'impactedLivelihoods' => $this->json(IncidentImpact::livelihoods($input['impactedLivelihoods'] ?? []), 'Mata pencaharian terdampak'),
            'conditionUpdates' => $this->json(IncidentImpact::conditionUpdates($input['conditionUpdates'] ?? [], $this->actor($actorId, $actorRole)), 'Update kondisi'),
            'createdBy' => $actorId,
            'createdRole' => $actorRole,
            'taggedMemberIds' => $this->json($input['taggedMemberIds'] ?? [], 'Tag anggota'),
            'createdAt' => $now,
            'updatedAt' => $now,
        ];
    }

    private function childRows(array $rows, string $type, string $incidentId, string $actorId, string $now): array
    {
        $output = [];

        foreach ($rows as $index => $input) {
            if (!is_array($input)) {
                throw new InvalidArgumentException("Data {$type} ke-" . ($index + 1) . ' tidak valid.');
            }

            $id = $this->requiredId($input['id'] ?? null, "{$type}.id");

            if ($type === 'activity') {
                $output[] = [
                    'id' => $id,
                    'incidentId' => $incidentId,
                    'type' => $this->requiredText($input['type'] ?? null, 'Tipe aktivitas'),
                    'referenceId' => $this->nullableText($input['referenceId'] ?? null),
                    'title' => $this->requiredText($input['title'] ?? null, 'Judul aktivitas'),
                    'description' => $this->text($input['description'] ?? ''),
                    'createdBy' => $actorId,
                    'createdAt' => $now,
                    'updatedAt' => $now,
                ];
                continue;
            }

            if ($type === 'victim') {
                $output[] = [
                    'id' => $id,
                    'incidentId' => $incidentId,
                    'fullName' => $this->requiredText($input['fullName'] ?? null, 'Nama korban'),
                    'groupedIdentifier' => $this->nullableText($input['groupedIdentifier'] ?? null),
                    'ageRange' => $this->nullableText($input['ageRange'] ?? null),
                    'gender' => $this->requiredText($input['gender'] ?? null, 'Gender korban'),
                    'conditionStatus' => $this->requiredText($input['conditionStatus'] ?? null, 'Kondisi korban'),
                    'evacuationLocation' => $this->nullableText($input['evacuationLocation'] ?? null),
                    'notes' => $this->nullableText($input['notes'] ?? null),
                    'createdBy' => $actorId,
                    'createdAt' => $now,
                    'updatedAt' => $now,
                ];
                continue;
            }

            $output[] = [
                'id' => $id,
                'incidentId' => $incidentId,
                'category' => $this->requiredText($input['category'] ?? null, 'Kategori kebutuhan'),
                'itemName' => $this->requiredText($input['itemName'] ?? null, 'Nama kebutuhan'),
                'quantityRequired' => $this->requiredNumber($input['quantityRequired'] ?? null, 'Jumlah kebutuhan'),
                'unit' => $this->requiredText($input['unit'] ?? null, 'Satuan kebutuhan'),
                'quantityFulfilled' => $this->number($input['quantityFulfilled'] ?? 0),
                'priorityLevel' => $this->requiredText($input['priorityLevel'] ?? null, 'Prioritas kebutuhan'),
                'notes' => $this->nullableText($input['notes'] ?? null),
                'createdBy' => $actorId,
                'createdAt' => $now,
                'updatedAt' => $now,
            ];
        }

        return $output;
    }

    /** @param array<int, string> $uploadedPaths */
    private function storePhotos($db, array $metadata, string $incidentId, string $actorId, string $now, array &$uploadedPaths): array
    {
        $files = $_FILES['photos'] ?? null;
        if (empty($metadata) && empty($files)) {
            return [];
        }

        if (!is_array($files) || !is_array($files['name'] ?? null)) {
            throw new InvalidArgumentException('Lampiran foto tidak valid.');
        }

        $count = count($metadata);
        if ($count !== count($files['name'])) {
            throw new InvalidArgumentException('Metadata dan lampiran foto tidak sama.');
        }

        $uploadDirectory = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'upload';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0750, true) && !is_dir($uploadDirectory)) {
            throw new \RuntimeException('Folder upload tidak tersedia.');
        }

        $output = [];
        $allowedImages = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        $allowedVideos = ['mp4' => 'video/mp4', 'webm' => 'video/webm'];

        for ($index = 0; $index < $count; $index++) {
            $meta = $metadata[$index] ?? [];
            if (!is_array($meta)) {
                throw new InvalidArgumentException('Metadata foto tidak valid.');
            }

            $error = (int) ($files['error'][$index] ?? UPLOAD_ERR_NO_FILE);
            if ($error !== UPLOAD_ERR_OK) {
                throw new InvalidArgumentException('Salah satu foto gagal diunggah.');
            }

            $originalName = (string) ($files['name'][$index] ?? '');
            $extension = strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION));
            $isVideo = isset($allowedVideos[$extension]);
            $allowedMime = $isVideo ? $allowedVideos[$extension] : ($allowedImages[$extension] ?? null);
            if ($allowedMime === null) {
                throw new InvalidArgumentException('Format lampiran harus JPG, PNG, MP4, atau WebM.');
            }

            $size = (int) ($files['size'][$index] ?? 0);
            $maxSize = $isVideo ? self::MAX_VIDEO_BYTES : self::MAX_PHOTO_BYTES;
            if ($size <= 0 || $size > $maxSize) {
                throw new InvalidArgumentException($isVideo ? 'Ukuran video maksimal 50 MB.' : 'Ukuran foto maksimal 5 MB.');
            }

            $tmpName = (string) ($files['tmp_name'][$index] ?? '');
            $mimeType = (string) ($files['type'][$index] ?? '');
            if (function_exists('finfo_open')) {
                $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
                if ($fileInfo !== false) {
                    $mimeType = (string) (finfo_file($fileInfo, $tmpName) ?: '');
                    finfo_close($fileInfo);
                }
            }
            if ($mimeType !== $allowedMime || !$this->scanUpload($tmpName, $isVideo, $mimeType)) {
                throw new InvalidArgumentException('Isi lampiran tidak sesuai dengan format atau hasil pemindaian tidak aman.');
            }

            $photoId = $this->requiredId($meta['id'] ?? null, 'photo.id');
            $filename = 'incident-' . bin2hex(random_bytes(12)) . '.' . $extension;
            $targetDirectory = $isVideo ? $this->privateMediaDirectory() : $uploadDirectory;
            if (!is_dir($targetDirectory) && !mkdir($targetDirectory, 0700, true) && !is_dir($targetDirectory)) {
                throw new \RuntimeException('Folder media tidak tersedia.');
            }
            $target = $targetDirectory . DIRECTORY_SEPARATOR . $filename;
            if (!move_uploaded_file($tmpName, $target)) {
                throw new \RuntimeException('Lampiran tidak dapat disimpan.');
            }
            $uploadedPaths[] = $target;

            $durationSeconds = null;
            $thumbnailUrl = null;
            if ($isVideo) {
                $durationSeconds = $this->videoDuration($target);
                if ($durationSeconds <= 0 || $durationSeconds > self::MAX_VIDEO_SECONDS) {
                    throw new InvalidArgumentException('Durasi video maksimal 120 detik.');
                }
                $thumbnailFilename = $filename . '.jpg';
                $thumbnailPath = $targetDirectory . DIRECTORY_SEPARATOR . $thumbnailFilename;
                if (!$this->createVideoThumbnail($target, $thumbnailPath)) {
                    throw new InvalidArgumentException('Thumbnail video tidak dapat dibuat.');
                }
                $uploadedPaths[] = $thumbnailPath;
                $thumbnailUrl = 'private/' . $thumbnailFilename;
            }

            $output[] = [
                'id' => $photoId,
                'incidentId' => $incidentId,
                'url' => ($isVideo ? 'private/' : '') . $filename,
                'caption' => $this->nullableText($meta['caption'] ?? null),
                'uploadedAt' => $now,
                'uploadedBy' => $actorId,
                'mediaType' => $isVideo ? 'video' : 'photo',
                'mimeType' => $mimeType,
                'durationSeconds' => $durationSeconds,
                'thumbnailUrl' => $thumbnailUrl,
                'uploadState' => 'ready',
                'createdAt' => $now,
                'updatedAt' => $now,
            ];
        }

        return $output;
    }

    /** Internal reuse point for the authenticated single-media endpoint. */
    public function storeUploadedMedia($db, array $metadata, string $incidentId, string $actorId, string $now, array &$uploadedPaths): array
    {
        return $this->storePhotos($db, $metadata, $incidentId, $actorId, $now, $uploadedPaths);
    }

    private function privateMediaDirectory(): string
    {
        $configured = trim((string) (getenv('INCIDENT_MEDIA_STORAGE_PATH') ?: ''));
        if ($configured !== '') {
            return rtrim($configured, '\\/');
        }

        $projectRoot = dirname(__DIR__, 3);
        return dirname($projectRoot) . DIRECTORY_SEPARATOR . 'rapi-private-media';
    }

    private function scanUpload(string $path, bool $isVideo, string $mimeType): bool
    {
        $handle = @fopen($path, 'rb');
        $signature = $handle ? (string) fread($handle, 16) : '';
        if ($handle) {
            fclose($handle);
        }

        if ($isVideo) {
            $validSignature = $mimeType === 'video/webm'
                ? str_starts_with($signature, "\x1A\x45\xDF\xA3")
                : substr($signature, 4, 4) === 'ftyp';
            if (!$validSignature) {
                return false;
            }
        }

        $scanner = trim((string) (getenv('CLAMSCAN_BIN') ?: ''));
        if ($scanner === '') {
            $scanner = trim((string) @shell_exec('where clamscan 2>NUL'));
        }
        if ($scanner === '') {
            return true;
        }

        $exitCode = 1;
        @exec(escapeshellarg($scanner) . ' --no-summary --infected ' . escapeshellarg($path) . ' 2>NUL', $ignored, $exitCode);
        return $exitCode === 0;
    }

    private function videoDuration(string $path): int
    {
        $binary = trim((string) (getenv('FFPROBE_BIN') ?: 'ffprobe'));
        $command = escapeshellarg($binary) . ' -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1 ' . escapeshellarg($path) . ' 2>NUL';
        $output = trim((string) @shell_exec($command));
        if (!is_numeric($output)) {
            throw new InvalidArgumentException('Durasi video tidak dapat divalidasi.');
        }
        return (int) ceil((float) $output);
    }

    private function createVideoThumbnail(string $videoPath, string $thumbnailPath): bool
    {
        $binary = trim((string) (getenv('FFMPEG_BIN') ?: 'ffmpeg'));
        $command = escapeshellarg($binary) . ' -y -ss 0 -i ' . escapeshellarg($videoPath) . ' -frames:v 1 -vf scale=640:-2 ' . escapeshellarg($thumbnailPath) . ' 2>NUL';
        @exec($command, $ignored, $exitCode);
        return $exitCode === 0 && is_file($thumbnailPath) && filesize($thumbnailPath) > 0;
    }

    private function filterColumns($db, string $table, array $row): array
    {
        $columns = $this->tableColumns($db, $table);
        return array_intersect_key($row, $columns);
    }

    /** @return array<string, true> */
    private function tableColumns($db, string $table): array
    {
        if (isset($this->columnCache[$table])) {
            return $this->columnCache[$table];
        }

        $columns = [];
        foreach ($db->safeQuery("SHOW COLUMNS FROM `{$table}`") as $column) {
            $name = (string) ($column->Field ?? '');
            if ($name !== '') {
                $columns[$name] = true;
            }
        }

        return $this->columnCache[$table] = $columns;
    }

    private function json($value, string $label): string
    {
        if (!is_array($value)) {
            throw new InvalidArgumentException("{$label} tidak valid.");
        }

        $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encoded === false) {
            throw new InvalidArgumentException("{$label} tidak dapat diproses.");
        }

        return $encoded;
    }

    private function actor(string $actorId, string $actorRole): array
    {
        $user = $_SESSION['admin'] ?? null;
        $label = (string) ($user->displayLabel ?? $user->display_label ?? $user->name ?? $user->email ?? $actorId);
        $callsign = (string) ($user->callsign ?? $user->callSign ?? '');

        $actor = [
            'id' => $actorId,
            'label' => $label !== '' ? $label : $actorRole,
        ];
        if ($callsign !== '') {
            $actor['callsign'] = $callsign;
        }
        return $actor;
    }

    private function requiredId($value, string $label): string
    {
        if (!is_scalar($value)) {
            throw new InvalidArgumentException("{$label} tidak valid.");
        }

        $id = trim((string) $value);
        if ($id === '' || strlen($id) > 120 || !preg_match('/^[A-Za-z0-9._:-]+$/', $id)) {
            throw new InvalidArgumentException("{$label} tidak valid.");
        }

        return $id;
    }

    private function requiredText($value, string $label): string
    {
        if (!is_scalar($value)) {
            throw new InvalidArgumentException("{$label} wajib diisi.");
        }

        $text = trim((string) $value);
        if ($text === '') {
            throw new InvalidArgumentException("{$label} wajib diisi.");
        }

        return $text;
    }

    private function nullableText($value): ?string
    {
        if ($value !== null && !is_scalar($value)) {
            return null;
        }

        $text = trim((string) ($value ?? ''));
        return $text === '' ? null : $text;
    }

    private function text($value): string
    {
        if (!is_scalar($value)) {
            return '';
        }

        return trim((string) ($value ?? ''));
    }

    private function number($value): int|float
    {
        return is_numeric($value) ? (float) $value : 0;
    }

    private function requiredNumber($value, string $label): int|float
    {
        if (!is_numeric($value) || (float) $value < 0) {
            throw new InvalidArgumentException("{$label} tidak valid.");
        }

        return $this->number($value);
    }

    /** @param array<int, string> $paths */
    private function removeUploadedFiles(array $paths): void
    {
        foreach ($paths as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    private function respond(bool $status, array $data): void
    {
        echo json_encode(['status' => $status, 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
