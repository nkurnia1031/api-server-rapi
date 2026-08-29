<?php

namespace app;

use InvalidArgumentException;

/**
 * Canonicalizes the impact contract at the API boundary.
 *
 * Existing JSON values remain readable. New writes use the canonical enum
 * values below and never trust actor metadata supplied by the browser.
 */
final class IncidentImpact
{
    public const FACILITY_CATEGORIES = [
        'road', 'bridge', 'drainage', 'electricity', 'clean_water',
        'school', 'health_facility', 'place_of_worship', 'market', 'other',
    ];

    public const FACILITY_DAMAGE_LEVELS = ['light', 'medium', 'heavy', 'destroyed'];
    public const FACILITY_OPERATIONAL_STATUSES = ['operational', 'limited', 'not_operational'];
    public const LIVELIHOOD_CATEGORIES = [
        'trade', 'fishing', 'agriculture', 'plantation', 'livestock',
        'services', 'transport', 'daily_worker', 'other',
    ];
    public const LIVELIHOOD_IMPACT_LEVELS = ['low', 'medium', 'high', 'stopped'];
    public const RECOVERY_STATUSES = ['not_started', 'in_progress', 'recovering', 'recovered'];
    public const INCIDENT_STATUSES = ['reported', 'urgent', 'verified', 'on_progress', 'completed'];

    public static function facilities($value): array
    {
        return self::impactRows($value, 'facility');
    }

    public static function livelihoods($value): array
    {
        return self::impactRows($value, 'livelihood');
    }

    public static function conditionUpdates($value, array $actor): array
    {
        if ($value === null || $value === '') {
            return [];
        }
        if (!is_array($value)) {
            throw new InvalidArgumentException('Update kondisi tidak valid.');
        }

        $rows = [];
        foreach ($value as $index => $row) {
            if (!is_array($row)) {
                throw new InvalidArgumentException('Update kondisi ke-' . ($index + 1) . ' tidak valid.');
            }
            $status = self::enum($row['status'] ?? null, self::INCIDENT_STATUSES, 'Status kondisi');
            $occurredAt = self::text($row['occurredAt'] ?? date('c'), 'Waktu update kondisi');
            $item = [
                'id' => self::id($row['id'] ?? ('COND-' . bin2hex(random_bytes(8)))),
                'status' => $status,
                'occurredAt' => $occurredAt,
                'actor' => $actor,
            ];
            if (isset($row['notes']) && $row['notes'] !== '') {
                $item['notes'] = self::text($row['notes'], 'Catatan kondisi');
            }
            if (isset($row['mediaIds']) && is_array($row['mediaIds'])) {
                $item['mediaIds'] = array_values(array_map(fn($id) => self::id($id), $row['mediaIds']));
            }
            $rows[] = $item;
        }

        return $rows;
    }

    private static function impactRows($value, string $type): array
    {
        if ($value === null || $value === '') {
            return [];
        }
        if (!is_array($value)) {
            throw new InvalidArgumentException(($type === 'facility' ? 'Fasilitas rusak' : 'Mata pencaharian') . ' tidak valid.');
        }

        $rows = [];
        foreach ($value as $index => $row) {
            if (is_string($row)) {
                $row = ['name' => $row, 'category' => 'other'];
            }
            if (!is_array($row)) {
                throw new InvalidArgumentException('Dampak ke-' . ($index + 1) . ' tidak valid.');
            }

            $category = self::normalizeCategory($row['category'] ?? 'other', $type);
            $name = self::text($row['name'] ?? ($row['label'] ?? $category), 'Nama dampak');
            $item = [
                'id' => self::id($row['id'] ?? (strtoupper($type) . '-' . bin2hex(random_bytes(8)))),
                'category' => $category,
                'name' => $name,
            ];

            if ($category === 'other' && isset($row['category']) && $row['category'] !== 'other') {
                $item['legacyCategory'] = self::text($row['category'], 'Kategori lama');
            }

            if ($type === 'facility') {
                $item['damageLevel'] = self::enum($row['damageLevel'] ?? 'medium', self::FACILITY_DAMAGE_LEVELS, 'Tingkat kerusakan fasilitas');
                $item['quantity'] = self::number($row['quantity'] ?? 0, 'Jumlah fasilitas');
                $item['operationalStatus'] = self::enum($row['operationalStatus'] ?? 'not_operational', self::FACILITY_OPERATIONAL_STATUSES, 'Status operasional fasilitas');
                $item['recoveryStatus'] = self::enum($row['recoveryStatus'] ?? 'not_started', self::RECOVERY_STATUSES, 'Status pemulihan fasilitas');
            } else {
                $item['impactLevel'] = self::enum($row['impactLevel'] ?? 'medium', self::LIVELIHOOD_IMPACT_LEVELS, 'Tingkat dampak mata pencaharian');
                $item['affectedPeople'] = self::number($row['affectedPeople'] ?? 0, 'Jumlah orang terdampak');
                $item['recoveryStatus'] = self::enum($row['recoveryStatus'] ?? 'not_started', self::RECOVERY_STATUSES, 'Status pemulihan mata pencaharian');
            }

            if (isset($row['notes']) && $row['notes'] !== '') {
                $item['notes'] = self::text($row['notes'], 'Catatan dampak');
            }
            $rows[] = $item;
        }

        return $rows;
    }

    private static function normalizeCategory($value, string $type): string
    {
        $raw = strtolower(trim((string) $value));
        $aliases = $type === 'facility'
            ? [
                'jalan' => 'road', 'jembatan' => 'bridge', 'drainase' => 'drainage',
                'listrik' => 'electricity', 'air bersih' => 'clean_water', 'sekolah' => 'school',
                'fasilitas kesehatan' => 'health_facility', 'rumah ibadah' => 'place_of_worship',
                'pasar' => 'market',
            ]
            : [
                'perdagangan' => 'trade', 'nelayan' => 'fishing', 'perikanan' => 'fishing',
                'pertanian' => 'agriculture', 'perkebunan' => 'plantation', 'peternakan' => 'livestock',
                'jasa' => 'services', 'transportasi' => 'transport', 'pekerja harian' => 'daily_worker',
            ];
        $normalized = $aliases[$raw] ?? str_replace(['-', ' '], '_', $raw);
        $allowed = $type === 'facility' ? self::FACILITY_CATEGORIES : self::LIVELIHOOD_CATEGORIES;
        return in_array($normalized, $allowed, true) ? $normalized : 'other';
    }

    private static function enum($value, array $allowed, string $label): string
    {
        $normalized = strtolower(trim((string) $value));
        if (!in_array($normalized, $allowed, true)) {
            throw new InvalidArgumentException($label . ' tidak dikenali.');
        }
        return $normalized;
    }

    private static function number($value, string $label): int
    {
        if (!is_numeric($value) || (int) $value < 0) {
            throw new InvalidArgumentException($label . ' harus berupa angka nol atau lebih.');
        }
        return (int) $value;
    }

    private static function text($value, string $label): string
    {
        if (!is_scalar($value) || trim((string) $value) === '') {
            throw new InvalidArgumentException($label . ' wajib diisi.');
        }
        return trim((string) $value);
    }

    private static function id($value): string
    {
        $id = trim((string) $value);
        if ($id === '' || strlen($id) > 120 || !preg_match('/^[A-Za-z0-9._:-]+$/', $id)) {
            throw new InvalidArgumentException('ID dampak tidak valid.');
        }
        return $id;
    }
}
