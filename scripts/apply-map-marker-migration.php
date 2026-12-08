<?php

declare(strict_types=1);

$apiRoot = $argv[1] ?? dirname(__DIR__);
$apiRoot = rtrim((string) $apiRoot, '/');

// The application bootstrap expects a session before constructing its flash
// message helper. The migration only needs configuration, so use an empty
// in-memory session when invoked by CLI.
error_reporting(E_ALL & ~E_DEPRECATED);
if (!isset($_SESSION) || !is_array($_SESSION)) {
    $_SESSION = [];
}

require_once $apiRoot . '/vendor/autoload.php';
require_once $apiRoot . '/env.php';
require_once $apiRoot . '/app/DB.php';

$schema = (string) ($GLOBALS['db'] ?? '');
if ($schema === '') {
    throw new RuntimeException('Database configuration is missing.');
}

$connection = \app\DB::con();
$tables = [
    'incidents' => 'idx_incidents_deleted_at',
    'shelters' => 'idx_shelters_deleted_at',
    'evacuation_points' => 'idx_evacuation_points_deleted_at',
    'custom_markers' => 'idx_custom_markers_deleted_at',
];

foreach ($tables as $table => $index) {
    $columns = $connection->safeQuery(
        'SELECT COUNT(*) AS total FROM information_schema.columns WHERE table_schema = ? AND table_name = ? AND column_name = ?',
        [$schema, $table, 'deletedAt']
    );

    if ((int) ($columns[0]->total ?? 0) === 0) {
        $connection->safeQuery("ALTER TABLE `{$table}` ADD COLUMN `deletedAt` datetime DEFAULT NULL");
    }

    $indexes = $connection->safeQuery(
        'SELECT COUNT(*) AS total FROM information_schema.statistics WHERE table_schema = ? AND table_name = ? AND index_name = ?',
        [$schema, $table, $index]
    );

    if ((int) ($indexes[0]->total ?? 0) === 0) {
        $connection->safeQuery("ALTER TABLE `{$table}` ADD KEY `{$index}` (`deletedAt`)");
    }

    fwrite(STDOUT, "Soft-delete schema ready: {$table}\n");
}
