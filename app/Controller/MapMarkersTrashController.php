<?php

namespace app\Controller;

use InvalidArgumentException;

class MapMarkersTrashController extends \app\Controller
{
    private const MARKER_TABLES = [
        'incidents' => ['label' => 'Kejadian', 'nameColumn' => 'title'],
        'shelters' => ['label' => 'Posko', 'nameColumn' => 'name'],
        'evacuation_points' => ['label' => 'Titik evakuasi', 'nameColumn' => 'name'],
        'custom_markers' => ['label' => 'Marker kustom', 'nameColumn' => 'title'],
    ];

    public function IndexApi($Request, $Session, $blade): void
    {
        if (!$this->requireAdmin($Session)) return;
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') {
            TrackingSupport::response(false, ['msg' => 'Daftar Sampah hanya menerima GET.'], 405);
            return;
        }

        try {
            $db = $this->GetDB();
            $records = [];
            foreach (self::MARKER_TABLES as $type => $config) {
                $nameColumn = $config['nameColumn'];
                $rows = $db->safeQuery(
                    "SELECT `id`, `{$nameColumn}` AS `title`, `createdAt`, `updatedAt`, `deletedAt` FROM `{$type}` WHERE `deletedAt` IS NOT NULL ORDER BY `deletedAt` DESC LIMIT 1000"
                );

                foreach ($rows as $row) {
                    $records[] = [
                        'id' => (string) $row->id,
                        'type' => $type,
                        'typeLabel' => $config['label'],
                        'title' => trim((string) ($row->title ?? '')) ?: (string) $row->id,
                        'createdAt' => $row->createdAt ?? null,
                        'updatedAt' => $row->updatedAt ?? null,
                        'deletedAt' => $row->deletedAt ?? null,
                    ];
                }
            }

            usort($records, static fn (array $a, array $b): int => strcmp((string) $b['deletedAt'], (string) $a['deletedAt']));
            TrackingSupport::response(true, ['records' => $records]);
        } catch (\Throwable $error) {
            error_log('Map marker trash read failed: ' . $error->getMessage());
            TrackingSupport::response(false, ['msg' => 'Sampah marker belum dapat dimuat.'], 500);
        }
    }

    public function CRUD($Request, $Session, $blade): void
    {
        if (!$this->requireAdmin($Session)) return;

        try {
            $input = TrackingSupport::input($Request);
            $type = TrackingSupport::requiredString($input, 'type', 40);
            $config = self::MARKER_TABLES[$type] ?? null;
            if ($config === null) {
                throw new InvalidArgumentException('Jenis marker tidak dikenal.');
            }

            $ids = $this->normalizeIds($input->ids ?? null);
            $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'POST'));
            $action = $method === 'POST'
                ? trim((string) ($input->action ?? 'restore'))
                : ($method === 'DELETE' ? 'permanent-delete' : '');
            if (!in_array($action, ['trash', 'restore', 'permanent-delete'], true)) {
                TrackingSupport::response(false, ['msg' => 'Aksi Sampah marker tidak didukung.'], 405);
                return;
            }

            $db = $this->GetDB();
            $placeholders = implode(', ', array_fill(0, count($ids), '?'));
            $nameColumn = $config['nameColumn'];
            $deletedCondition = $action === 'trash' ? 'IS NULL' : 'IS NOT NULL';
            $rows = $db->safeQuery(
                "SELECT `id`, `{$nameColumn}` AS `title` FROM `{$type}` WHERE `deletedAt` {$deletedCondition} AND `id` IN ({$placeholders})",
                $ids
            );
            if (!$rows) {
                $message = $action === 'trash'
                    ? 'Record aktif sudah tidak tersedia.'
                    : 'Record di Sampah sudah tidak tersedia.';
                TrackingSupport::response(true, ['msg' => $message, 'affected' => 0]);
                return;
            }

            $records = array_map(static fn ($row): array => [
                'id' => (string) $row->id,
                'title' => trim((string) ($row->title ?? '')) ?: (string) $row->id,
            ], $rows);
            $now = TrackingSupport::now();
            $actorId = TrackingSupport::actor($Session)['id'];

            $db->beginTransaction();
            if ($action === 'restore') {
                $db->safeQuery(
                    "UPDATE `{$type}` SET `deletedAt` = NULL, `updatedAt` = ? WHERE `deletedAt` IS NOT NULL AND `id` IN ({$placeholders})",
                    array_merge([$now], $ids)
                );
                $this->writeAudit($db, $type, 'Memulihkan Data dari Sampah', $records, $actorId, $now);
                $message = 'Record berhasil dipulihkan.';
            } elseif ($action === 'trash') {
                $db->safeQuery(
                    "UPDATE `{$type}` SET `deletedAt` = ?, `updatedAt` = ? WHERE `deletedAt` IS NULL AND `id` IN ({$placeholders})",
                    array_merge([$now, $now], $ids)
                );
                $this->writeAudit($db, $type, 'Memindahkan Data ke Sampah', $records, $actorId, $now);
                $message = 'Record berhasil dipindahkan ke Sampah.';
            } else {
                $this->writeAudit($db, $type, 'Hapus Permanen dari Sampah', $records, $actorId, $now);
                $db->safeQuery(
                    "DELETE FROM `{$type}` WHERE `deletedAt` IS NOT NULL AND `id` IN ({$placeholders})",
                    $ids
                );
                $message = 'Record berhasil dihapus permanen. Riwayat tindakannya tersimpan di Log Aktivitas.';
            }
            $db->commit();

            TrackingSupport::response(true, [
                'msg' => $message,
                'affected' => count($records),
            ]);
        } catch (InvalidArgumentException $error) {
            TrackingSupport::response(false, ['msg' => $error->getMessage()], 422);
        } catch (\Throwable $error) {
            if (isset($db) && $db->inTransaction()) {
                $db->rollBack();
            }
            error_log('Map marker trash mutation failed: ' . $error->getMessage());
            TrackingSupport::response(false, ['msg' => 'Perubahan Sampah marker gagal.'], 500);
        }
    }

    private function requireAdmin($session): bool
    {
        if (TrackingSupport::role($session) === 'admin') return true;
        TrackingSupport::response(false, ['msg' => 'Hanya admin yang dapat mengelola Sampah marker.'], 403);
        return false;
    }

    private function normalizeIds($value): array
    {
        if (!is_array($value) || count($value) < 1 || count($value) > 500) {
            throw new InvalidArgumentException('Pilih antara 1 sampai 500 record.');
        }

        $ids = [];
        foreach ($value as $id) {
            $id = trim((string) $id);
            if (!preg_match('/^[A-Za-z0-9._-]{1,64}$/', $id)) {
                throw new InvalidArgumentException('ID record tidak valid.');
            }
            $ids[] = $id;
        }

        return array_values(array_unique($ids));
    }

    private function writeAudit($db, string $table, string $action, array $records, string $actorId, string $now): void
    {
        $db->insert('log', [
            'tipe' => 'Normal',
            'entitas' => $table,
            'aksi' => $action,
            'tambahan' => json_encode([
                'source' => 'map-marker-trash',
                'records' => $records,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'idAnggota' => $actorId,
            'created_at' => $now,
        ]);
    }
}
