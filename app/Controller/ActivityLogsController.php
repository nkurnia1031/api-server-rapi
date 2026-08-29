<?php

namespace app\Controller;

class ActivityLogsController extends RapiEntityController
{
    public function __construct()
    {
        $this->judul = 'Activity Logs';
        $this->allowedWhere = ['id', 'incidentId', 'type', 'referenceId', 'createdBy'];
        $this->selectFilter = [];
        $this->fulltext = '`incidentId`, `type`, `referenceId`, `title`, `description`, `createdBy`';
        $this->mainModel = 'app\\Model\\ActivityLog';
        $this->hapusHuruf = [];
        $this->formatUang = [];
        $this->except = [];
        $this->exceptExcel = [];
        $this->tambahan = ['files' => [], 'select' => [], 'options' => []];
        $this->Icon = 'fa fa-history';
        $this->Link = 'ActivityLogs';
        $this->files = [];
        $this->SortBy = 'createdAt';
        $this->selectWhere = [];
        $this->memberScopedMutations = true;
    }
}
