<?php

namespace app\Controller;

class NeedsController extends RapiEntityController
{
    public function __construct()
    {
        $this->judul = 'Needs';
        $this->allowedWhere = ['id', 'incidentId', 'category', 'priorityLevel', 'createdBy'];
        $this->selectFilter = [];
        $this->fulltext = '`incidentId`, `category`, `itemName`, `unit`, `priorityLevel`, `notes`, `createdBy`';
        $this->mainModel = 'app\\Model\\Need';
        $this->hapusHuruf = [];
        $this->formatUang = [];
        $this->except = [];
        $this->exceptExcel = [];
        $this->tambahan = ['files' => [], 'select' => [], 'options' => []];
        $this->Icon = 'fa fa-box';
        $this->Link = 'Needs';
        $this->files = [];
        $this->SortBy = 'id';
        $this->selectWhere = [];
        $this->integerFields = ['quantityRequired', 'quantityFulfilled'];
        $this->memberScopedMutations = true;
    }
}
