<?php

namespace app\Controller;

class CustomMarkersController extends RapiEntityController
{
    public function __construct()
    {
        $this->judul = 'Custom Markers';
        $this->allowedWhere = ['id', 'markerTypeId', 'status', 'createdBy', 'updatedBy'];
        $this->selectFilter = [];
        $this->fulltext = '`title`, `description`, `status`, `notes`';
        $this->mainModel = 'app\\Model\\CustomMarker';
        $this->hapusHuruf = [];
        $this->formatUang = [];
        $this->except = [];
        $this->exceptExcel = [];
        $this->tambahan = ['files' => [], 'select' => [], 'options' => []];
        $this->Icon = 'fa fa-map-pin';
        $this->Link = 'CustomMarkers';
        $this->files = [];
        $this->SortBy = 'id';
        $this->selectWhere = [];
        $this->jsonFields = ['location', 'attributeValues'];
        $this->memberScopedMutations = true;
        $this->adminOnlyDelete = true;
    }

    public function setModelBefore($model)
    {
        if ($this->requestValue('variant') === 'active') {
            return $this->addCondition($model, 'custom_markers.status = ?', 'active');
        }

        return $model;
    }
}
