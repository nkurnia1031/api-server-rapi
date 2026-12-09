<?php

namespace app\Controller;

use InvalidArgumentException;

class TrackingAssignmentsController extends \app\Controller
{
    public function IndexApi($Request, $Session, $blade)
    {
        if (!TrackingSupport::featureOrRespond()) return;
        try {
            $where = ['1=1'];
            $values = [];
            if (!empty($Request->unitId)) { $where[] = 'a.unitId = ?'; $values[] = (string) $Request->unitId; }
            if (!empty($Request->userId)) { $where[] = 'a.userId = ?'; $values[] = (string) $Request->userId; }
            if (isset($Request->active) && $Request->active !== '') { $where[] = 'a.isActive = ?'; $values[] = filter_var($Request->active, FILTER_VALIDATE_BOOLEAN) ? 1 : 0; }

            $rows = $this->GetDB()->safeQuery(
                'SELECT a.*, COALESCE(u.display_label, u.name, u.email, u.id) AS userLabel, u.email AS userEmail, tu.code AS unitCode, tu.name AS unitName FROM tracking_unit_assignments a LEFT JOIN users u ON u.id = a.userId LEFT JOIN tracking_units tu ON tu.id = a.unitId WHERE ' . implode(' AND ', $where) . ' ORDER BY a.isActive DESC, a.startsAt DESC',
                $values
            );
            $data = array_map(static function ($row) {
                return [
                    'id' => (string) $row->id,
                    'unitId' => (string) $row->unitId,
                    'unitCode' => $row->unitCode ?? null,
                    'unitName' => $row->unitName ?? null,
                    'userId' => (string) $row->userId,
                    'userLabel' => (string) ($row->userLabel ?? $row->userId),
                    'userEmail' => $row->userEmail ?? null,
                    'assignmentRole' => (string) $row->assignmentRole,
                    'isActive' => (bool) $row->isActive,
                    'startsAt' => $row->startsAt,
                    'endsAt' => $row->endsAt,
                    'createdBy' => $row->createdBy,
                    'updatedBy' => $row->updatedBy,
                    'createdAt' => $row->createdAt,
                    'updatedAt' => $row->updatedAt,
                ];
            }, $rows);
            TrackingSupport::response(true, ['fields' => [], 'data' => $data, 'meta' => ['page' => 1, 'limit' => count($data), 'total' => count($data), 'totalPages' => 1], 'filter' => [], 'primary' => 'id', 'request' => get_object_vars($Request), 'tambahan' => ['tracking' => true]]);
        } catch (\Throwable $error) {
            TrackingSupport::error($this, 'Tracking assignments read failed', $error, 503);
        }
    }

    public function CRUD($Request, $Session, $blade)
    {
        if (!TrackingSupport::featureOrRespond()) return;
        if (TrackingSupport::role($Session) !== 'admin') {
            TrackingSupport::response(false, ['msg' => 'Hanya admin yang dapat mengelola roster.'], 403);
            return;
        }
        try {
            $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'POST'));
            if ($method === 'POST') { $this->create(TrackingSupport::input($Request), $Session); return; }
            if ($method === 'PUT') { $this->updateAssignment($Request, TrackingSupport::input($Request), $Session); return; }
            if ($method === 'DELETE') { $this->deactivate($Request, $Session); return; }
            TrackingSupport::response(false, ['msg' => 'Metode roster tidak didukung.'], 405);
        } catch (InvalidArgumentException $error) {
            TrackingSupport::response(false, ['msg' => $error->getMessage()], 422);
        } catch (\Throwable $error) {
            TrackingSupport::error($this, 'Tracking assignment mutation failed', $error);
        }
    }

    private function create(object $input, $session): void
    {
        $unitId = TrackingSupport::id($input, 'unitId');
        $userId = TrackingSupport::id($input, 'userId');
        $db = $this->GetDB();
        $now = TrackingSupport::now();
        if (!$db->run('SELECT id FROM tracking_units WHERE id = ? AND isActive = 1 LIMIT 1', $unitId)) throw new InvalidArgumentException('Unit aktif tidak ditemukan.');
        if (!$db->run('SELECT id FROM users WHERE id = ? AND isActive = 1 LIMIT 1', $userId)) throw new InvalidArgumentException('User aktif tidak ditemukan.');
        if ($db->run('SELECT id FROM tracking_unit_assignments WHERE userId = ? AND isActive = 1 AND (endsAt IS NULL OR endsAt > ?) LIMIT 1', $userId, $now)) throw new InvalidArgumentException('User sudah memiliki assignment aktif.');

        $id = TrackingSupport::generatedId('UTA-');
        $actor = TrackingSupport::actor($session)['id'];
        $startsAt = TrackingSupport::normalizeDateTime($input, 'startsAt') ?? $now;
        $endsAt = TrackingSupport::normalizeDateTime($input, 'endsAt');
        if ($endsAt !== null && strtotime($endsAt) <= strtotime($startsAt)) {
            throw new InvalidArgumentException('Waktu endsAt harus setelah startsAt.');
        }
        $db->insert('tracking_unit_assignments', [
            'id' => $id,
            'unitId' => $unitId,
            'userId' => $userId,
            'assignmentRole' => TrackingSupport::nullableString($input, 'assignmentRole', 64) ?? 'personnel',
            'isActive' => 1,
            'startsAt' => $startsAt,
            'endsAt' => $endsAt,
            'createdBy' => $actor,
            'updatedBy' => $actor,
            'createdAt' => $now,
            'updatedAt' => $now,
        ]);
        TrackingSupport::response(true, ['msg' => 'Assignment unit berhasil dibuat.', 'data' => ['id' => $id, 'unitId' => $unitId, 'userId' => $userId]]);
    }

    private function updateAssignment($request, object $input, $session): void
    {
        $id = TrackingSupport::id($request, 'key');
        $db = $this->GetDB();
        $rows = $db->run('SELECT * FROM tracking_unit_assignments WHERE id = ? LIMIT 1', $id);
        if (!$rows) throw new InvalidArgumentException('Assignment tidak ditemukan.');
        $data = ['updatedBy' => TrackingSupport::actor($session)['id'], 'updatedAt' => TrackingSupport::now()];
        if (property_exists($input, 'unitId')) {
            $nextUnitId = TrackingSupport::id($input, 'unitId');
            if (!$db->run('SELECT id FROM tracking_units WHERE id = ? AND isActive = 1 LIMIT 1', $nextUnitId)) {
                throw new InvalidArgumentException('Unit tujuan aktif tidak ditemukan.');
            }
            $data['unitId'] = $nextUnitId;
        }
        if (property_exists($input, 'assignmentRole')) $data['assignmentRole'] = TrackingSupport::requiredString($input, 'assignmentRole', 64);
        if (property_exists($input, 'endsAt')) $data['endsAt'] = TrackingSupport::normalizeDateTime($input, 'endsAt');
        if (property_exists($input, 'isActive')) $data['isActive'] = TrackingSupport::bool($input, 'isActive', true) ? 1 : 0;
        $db->update('tracking_unit_assignments', $data, ['id' => $id]);
        TrackingSupport::response(true, ['msg' => 'Assignment unit berhasil diperbarui.', 'data' => ['id' => $id]]);
    }

    private function deactivate($request, $session): void
    {
        $id = TrackingSupport::id($request, 'key');
        if (!$this->GetDB()->run('SELECT id FROM tracking_unit_assignments WHERE id = ? LIMIT 1', $id)) throw new InvalidArgumentException('Assignment tidak ditemukan.');
        $this->GetDB()->update('tracking_unit_assignments', ['isActive' => 0, 'endsAt' => TrackingSupport::now(), 'updatedBy' => TrackingSupport::actor($session)['id'], 'updatedAt' => TrackingSupport::now()], ['id' => $id]);
        TrackingSupport::response(true, ['msg' => 'Assignment unit dinonaktifkan.', 'data' => ['id' => $id, 'isActive' => false]]);
    }
}
