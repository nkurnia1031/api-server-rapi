<?php

namespace app\Controller;

class NeedDistributionHistoryController extends RapiEntityController
{
    public function __construct()
    {
        $this->judul = 'Need Distribution History';
        $this->allowedWhere = ['id', 'needId', 'updatedBy'];
        $this->selectFilter = [];
        $this->fulltext = '`needId`, `updatedBy`, `notes`';
        $this->mainModel = 'app\\Model\\NeedDistributionHistory';
        $this->hapusHuruf = [];
        $this->formatUang = [];
        $this->except = [];
        $this->exceptExcel = [];
        $this->tambahan = ['files' => [], 'select' => [], 'options' => []];
        $this->Icon = 'fa fa-list';
        $this->Link = 'NeedDistributionHistory';
        $this->files = [];
        $this->SortBy = 'changedAt';
        $this->selectWhere = [];
        $this->integerFields = ['previousQuantityRequired', 'newQuantityRequired', 'previousQuantityFulfilled', 'newQuantityFulfilled'];
        $this->memberScopedMutations = true;
    }
}
