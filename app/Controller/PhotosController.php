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
}
