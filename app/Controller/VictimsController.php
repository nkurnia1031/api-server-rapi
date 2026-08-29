<?php

namespace app\Controller;

class VictimsController extends RapiEntityController
{
    public function __construct()
    {
        $this->judul = 'Victims';
        $this->allowedWhere = ['id', 'incidentId', 'gender', 'conditionStatus', 'createdBy'];
        $this->selectFilter = [];
        $this->fulltext = '`incidentId`, `fullName`, `groupedIdentifier`, `ageRange`, `gender`, `conditionStatus`, `evacuationLocation`, `notes`, `createdBy`';
        $this->mainModel = 'app\\Model\\Victim';
        $this->hapusHuruf = [];
        $this->formatUang = [];
        $this->except = [];
        $this->exceptExcel = [];
        $this->tambahan = ['files' => [], 'select' => [], 'options' => []];
        $this->Icon = 'fa fa-user-injured';
        $this->Link = 'Victims';
        $this->files = [];
        $this->SortBy = 'id';
        $this->selectWhere = [];
        $this->memberScopedMutations = true;
    }
}
