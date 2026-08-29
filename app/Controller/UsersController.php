<?php

namespace app\Controller;

class UsersController extends RapiEntityController
{
    public function __construct()
    {
        $this->judul = 'Users';
        $this->allowedWhere = ['id', 'email', 'role', 'name', 'display_label', 'memberId', 'isActive'];
        $this->selectFilter = [];
        $this->fulltext = '`email`, `role`, `name`, `display_label`, `memberId`';
        $this->mainModel = 'app\\Model\\User';
        $this->hapusHuruf = [];
        $this->formatUang = [];
        $this->except = ['password'];
        $this->exceptExcel = ['password'];
        $this->tambahan = ['files' => [], 'select' => [], 'options' => []];
        $this->Icon = 'fa fa-user';
        $this->Link = 'Users';
        $this->files = [];
        $this->SortBy = 'id';
        $this->selectWhere = [];
        $this->booleanFields = ['isActive'];
    }

    public function setModelAfter($model)
    {
        $model = parent::setModelAfter($model);

        $model->data = $model->data->map(function ($row) {
            unset($row->password);
            return $row;
        });

        return $model;
    }
}
