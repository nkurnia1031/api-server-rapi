<?php

namespace app\Controller;

use InvalidArgumentException;

class TrackingUnitStatusController extends \app\Controller
{
    public function CRUD($Request, $Session, $blade)
    {
        if (!TrackingSupport::featureOrRespond()) return;
        $role = TrackingSupport::role($Session);
        if (!in_array($role, ['admin', 'member'], true)) {
            TrackingSupport::response(false, ['msg' => 'Akses perubahan status unit ditolak.'], 403);
            return;
        }

        try {
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'POST')) !== 'POST') {
                TrackingSupport::response(false, ['msg' => 'Perubahan status unit hanya menerima POST.'], 405);
                return;
            }
            $input = TrackingSupport::input($Request);
            $unitId = TrackingSupport::id($input, 'unitId');
            $status = TrackingSupport::enum($input, 'status', TrackingSupport::UNIT_STATUSES, 'available');
            $db = $this->GetDB();
            if (!$db->run('SELECT id FROM tracking_units WHERE id = ? AND isActive = 1 LIMIT 1', $unitId)) {
                throw new InvalidArgumentException('Unit aktif tidak ditemukan.');
            }
            $now = TrackingSupport::now();
            if ($role === 'member') {
                $userId = (string) (TrackingSupport::user($Session)->id ?? '');
                if (!$db->run('SELECT id FROM tracking_unit_assignments WHERE unitId = ? AND userId = ? AND isActive = 1 AND startsAt <= ? AND (endsAt IS NULL OR endsAt > ?) LIMIT 1', $unitId, $userId, $now, $now)) {
                    TrackingSupport::response(false, ['msg' => 'Member hanya dapat mengubah status unit yang ditugaskan.'], 403);
                    return;
                }
            }
            $db->update('tracking_units', ['status' => $status, 'updatedBy' => TrackingSupport::actor($Session)['id'], 'updatedAt' => $now], ['id' => $unitId]);
            TrackingSupport::response(true, ['msg' => 'Status unit diperbarui.', 'data' => ['id' => $unitId, 'status' => $status, 'updatedAt' => $now]]);
        } catch (InvalidArgumentException $error) {
            TrackingSupport::response(false, ['msg' => $error->getMessage()], 422);
        } catch (\Throwable $error) {
            TrackingSupport::error($this, 'Tracking unit status mutation failed', $error);
        }
    }
}
