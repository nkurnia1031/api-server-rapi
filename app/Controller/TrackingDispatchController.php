<?php

namespace app\Controller;

use InvalidArgumentException;

class TrackingDispatchController extends \app\Controller
{
    private const DEFAULT_ROUTING_URL = 'https://api.heigit.org/openrouteservice/v2/directions';

    public function IndexApi($Request, $Session, $blade)
    {
        if (!TrackingSupport::featureOrRespond()) return;
        try {
            $where = ['1=1'];
            $values = [];
            foreach (['incidentId', 'unitId', 'status'] as $key) {
                if (!empty($Request->$key)) { $where[] = "d.{$key} = ?"; $values[] = (string) $Request->$key; }
            }
            $rows = $this->GetDB()->safeQuery('SELECT d.* FROM tracking_dispatches d WHERE ' . implode(' AND ', $where) . ' ORDER BY d.requestedAt DESC LIMIT 1000', $values);
            $data = array_map([$this, 'normalizeDispatch'], $rows);
            TrackingSupport::response(true, ['fields' => [], 'data' => $data, 'meta' => ['page' => 1, 'limit' => count($data), 'total' => count($data), 'totalPages' => 1], 'filter' => [], 'primary' => 'id', 'request' => get_object_vars($Request), 'tambahan' => ['tracking' => true]]);
        } catch (\Throwable $error) {
            TrackingSupport::error($this, 'Tracking dispatch read failed', $error, 503);
        }
    }

    public function CRUD($Request, $Session, $blade)
    {
        if (!TrackingSupport::featureOrRespond()) return;
        if (TrackingSupport::role($Session) !== 'admin') {
            TrackingSupport::response(false, ['msg' => 'Hanya admin yang dapat mengelola dispatch.'], 403);
            return;
        }
        try {
            $input = TrackingSupport::input($Request);
            $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'POST'));
            if ($method === 'POST') { $this->create($input, $Session); return; }
            if ($method === 'PUT') { $this->updateDispatch($Request, $input, $Session); return; }
            throw new InvalidArgumentException('Metode dispatch tidak didukung.');
        } catch (InvalidArgumentException $error) {
            TrackingSupport::response(false, ['msg' => $error->getMessage()], 422);
        } catch (\Throwable $error) {
            TrackingSupport::error($this, 'Tracking dispatch mutation failed', $error);
        }
    }

    private function create(object $input, $session): void
    {
        $incidentId = TrackingSupport::id($input, 'incidentId');
        $unitId = TrackingSupport::id($input, 'unitId');
        $db = $this->GetDB();
        $incident = $db->run('SELECT location FROM incidents WHERE id = ? LIMIT 1', $incidentId)[0] ?? null;
        $unit = $db->run('SELECT * FROM tracking_units WHERE id = ? AND isActive = 1 LIMIT 1', $unitId)[0] ?? null;
        if (!$incident) throw new InvalidArgumentException('Kejadian tidak ditemukan.');
        if (!$unit) throw new InvalidArgumentException('Unit aktif tidak ditemukan.');
        $location = TrackingSupport::decodeJson($incident->location ?? null, []);
        $targetLat = (float) ($location['latitude'] ?? 0);
        $targetLng = (float) ($location['longitude'] ?? 0);
        if ($targetLat === 0.0 && $targetLng === 0.0) throw new InvalidArgumentException('Kejadian tidak memiliki koordinat valid.');

        $distance = null;
        if ($unit->lastLatitude !== null && $unit->lastLongitude !== null) {
            $distance = (new TrackingNearestController())->distanceMeters($targetLat, $targetLng, (float) $unit->lastLatitude, (float) $unit->lastLongitude);
        }
        $estimate = $this->routeEstimate($targetLat, $targetLng, $unit->lastLatitude, $unit->lastLongitude, $distance);
        $now = TrackingSupport::now();
        $id = TrackingSupport::generatedId('DSP-');
        $actor = TrackingSupport::actor($session)['id'];
        $db->insert('tracking_dispatches', [
            'id' => $id,
            'incidentId' => $incidentId,
            'unitId' => $unitId,
            'status' => 'requested',
            'distanceM' => $estimate['distanceM'],
            'etaSeconds' => $estimate['etaSeconds'],
            'routeProvider' => $estimate['provider'],
            'notes' => TrackingSupport::nullableString($input, 'notes', 2000),
            'requestedBy' => $actor,
            'requestedAt' => $now,
            'createdAt' => $now,
            'updatedAt' => $now,
        ]);
        TrackingSupport::response(true, ['msg' => 'Dispatch berhasil dibuat.', 'data' => $this->normalizeDispatch($db->run('SELECT * FROM tracking_dispatches WHERE id = ? LIMIT 1', $id)[0])]);
    }

    private function updateDispatch($request, object $input, $session): void
    {
        $id = TrackingSupport::id($request, 'key');
        $status = TrackingSupport::enum($input, 'status', TrackingSupport::DISPATCH_STATUSES, 'requested');
        $rows = $this->GetDB()->run('SELECT id FROM tracking_dispatches WHERE id = ? LIMIT 1', $id);
        if (!$rows) throw new InvalidArgumentException('Dispatch tidak ditemukan.');
        $now = TrackingSupport::now();
        $actor = TrackingSupport::actor($session)['id'];
        $data = ['status' => $status, 'updatedAt' => $now];
        if (property_exists($input, 'notes')) $data['notes'] = TrackingSupport::nullableString($input, 'notes', 2000);
        if ($status === 'acknowledged') { $data['acknowledgedBy'] = $actor; $data['acknowledgedAt'] = $now; }
        if ($status === 'on_scene') $data['arrivedAt'] = $now;
        if ($status === 'completed') $data['completedAt'] = $now;
        if ($status === 'cancelled') $data['cancelledAt'] = $now;
        $this->GetDB()->update('tracking_dispatches', $data, ['id' => $id]);
        TrackingSupport::response(true, ['msg' => 'Status dispatch diperbarui.', 'data' => ['id' => $id, 'status' => $status]]);
    }

    private function routeEstimate(float $targetLat, float $targetLng, $unitLat, $unitLng, ?float $fallbackDistance): array
    {
        if ($fallbackDistance === null || $unitLat === null || $unitLng === null) return ['distanceM' => null, 'etaSeconds' => null, 'provider' => null];
        $base = $_ENV['TRACKING_ROUTING_URL'] ?? $_SERVER['TRACKING_ROUTING_URL'] ?? getenv('TRACKING_ROUTING_URL');
        $base = trim((string) $base) ?: self::DEFAULT_ROUTING_URL;
        $apiKey = trim((string) ($_ENV['TRACKING_ROUTING_API_KEY'] ?? $_SERVER['TRACKING_ROUTING_API_KEY'] ?? getenv('TRACKING_ROUTING_API_KEY')));
        if ($apiKey === '') return ['distanceM' => $fallbackDistance, 'etaSeconds' => null, 'provider' => 'haversine'];

        $profile = strtolower(trim((string) ($_ENV['TRACKING_ROUTING_PROFILE'] ?? $_SERVER['TRACKING_ROUTING_PROFILE'] ?? getenv('TRACKING_ROUTING_PROFILE'))));
        $profile = in_array($profile, ['driving-car', 'driving-hgv', 'cycling-regular', 'cycling-road', 'cycling-mountain', 'cycling-electric', 'foot-walking', 'foot-hiking', 'wheelchair'], true)
            ? $profile
            : 'driving-car';
        $url = rtrim($base, '/') . '/' . rawurlencode($profile) . '/json';
        $requestBody = json_encode([
            'coordinates' => [
                [(float) $unitLng, (float) $unitLat],
                [$targetLng, $targetLat],
            ],
            'instructions' => false,
            'geometry' => false,
        ], JSON_UNESCAPED_SLASHES);
        $body = is_string($requestBody) ? $this->requestRoute($url, $apiKey, $requestBody) : null;
        $payload = is_string($body) ? json_decode($body, true) : null;
        $route = is_array($payload) ? ($payload['routes'][0] ?? null) : null;
        $summary = is_array($route) ? ($route['summary'] ?? null) : null;
        if (is_array($summary) && isset($summary['distance'], $summary['duration'])) {
            return ['distanceM' => (float) $summary['distance'], 'etaSeconds' => (int) round((float) $summary['duration']), 'provider' => 'heigit'];
        }
        return ['distanceM' => $fallbackDistance, 'etaSeconds' => null, 'provider' => 'haversine_fallback'];
    }

    private function requestRoute(string $url, string $apiKey, string $requestBody): ?string
    {
        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: ' . $apiKey,
        ];

        if (function_exists('curl_init')) {
            $handle = curl_init($url);
            if ($handle === false) return null;
            curl_setopt_array($handle, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $requestBody,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_TIMEOUT => 3,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            $body = curl_exec($handle);
            $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
            curl_close($handle);
            return is_string($body) && $status >= 200 && $status < 300 ? $body : null;
        }

        if (!filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) return null;
        $context = stream_context_create(['http' => [
            'method' => 'POST',
            'timeout' => 3,
            'ignore_errors' => true,
            'header' => implode("\r\n", $headers),
            'content' => $requestBody,
        ]]);
        $body = @file_get_contents($url, false, $context);
        return is_string($body) ? $body : null;
    }

    private function normalizeDispatch($row): array
    {
        return [
            'id' => (string) $row->id,
            'incidentId' => (string) $row->incidentId,
            'unitId' => (string) $row->unitId,
            'status' => (string) $row->status,
            'distanceM' => $row->distanceM === null ? null : (float) $row->distanceM,
            'etaSeconds' => $row->etaSeconds === null ? null : (int) $row->etaSeconds,
            'routeProvider' => $row->routeProvider,
            'notes' => $row->notes,
            'requestedBy' => (string) $row->requestedBy,
            'acknowledgedBy' => $row->acknowledgedBy,
            'requestedAt' => $row->requestedAt,
            'acknowledgedAt' => $row->acknowledgedAt,
            'arrivedAt' => $row->arrivedAt,
            'completedAt' => $row->completedAt,
            'cancelledAt' => $row->cancelledAt,
            'createdAt' => $row->createdAt,
            'updatedAt' => $row->updatedAt,
        ];
    }
}
