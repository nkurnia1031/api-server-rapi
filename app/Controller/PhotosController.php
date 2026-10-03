<?php

namespace app\Controller;

class PhotosController extends RapiEntityController
{
    public function __construct()
    {
        $this->judul = 'Photos';
        $this->allowedWhere = ['id', 'incidentId', 'uploadedBy'];
        $this->selectFilter = [];
        $this->fulltext = '`incidentId`, `url`, `caption`, `uploadedBy`';
        $this->mainModel = 'app\\Model\\Photo';
        $this->hapusHuruf = [];
        $this->formatUang = [];
        $this->except = [];
        $this->exceptExcel = [];
        $this->tambahan = ['files' => [], 'select' => [], 'options' => []];
        $this->Icon = 'fa fa-image';
        $this->Link = 'Photos';
        $this->files = ['url'];
        $this->SortBy = 'uploadedAt';
        $this->selectWhere = [];
        $this->memberScopedMutations = true;
    }

    public function afterDelete($data, $model)
    {
        if (!$data) {
            return;
        }

        foreach (['url', 'thumbnailUrl'] as $field) {
            $this->removeStoredMedia($data->{$field} ?? null);
        }
    }

    private function removeStoredMedia($value): void
    {
        $relativePath = trim((string) $value);
        if ($relativePath === '' || preg_match('/^[a-z][a-z\d+.-]*:\/\//i', $relativePath)) {
            return;
        }

        $isPrivate = str_starts_with($relativePath, 'private/');
        $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
        if ($relativePath === '' || str_contains($relativePath, '..')) {
            return;
        }

        if ($isPrivate) {
            $base = $this->configValue('INCIDENT_MEDIA_STORAGE_PATH');
            if ($base === '') {
                $projectRoot = dirname(__DIR__, 3);
                $base = dirname($projectRoot) . DIRECTORY_SEPARATOR . 'rapi-private-media';
            }
            $path = rtrim($base, '\\/') . DIRECTORY_SEPARATOR . basename($relativePath);
        } else {
            $path = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'upload' . DIRECTORY_SEPARATOR . $relativePath;
        }

        if (is_file($path) && is_writable($path)) {
            @unlink($path);
        }
    }
}
