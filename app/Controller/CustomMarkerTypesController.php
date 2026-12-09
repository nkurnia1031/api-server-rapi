<?php

namespace app\Controller;

class CustomMarkerTypesController extends RapiEntityController
{
    public function __construct()
    {
        $this->judul = 'Custom Marker Types';
        $this->allowedWhere = ['id', 'iconType', 'markerShape', 'isActive', 'createdBy'];
        $this->selectFilter = [];
        $this->fulltext = '`name`, `description`, `iconType`, `markerShape`';
        $this->mainModel = 'app\\Model\\CustomMarkerType';
        $this->hapusHuruf = [];
        $this->formatUang = [];
        $this->except = [];
        $this->exceptExcel = [];
        $this->tambahan = ['files' => [], 'select' => [], 'options' => []];
        $this->Icon = 'fa fa-map-marker';
        $this->Link = 'CustomMarkerTypes';
        $this->files = [];
        $this->SortBy = 'id';
        $this->selectWhere = [];
        $this->jsonFields = ['attributes'];
        $this->booleanFields = ['isActive'];
        $this->adminOnlyWrites = true;
        $this->adminOnlyDelete = true;
    }

    public function setModelBefore($model)
    {
        if ($this->requestValue('variant') === 'active') {
            return $this->addCondition($model, 'custom_marker_types.isActive = ?', 1);
        }

        return $model;
    }
}
