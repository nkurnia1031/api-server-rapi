<?php

namespace app\Controller;

class LogController extends \app\Controller
{
    public function __construct()
    {
        $this->judul = 'Log';
        $this->allowedWhere = ['idLog', 'tipe', 'entitas', 'aksi', 'idAnggota', 'created_at'];
        $this->selectFilter = [];
        $this->fulltext = '`tipe`, `entitas`, `aksi`, `tambahan`';
        $this->mainModel = 'app\\Model\\Log';
        $this->hapusHuruf = [];
        $this->formatUang = [];
        $this->except = ['idLog'];
        $this->exceptExcel = [];
        $this->tambahan = [
  'files' =>
  [
  ],
  'select' =>
  [
  ],
  'options' =>
  [
  ],
];
        $this->Icon = 'fa fa-clock';
        $this->Link = 'Log';
        $this->files = [];
        $this->SortBy = 'idLog';
        $this->selectWhere = [];
    }

    public function setModelBefore($model)
    {
        return $model;
    }

    public function setModelAfter($model)
    {
        return $model;
    }

    public function setModelForExcel($data)
    {
        return $data;
    }

    public function CRUD($Request, $Session, $blade)
    {
        http_response_code(403);
        echo json_encode([
            'status' => false,
            'data' => [
                'msg' => 'Log bersifat read-only.',
            ],
        ]);
    }
}
