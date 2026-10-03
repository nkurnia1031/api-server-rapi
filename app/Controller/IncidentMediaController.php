<?php

namespace app\Controller;

use InvalidArgumentException;

/** Authenticated media stream for incident photos and videos. */
class IncidentMediaController extends \app\Controller
{
    public function Upload($Request, $Session, $blade)
    {
        header('Content-Type: application/json');
        $uploadedPaths = [];
        $incidentId = null;
        $photoId = null;
        $temporaryFiles = $_FILES['photos'] ?? null;
        try {
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST') {
                $this->fail(405, 'Metode request tidak didukung.');
                return;
            }
            $user = $Session['admin'] ?? ($_SESSION['admin'] ?? null);
            if (!$user || !in_array(($user->role ?? null), ['admin', 'member'], true)) {
                $this->fail(403, 'Akses upload ditolak.');
                return;
            }
            $input = $Request->input ?? (object) [];
            $incidentId = $this->requiredId($input->incidentId ?? null);
            $db = $this->GetDB();
            $rows = $db->safeQuery('SELECT * FROM `incidents` WHERE `id` = ? LIMIT 1', [$incidentId]);
            $incident = $rows[0] ?? null;
            if (!$incident || (($user->role ?? null) === 'member' && !$this->canMemberUpdate($incident, $user))) {
                $this->fail(403, 'Anda tidak memiliki akses ke kejadian ini.');
                return;
            }
            $file = $this->normalizeUploadedFile($_FILES['input'] ?? null);
            if (!is_array($file)) {
                $this->fail(422, 'Lampiran tidak ditemukan.');
                return;
            }

            $_FILES['photos'] = [
                'name' => [$file['name'] ?? ''],
                'type' => [$file['type'] ?? ''],
                'tmp_name' => [$file['tmp_name'] ?? ''],
                'error' => [$file['error'] ?? UPLOAD_ERR_NO_FILE],
                'size' => [$file['size'] ?? 0],
            ];
            $now = date('Y-m-d H:i:s');
            $actorId = (string) ($user->id ?? '');
            $reportController = new IncidentReportsController();
            $db->beginTransaction();
            try {
                $records = $reportController->storeUploadedMedia($db, [[
                    'caption' => $input->caption ?? null,
                ]], $incidentId, $actorId, $now, $uploadedPaths);
                $photoId = $records[0]['id'] ?? null;
                $db->insert('photos', $this->filterColumns($db, 'photos', $records[0]));
                $db->commit();
            } catch (\Throwable $error) {
                if ($db->inTransaction()) $db->rollBack();
                throw $error;
            }
            echo json_encode(['status' => true, 'data' => ['msg' => 'Media berhasil diunggah.', 'data' => $records[0]]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (InvalidArgumentException $error) {
            $this->removeUploadedFiles($uploadedPaths);
            $this->fail(422, $error->getMessage());
        } catch (\Throwable $error) {
            $this->removeUploadedFiles($uploadedPaths);
            $errorMessage = $this->reportException(
                'Incident media upload failed',
                $error,
                array_filter([
                    'incidentId' => $incidentId,
                    'photoId' => $photoId,
                ], static fn ($value) => $value !== null && $value !== '')
            );
            $this->fail(
                500,
                $errorMessage !== '' ? $errorMessage : 'Media belum dapat diunggah.'
            );
        } finally {
            if ($temporaryFiles === null) unset($_FILES['photos']);
            else $_FILES['photos'] = $temporaryFiles;
        }
    }

    public function Stream($Request, $Session, $blade)
    {
        $photoId = trim((string) ($Request->photoId ?? $Request->id ?? ''));
        if ($photoId === '' || !preg_match('/^[A-Za-z0-9._:-]+$/', $photoId)) {
            $this->fail(422, 'Media tidak valid.');
            return;
        }

        try {
            $rows = $this->GetDB()->safeQuery(
                'SELECT `id`, `url`, `thumbnailUrl`, `mimeType`, `mediaType`, `uploadState` FROM `photos` WHERE `id` = ? LIMIT 1',
                [$photoId]
            );
            $photo = $rows[0] ?? null;
            if (!$photo || ($photo->uploadState ?? 'ready') !== 'ready') {
                $this->fail(404, 'Media tidak ditemukan.');
                return;
            }

            $requestedKind = (string) ($Request->kind ?? ($_GET['kind'] ?? ''));
            $kind = $requestedKind === 'thumbnail' ? 'thumbnailUrl' : 'url';
            $relativePath = (string) ($photo->{$kind} ?? '');
            if ($relativePath === '' || str_contains($relativePath, '..') || str_contains($relativePath, '\\')) {
                $this->fail(404, 'Media tidak ditemukan.');
                return;
            }

            $isPrivate = str_starts_with($relativePath, 'private/');
            $base = $isPrivate ? $this->privateMediaDirectory() : dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'upload';
            $filename = basename($relativePath);
            $path = $base . DIRECTORY_SEPARATOR . ($isPrivate ? $filename : $relativePath);
            if (!is_file($path) || !is_readable($path)) {
                $this->fail(404, 'Media tidak ditemukan.');
                return;
            }

            $mime = $requestedKind === 'thumbnail' ? 'image/jpeg' : (string) ($photo->mimeType ?? 'application/octet-stream');
            header('Content-Type: ' . $mime);
            header('Content-Disposition: inline; filename="' . basename($path) . '"');
            header('Content-Length: ' . (string) filesize($path));
            header('Cache-Control: private, no-store');
            header('X-Content-Type-Options: nosniff');
            readfile($path);
        } catch (\Throwable $error) {
            $errorMessage = $this->reportException(
                'Incident media stream failed',
                $error,
                ['photoId' => $photoId]
            );
            $this->fail(
                500,
                $errorMessage !== '' ? $errorMessage : 'Media tidak dapat diproses.'
            );
        }
    }

    private function privateMediaDirectory(): string
    {
        $configured = $this->configValue('INCIDENT_MEDIA_STORAGE_PATH');
        if ($configured !== '') {
            return rtrim($configured, '\\/');
        }

        $projectRoot = dirname(__DIR__, 3);
        return dirname($projectRoot) . DIRECTORY_SEPARATOR . 'rapi-private-media';
    }

    private function canMemberUpdate($incident, $user): bool
    {
        $ids = array_filter([(string) ($user->id ?? ''), (string) ($user->memberId ?? '')]);
        if (in_array((string) ($incident->createdBy ?? ''), $ids, true)) return true;
        $tagged = json_decode((string) ($incident->taggedMemberIds ?? ''), true);
        return (bool) array_intersect($ids, is_array($tagged) ? array_map('strval', $tagged) : []);
    }

    private function requiredId($value): string
    {
        $id = trim((string) $value);
        if ($id === '' || !preg_match('/^[A-Za-z0-9._:-]+$/', $id)) throw new InvalidArgumentException('ID media tidak valid.');
        return $id;
    }

    private function filterColumns($db, string $table, array $row): array
    {
        $columns = [];
        foreach ($db->safeQuery("SHOW COLUMNS FROM `{$table}`") as $column) {
            $name = (string) ($column->Field ?? '');
            if ($name !== '') $columns[$name] = true;
        }
        return array_intersect_key($row, $columns);
    }

    /**
     * PHP represents a multipart field named input[url] as parallel nested
     * arrays under $_FILES[input]. Normalize that shape before reusing the
     * aggregate report upload validator.
     */
    private function normalizeUploadedFile($inputFiles): ?array
    {
        if (!is_array($inputFiles)) {
            return null;
        }

        if (isset($inputFiles['url']) && is_array($inputFiles['url'])) {
            return $inputFiles['url'];
        }

        if (!is_array($inputFiles['name'] ?? null)) {
            return null;
        }

        return [
            'name' => $inputFiles['name']['url'] ?? '',
            'type' => $inputFiles['type']['url'] ?? '',
            'tmp_name' => $inputFiles['tmp_name']['url'] ?? '',
            'error' => $inputFiles['error']['url'] ?? UPLOAD_ERR_NO_FILE,
            'size' => $inputFiles['size']['url'] ?? 0,
        ];
    }

    private function removeUploadedFiles(array $paths): void
    {
        foreach ($paths as $path) if (is_file($path)) @unlink($path);
    }

    private function fail(int $status, string $message): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode(['status' => false, 'data' => ['msg' => $message]]);
    }
}
