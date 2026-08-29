<?php

namespace app\Model;

class User extends RapiEntityModel
{
    public $cekP = [];

    public function __construct()
    {
        $this->table = 'users';
        $this->primary = 'id';
        $this->booleanFields = ['isActive'];

        parent::__construct();

        foreach ($this->fields as $field => $meta) {
            $this->fields->$field->req = false;
        }
    }
}
