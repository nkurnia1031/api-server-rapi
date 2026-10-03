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

    public function BeforeInsert($model, $Request)
    {
        $this->normalizeAndAssertUniqueEmail($model, $Request);

        return parent::BeforeInsert($model, $Request);
    }

    public function BeforeUpdate($model, $Request)
    {
        $this->normalizeAndAssertUniqueEmail($model, $Request, $Request->key ?? null);

        return parent::BeforeUpdate($model, $Request);
    }

    private function normalizeAndAssertUniqueEmail($model, $Request, $ignoreId = null)
    {
        if (!isset($Request->input) || !isset($Request->input->email)) {
            return;
        }

        $email = trim((string) $Request->input->email);
        $Request->input->email = $email;

        if ($email === '') {
            return;
        }

        if ($ignoreId === null || $ignoreId === '') {
            $rows = $model->getDB()->run(
                'SELECT id FROM users WHERE LOWER(TRIM(email)) = LOWER(TRIM(?)) LIMIT 1',
                $email
            );
        } else {
            $rows = $model->getDB()->run(
                'SELECT id FROM users WHERE LOWER(TRIM(email)) = LOWER(TRIM(?)) AND id <> ? LIMIT 1',
                $email,
                $ignoreId
            );
        }

        if (!empty($rows)) {
            throw new \RuntimeException('Email sudah digunakan oleh user lain.');
        }
    }
}
