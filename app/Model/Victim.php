<?php

namespace app\Model;

class Victim extends RapiEntityModel
{
    public $cekP = [];

    public function __construct()
    {
        $this->table = 'victims';
        $this->primary = 'id';

        parent::__construct();

        foreach ($this->fields as $field => $meta) {
            $this->fields->$field->req = false;
        }
    }
}
