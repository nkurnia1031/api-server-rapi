<?php

namespace app\Controller;

use \ParagonIE\EasyDB\EasyStatement;

abstract class RapiEntityController extends \app\Controller
{
    protected $jsonFields = [];
    protected $booleanFields = [];
    protected $integerFields = [];
    protected $memberScopedMutations = false;
    protected $adminOnlyDelete = false;
    protected $adminOnlyWrites = false;

    public function CRUD($Request, $Session, $blade)
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'POST'));
        $isAdmin = TrackingSupport::role($Session) === 'admin';

        if ($this->adminOnlyWrites && in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) && !$isAdmin) {
            TrackingSupport::response(false, ['msg' => 'Hanya admin yang dapat mengubah data ini.'], 403);
            return;
        }

        if ($this->adminOnlyDelete && $method === 'DELETE' && !$isAdmin) {
            TrackingSupport::response(false, ['msg' => 'Hanya admin yang dapat memindahkan data marker ke Sampah.'], 403);
            return;
        }

        if ($this->memberScopedMutations && in_array($method, ['PUT', 'PATCH', 'DELETE'], true) && !$isAdmin) {
            $key = $Request->key ?? null;
            if ($key) {
                $modelClass = $this->mainModel;
                $model = new $modelClass();
                $model->setModel($this->GetDB())->where($model->primary . ' = ?', $key)->getData();
                $row = $model->data->first();
                if ($row && !$this->rowBelongsToCurrentMember($row, $_SESSION['admin'] ?? null)) {
                    TrackingSupport::response(false, ['msg' => 'Anda hanya bisa mengubah data yang dibuat atau ditag ke Anda.'], 403);
                    return;
                }
            }
        }

        return parent::CRUD($Request, $Session, $blade);
    }

    public function BeforeInsert($model, $Request)
    {
        $user = $_SESSION['admin'] ?? null;

        if ($user && isset($Request->input) && isset($model->fields->createdBy) && empty($Request->input->createdBy)) {
            $Request->input->createdBy = $user->id ?? null;
        }

        if ($user && isset($Request->input) && isset($model->fields->createdRole) && empty($Request->input->createdRole)) {
            $Request->input->createdRole = $user->role ?? null;
        }

        return parent::BeforeInsert($model, $Request);
    }

    public function update($model, $Request, $output)
    {
        if ($this->memberScopedMutations) {
            $this->assertCanMutateRow($model, $Request->key ?? null);
        }

        return parent::update($model, $Request, $output);
    }

    public function hapus($model, $Request, $output)
    {
        if ($this->adminOnlyDelete && (($_SESSION['admin']->role ?? null) !== 'admin')) {
            throw new \Exception('Hanya admin yang dapat memindahkan data marker ke Sampah.');
        }

        if ($this->memberScopedMutations) {
            $this->assertCanMutateRow($model, $Request->key ?? null);
        }

        return parent::hapus($model, $Request, $output);
    }

    public function setModelAfter($model)
    {
        $jsonFields = $this->jsonFields;
        $booleanFields = $this->booleanFields;
        $integerFields = $this->integerFields;

        $model->data = $model->data->map(function ($row) use ($jsonFields, $booleanFields, $integerFields) {
            foreach ($jsonFields as $field) {
                if (!isset($row->$field) || $row->$field === '') {
                    continue;
                }

                if (is_string($row->$field)) {
                    $decoded = json_decode($row->$field);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $row->$field = $decoded;
                    }
                }
            }

            foreach ($booleanFields as $field) {
                if (isset($row->$field)) {
                    $row->$field = (bool) $row->$field;
                }
            }

            foreach ($integerFields as $field) {
                if (isset($row->$field)) {
                    $row->$field = (int) $row->$field;
                }
            }

            return $row;
        });

        return $model;
    }

    protected function addCondition($model, $condition, ...$values)
    {
        $where = $model->getStatement();
        $where->with($condition, ...$values);
        $model->setStatement($where);

        return $model;
    }

    protected function requestValue($key)
    {
        return $this->Request->$key ?? null;
    }

    protected function jsonPathEquals($column, $path, $value)
    {
        return [sprintf("JSON_UNQUOTE(JSON_EXTRACT(%s, '$.%s')) = ?", $column, $path), $value];
    }

    protected function assertCanMutateRow($model, $key)
    {
        $user = $_SESSION['admin'] ?? null;

        if (!$user) {
            throw new \Exception('Token tidak ditemukan di header');
        }

        if (($user->role ?? null) === 'admin') {
            return true;
        }

        $where = EasyStatement::open()->with("{$model->getTable()}.{$model->primary} = ?", $key);
        $model->setStatement($where);
        $model->all();
        $row = $model->data->first();

        if (!$row) {
            throw new \Exception('Data tidak ditemukan');
        }

        if ($this->rowBelongsToCurrentMember($row, $user)) {
            return true;
        }

        throw new \Exception('Anda hanya bisa mengubah data yang dibuat atau ditag ke Anda.');
    }

    private function rowBelongsToCurrentMember($row, $user)
    {
        if (self::memberMatchesRecord($row, $user)) {
            return true;
        }

        if (isset($row->incidentId) && trim((string) $row->incidentId) !== '') {
            $incidents = $this->GetDB()->safeQuery(
                'SELECT id, createdBy, reporterMemberId, taggedMemberIds FROM incidents WHERE id = ? LIMIT 1',
                [(string) $row->incidentId]
            );
            $parent = $incidents[0] ?? null;
            if ($parent && self::memberMatchesRecord($parent, $user)) {
                return true;
            }
        }

        return false;
    }

    public static function memberMatchesRecord($row, $user): bool
    {
        if (!$row || !$user) {
            return false;
        }

        $userAliases = self::relationAliasesStatic($user->id ?? null);
        $userAliases = array_merge($userAliases, self::relationAliasesStatic($user->memberId ?? null));
        $userAliases = array_unique(array_filter($userAliases));

        $rowAliases = [];
        foreach (['createdBy', 'memberId', 'member_id', 'reporterMemberId', 'coordinatorMemberId', 'updatedBy', 'uploadedBy'] as $field) {
            if (isset($row->$field)) {
                $rowAliases = array_merge($rowAliases, self::relationAliasesStatic($row->$field));
            }
        }

        $tagged = $row->taggedMemberIds ?? [];
        if (is_string($tagged)) {
            $decoded = json_decode($tagged);
            $tagged = json_last_error() === JSON_ERROR_NONE ? $decoded : [];
        }
        if (is_array($tagged) || $tagged instanceof \Traversable) {
            foreach ($tagged as $id) {
                $rowAliases = array_merge($rowAliases, self::relationAliasesStatic($id));
            }
        }

        return count(array_intersect($userAliases, array_unique(array_filter($rowAliases)))) > 0;
    }

    private static function relationAliasesStatic($value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        $raw = trim((string) $value);
        $numeric = preg_match('/^MBR-0*([0-9]+)$/i', $raw, $matches) ? $matches[1] : $raw;
        $aliases = [$raw, $numeric];

        if (preg_match('/([0-9]+)$/', $numeric, $digits)) {
            $number = (string) ((int) $digits[1]);
            $aliases[] = $number;
            $aliases[] = 'MBR-' . str_pad($digits[1], 3, '0', STR_PAD_LEFT);
            $aliases[] = 'MBR-' . str_pad($number, 3, '0', STR_PAD_LEFT);
        }

        return array_values(array_unique(array_filter($aliases)));
    }
}
