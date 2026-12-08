<?php

namespace app\Controller;

class MapMarkersResetController extends \app\Controller
{
    private const TABLES = [
        'incidents',
        'shelters',
        'evacuation_points',
        'custom_markers',
    ];

    public function Reset($Request, $Session, $blade): void
    {
        header('Content-Type: application/json');

        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
            http_response_code(405);
            echo json_encode(['status' => false, 'data' => ['msg' => 'Metode reset marker tidak didukung.']]);
            return;
        }

        if (($Session['admin']->role ?? null) !== 'admin') {
            http_response_code(403);
            echo json_encode(['status' => false, 'data' => ['msg' => 'Hanya admin yang dapat mereset marker peta.']]);
            return;
        }

        $db = $this->GetDB();
        $now = date('Y-m-d H:i:s');
        $counts = [];

        try {
            $db->beginTransaction();

            foreach (self::TABLES as $table) {
                $rows = $db->safeQuery(
                    "SELECT COUNT(*) AS total FROM `{$table}` WHERE `deletedAt` IS NULL"
                );
                $counts[$table] = (int) ($rows[0]->total ?? 0);

                $db->safeQuery(
                    "UPDATE `{$table}` SET `deletedAt` = ?, `updatedAt` = ? WHERE `deletedAt` IS NULL",
                    [$now, $now]
                );
            }

            $db->commit();
            echo json_encode([
                'status' => true,
                'data' => [
                    'msg' => 'Marker peta berhasil dihapus secara soft delete.',
                    'deleted' => $counts,
                ],
            ]);
        } catch (\Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            error_log('Map marker reset failed: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['status' => false, 'data' => ['msg' => 'Marker peta belum dapat direset.']]);
        }
    }
}
