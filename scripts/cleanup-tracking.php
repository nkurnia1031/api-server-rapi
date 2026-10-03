<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("CLI only\n");
}

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/env.php';
require_once dirname(__DIR__) . '/app/DB.php';

$enabled = strtolower(trim((string) ($_ENV['TRACKING_ENABLED'] ?? getenv('TRACKING_ENABLED') ?? '')));
if (!in_array($enabled, ['1', 'true', 'yes', 'on'], true)) {
    fwrite(STDOUT, "Tracking cleanup dilewati: TRACKING_ENABLED tidak aktif.\n");
    exit(0);
}

$configuredDays = filter_var($_ENV['TRACKING_RETENTION_DAYS'] ?? getenv('TRACKING_RETENTION_DAYS'), FILTER_VALIDATE_INT);
$retentionDays = $configuredDays === false ? 30 : max(1, min(3650, (int) $configuredDays));
$cutoff = (new DateTimeImmutable('now', new DateTimeZone(APP_TIMEZONE)))
    ->modify("-{$retentionDays} days")
    ->format('Y-m-d H:i:s');

$db = \app\DB::instance()->db;
$targets = [
    ['table' => 'tracking_positions', 'column' => 'receivedAt'],
    ['table' => 'tracking_sessions', 'column' => 'startedAt'],
    ['table' => 'tracking_dispatches', 'column' => 'requestedAt'],
    ['table' => 'tracking_sos_alerts', 'column' => 'triggeredAt'],
];

foreach ($targets as $target) {
    $table = $target['table'];
    $column = $target['column'];
    $exists = $db->run('SHOW TABLES LIKE ?', $table);
    if (!$exists) {
        fwrite(STDOUT, "{$table}: tabel belum tersedia, dilewati.\n");
        continue;
    }

    $db->run("DELETE FROM `{$table}` WHERE `{$column}` < ?", $cutoff);
    fwrite(STDOUT, "{$table}: record sebelum {$cutoff} dibersihkan.\n");
}

fwrite(STDOUT, "Tracking cleanup selesai (retention {$retentionDays} hari).\n");
