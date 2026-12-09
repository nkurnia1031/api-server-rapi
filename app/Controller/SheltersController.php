<?php

namespace app\Controller;

class SheltersController extends RapiEntityController
{
    public function __construct()
    {
        $this->judul = 'Shelters';
        $this->allowedWhere = ['id', 'type', 'status', 'coordinatorMemberId', 'createdBy'];
        $this->selectFilter = [];
        $this->fulltext = '`name`, `type`, `description`, `status`, `notes`';
        $this->mainModel = 'app\\Model\\Shelter';
        $this->hapusHuruf = [];
        $this->formatUang = [];
        $this->except = [];
        $this->exceptExcel = [];
        $this->tambahan = ['files' => [], 'select' => [], 'options' => []];
        $this->Icon = 'fa fa-home';
        $this->Link = 'Shelters';
        $this->files = [];
        $this->SortBy = 'id';
        $this->selectWhere = [];
        $this->jsonFields = ['location', 'capacity', 'facilities', 'contact', 'taggedMemberIds'];
        $this->memberScopedMutations = true;
        $this->adminOnlyDelete = true;
    }

    public function setModelBefore($model)
    {
        if ($this->requestValue('variant') === 'active') {
            return $this->addCondition($model, 'shelters.status = ?', 'active');
        }

        return $model;
    }
}
