<?php

namespace app\Controller;

class EvacuationPointsController extends RapiEntityController
{
    public function __construct()
    {
        $this->judul = 'Evacuation Points';
        $this->allowedWhere = ['id', 'type', 'status', 'coordinatorMemberId', 'createdBy'];
        $this->selectFilter = [];
        $this->fulltext = '`name`, `type`, `description`, `status`, `contactPerson`, `notes`';
        $this->mainModel = 'app\\Model\\EvacuationPoint';
        $this->hapusHuruf = [];
        $this->formatUang = [];
        $this->except = [];
        $this->exceptExcel = [];
        $this->tambahan = ['files' => [], 'select' => [], 'options' => []];
        $this->Icon = 'fa fa-location-arrow';
        $this->Link = 'EvacuationPoints';
        $this->files = [];
        $this->SortBy = 'id';
        $this->selectWhere = [];
        $this->jsonFields = ['location', 'capacity', 'accessibility', 'facilities', 'taggedMemberIds'];
        $this->booleanFields = ['assembly'];
        $this->memberScopedMutations = true;
        $this->adminOnlyDelete = true;
    }

    public function setModelBefore($model)
    {
        if ($this->requestValue('variant') === 'operational') {
            return $this->addCondition($model, 'evacuation_points.status = ?', 'operational');
        }

        return $model;
    }
}
