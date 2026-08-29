<?php

namespace app\Controller;

use app\IncidentImpact;
use InvalidArgumentException;

/** Append-only incident status transition boundary. */
class IncidentStatusController extends \app\Controller
{
    public function Update($Request, $Session, $blade)
    {
        header('Content-Type: application/json');
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST') {
            $this->respond(false, 'Metode request tidak didukung.', 405);
            return;
        }

        try {
            $user = $Session['admin'] ?? ($_SESSION['admin'] ?? null);
            $id = $this->requiredId($Request->incidentId ?? $Request->id ?? null);
            $status = strtolower(trim((string) ($Request->status ?? '')));
            if (!in_array($status, IncidentImpact::INCIDENT_STATUSES, true)) {
                throw new InvalidArgumentException('Status kejadian tidak dikenali.');
            }

            $db = $this->GetDB();
            $rows = $db->safeQuery('SELECT * FROM `incidents` WHERE `id` = ? LIMIT 1', [$id]);
            $incident = $rows[0] ?? null;
            if (!$incident) {
                $this->respond(false, 'Kejadian tidak ditemukan.', 404);
                return;
            }
            if (($user->role ?? null) === 'member' && !$this->canMemberUpdate($incident, $user)) {
                $this->respond(false, 'Anda tidak memiliki akses untuk memperbarui kejadian ini.', 403);
                return;
            }

            $current = $this->decode($incident->conditionUpdates ?? '');
            $actor = $this->actor($user);
            $append = IncidentImpact::conditionUpdates([[
                'id' => 'COND-' . bin2hex(random_bytes(8)),
                'status' => $status,
                'occurredAt' => date('c'),
                'notes' => trim((string) ($Request->notes ?? '')),
            ]], $actor);

            $db->beginTransaction();
            try {
                $db->update('incidents', [
                    'status' => $status,
                    'conditionUpdates' => json_encode(array_merge($current, $append), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'updatedAt' => date('Y-m-d H:i:s'),
                ], ['id' => $id]);
                $db->commit();
            } catch (\Throwable $error) {
                if ($db->inTransaction()) $db->rollBack();
                throw $error;
            }

            $this->respond(true, 'Status kejadian diperbarui.');
        } catch (InvalidArgumentException $error) {
            $this->respond(false, $error->getMessage(), 422);
        } catch (\Throwable $error) {
            $this->respond(false, 'Status kejadian belum dapat diperbarui.', 500);
        }
    }

    private function canMemberUpdate($incident, $user): bool
    {
        $ids = array_filter([(string) ($user->id ?? ''), (string) ($user->memberId ?? '')]);
        if (in_array((string) ($incident->createdBy ?? ''), $ids, true)) return true;
        $tagged = $this->decode($incident->taggedMemberIds ?? '');
        return (bool) array_intersect($ids, array_map('strval', $tagged));
    }

    private function actor($user): array
    {
        $id = (string) ($user->id ?? 'system');
        $label = (string) ($user->displayLabel ?? $user->display_label ?? $user->name ?? $user->email ?? $id);
        $actor = ['id' => $id, 'label' => $label !== '' ? $label : 'Petugas'];
        $callsign = (string) ($user->callsign ?? $user->callSign ?? '');
        if ($callsign !== '') $actor['callsign'] = $callsign;
        return $actor;
    }

    private function decode($value): array
    {
        if (is_array($value)) return $value;
        $decoded = json_decode((string) $value, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function requiredId($value): string
    {
        $id = trim((string) $value);
        if ($id === '' || !preg_match('/^[A-Za-z0-9._:-]+$/', $id)) throw new InvalidArgumentException('ID kejadian tidak valid.');
        return $id;
    }

    private function respond(bool $status, string $message, int $httpStatus = 200): void
    {
        http_response_code($httpStatus);
        echo json_encode(['status' => $status, 'data' => ['msg' => $message]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
