<?php

namespace app\Controller;

use InvalidArgumentException;

final class TrackingSupport
{
    public const UNIT_TYPES = [
        'fire_truck',
        'fire_personnel',
        'ambulance',
        'sar',
        'rapi',
        'police',
        'other',
    ];

    public const UNIT_STATUSES = [
        'available',
        'dispatched',
        'responding',
        'on_scene',
        'returning',
        'offline',
    ];

    public const DISPATCH_STATUSES = [
        'requested',
        'acknowledged',
        'responding',
        'on_scene',
        'completed',
        'cancelled',
    ];

    public const SOS_STATUSES = ['active', 'acknowledged', 'resolved'];

    public static function enabled(): bool
    {
        $value = $_ENV['TRACKING_ENABLED'] ?? $_SERVER['TRACKING_ENABLED'] ?? getenv('TRACKING_ENABLED');
        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'on'], true);
    }

    public static function input($request): object
    {
        $input = is_object($request) ? ($request->input ?? null) : null;
        if (is_string($input)) {
            $decoded = json_decode($input);
            $input = json_last_error() === JSON_ERROR_NONE ? $decoded : null;
        }
        if (is_array($input)) {
            $input = (object) $input;
        }
        if (!is_object($input)) {
            throw new InvalidArgumentException('Payload input wajib berupa object.');
        }

        return $input;
    }

    public static function value(object $input, string $key, $default = null)
    {
        return property_exists($input, $key) ? $input->$key : $default;
    }

    public static function requiredString(object $input, string $key, int $max = 255): string
    {
        $value = trim((string) self::value($input, $key, ''));
        if ($value === '') {
            throw new InvalidArgumentException("Field {$key} wajib diisi.");
        }
        if (strlen($value) > $max) {
            throw new InvalidArgumentException("Field {$key} terlalu panjang.");
        }

        return $value;
    }

    public static function nullableString(object $input, string $key, int $max = 255): ?string
    {
        $value = trim((string) self::value($input, $key, ''));
        if ($value === '') {
            return null;
        }
        if (strlen($value) > $max) {
            throw new InvalidArgumentException("Field {$key} terlalu panjang.");
        }

        return $value;
    }

    public static function enum(object $input, string $key, array $allowed, string $default): string
    {
        $value = strtolower(trim((string) self::value($input, $key, $default)));
        if (!in_array($value, $allowed, true)) {
            throw new InvalidArgumentException("Nilai {$key} tidak valid.");
        }

        return $value;
    }

    public static function bool(object $input, string $key, bool $default = true): bool
    {
        if (!property_exists($input, $key)) {
            return $default;
        }

        return filter_var($input->$key, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $default;
    }

    public static function number(object $input, string $key, ?float $min = null, ?float $max = null): ?float
    {
        if (!property_exists($input, $key) || $input->$key === '' || $input->$key === null) {
            return null;
        }

        if (!is_numeric($input->$key)) {
            throw new InvalidArgumentException("Field {$key} harus berupa angka.");
        }

        $value = (float) $input->$key;
        if (($min !== null && $value < $min) || ($max !== null && $value > $max)) {
            throw new InvalidArgumentException("Nilai {$key} berada di luar rentang yang valid.");
        }

        return $value;
    }

    public static function id(object $input, string $key): string
    {
        $value = trim((string) self::value($input, $key, ''));
        if ($value === '' || !preg_match('/^[A-Za-z0-9._:-]+$/', $value)) {
            throw new InvalidArgumentException("ID {$key} tidak valid.");
        }

        return $value;
    }

    public static function generatedId(string $prefix): string
    {
        self::ensureTimezone();
        return $prefix . date('ymdHis') . bin2hex(random_bytes(5));
    }

    public static function actor($session): array
    {
        $user = $session['admin'] ?? ($_SESSION['admin'] ?? null);
        $id = (string) ($user->id ?? 'system');
        $label = trim((string) ($user->display_label ?? $user->displayLabel ?? $user->name ?? $user->email ?? $id));

        return [
            'id' => $id,
            'label' => $label !== '' ? $label : 'Petugas',
            'callsign' => trim((string) ($user->callsign ?? $user->callSign ?? '')),
        ];
    }

    public static function user($session)
    {
        return $session['admin'] ?? ($_SESSION['admin'] ?? null);
    }

    public static function role($session): string
    {
        $user = self::user($session);
        return strtolower(trim((string) ($user->role ?? '')));
    }

    public static function now(): string
    {
        self::ensureTimezone();
        return date('Y-m-d H:i:s');
    }

    public static function normalizeDateTime(object $input, string $key): ?string
    {
        if (!property_exists($input, $key) || trim((string) $input->$key) === '') {
            return null;
        }

        self::ensureTimezone();
        $timezone = new \DateTimeZone(self::timezoneName());
        try {
            $value = new \DateTimeImmutable((string) $input->$key, $timezone);
        } catch (\Throwable $error) {
            throw new InvalidArgumentException("Waktu {$key} tidak valid.", 0, $error);
        }

        return $value->setTimezone($timezone)->format('Y-m-d H:i:s');
    }

    private static function ensureTimezone(): void
    {
        date_default_timezone_set(self::timezoneName());
    }

    private static function timezoneName(): string
    {
        return defined('APP_TIMEZONE') && is_string(APP_TIMEZONE) && APP_TIMEZONE !== ''
            ? APP_TIMEZONE
            : 'Asia/Jakarta';
    }

    public static function retentionDays(): int
    {
        $value = $_ENV['TRACKING_RETENTION_DAYS'] ?? $_SERVER['TRACKING_RETENTION_DAYS'] ?? getenv('TRACKING_RETENTION_DAYS');
        $days = filter_var($value, FILTER_VALIDATE_INT);
        return $days === false ? 30 : max(1, min(3650, $days));
    }

    public static function response(bool $status, array $data = [], int $httpStatus = 200): void
    {
        http_response_code($httpStatus);
        header('Content-Type: application/json');
        echo json_encode(['status' => $status, 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function error($controller, string $context, \Throwable $error, int $status = 500): void
    {
        error_log($context . ': ' . json_encode([
            'exception' => get_class($error),
            'message' => $error->getMessage(),
            'file' => $error->getFile(),
            'line' => $error->getLine(),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        $debug = strtolower(trim((string) ($_ENV['API_DEBUG_ERRORS'] ?? $_SERVER['API_DEBUG_ERRORS'] ?? getenv('API_DEBUG_ERRORS'))));
        $message = in_array($debug, ['1', 'true', 'yes', 'on'], true) ? $error->getMessage() : '';
        self::response(false, [
            'msg' => $message !== '' ? $message : 'Layanan tracking belum tersedia.',
        ], $status);
    }

    public static function featureOrRespond(): bool
    {
        if (self::enabled()) {
            return true;
        }

        self::response(false, ['msg' => 'Fitur tracking belum diaktifkan.'], 404);
        return false;
    }

    public static function decodeJson($value, $fallback = null)
    {
        if (is_array($value) || is_object($value)) {
            return $value;
        }
        $decoded = json_decode((string) $value, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : $fallback;
    }
}
