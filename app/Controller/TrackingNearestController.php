<?php

namespace app\Controller;

use InvalidArgumentException;

class TrackingNearestController extends \app\Controller
{
    public function IndexApi($Request, $Session, $blade)
    {
        if (!TrackingSupport::featureOrRespond()) return;
        try {
            [$latitude, $longitude] = $this->targetCoordinates($Request);
            $rows = $this->GetDB()->safeQuery('SELECT * FROM tracking_units WHERE isActive = 1 ORDER BY name ASC');
            $data = [];
            foreach ($rows as $row) {
                if ($row->lastLatitude === null || $row->lastLongitude === null) continue;
                $data[] = [
                    'unitId' => (string) $row->id,
                    'code' => (string) $row->code,
                    'name' => (string) $row->name,
                    'type' => (string) $row->type,
                    'status' => (string) $row->status,
                    'distanceM' => $this->distanceMeters($latitude, $longitude, (float) $row->lastLatitude, (float) $row->lastLongitude),
                    'lastSeenAt' => $row->lastReceivedAt,
                ];
            }
            usort($data, static fn ($a, $b) => $a['distanceM'] <=> $b['distanceM']);
            TrackingSupport::response(true, ['data' => array_slice($data, 0, 20), 'target' => ['latitude' => $latitude, 'longitude' => $longitude], 'source' => 'haversine']);
        } catch (InvalidArgumentException $error) {
            TrackingSupport::response(false, ['msg' => $error->getMessage()], 422);
        } catch (\Throwable $error) {
            TrackingSupport::error($this, 'Tracking nearest read failed', $error, 503);
        }
    }

    private function targetCoordinates($request): array
    {
        $latitude = TrackingSupport::number($request, 'latitude', -90, 90);
        $longitude = TrackingSupport::number($request, 'longitude', -180, 180);
        if ($latitude !== null && $longitude !== null) return [$latitude, $longitude];

        $incidentId = trim((string) ($request->incidentId ?? ''));
        if ($incidentId === '') throw new InvalidArgumentException('Koordinat target atau incidentId wajib diisi.');
        $rows = $this->GetDB()->run('SELECT location FROM incidents WHERE id = ? LIMIT 1', $incidentId);
        $location = TrackingSupport::decodeJson($rows[0]->location ?? null, []);
        $latitude = is_array($location) ? (float) ($location['latitude'] ?? 0) : 0;
        $longitude = is_array($location) ? (float) ($location['longitude'] ?? 0) : 0;
        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180 || ($latitude === 0.0 && $longitude === 0.0)) throw new InvalidArgumentException('Lokasi insiden tidak memiliki koordinat valid.');
        return [$latitude, $longitude];
    }

    public function distanceMeters(float $latitudeA, float $longitudeA, float $latitudeB, float $longitudeB): float
    {
        $earthRadius = 6371000;
        $latDelta = deg2rad($latitudeB - $latitudeA);
        $lonDelta = deg2rad($longitudeB - $longitudeA);
        $a = sin($latDelta / 2) ** 2 + cos(deg2rad($latitudeA)) * cos(deg2rad($latitudeB)) * sin($lonDelta / 2) ** 2;
        return round($earthRadius * 2 * atan2(sqrt($a), sqrt(max(0, 1 - $a))), 2);
    }
}
