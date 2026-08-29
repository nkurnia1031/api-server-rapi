<?php

namespace app\Model;

class Photo extends RapiEntityModel
{
    public $cekP = [];

    public function __construct()
    {
        $this->table = 'photos';
        $this->primary = 'id';

        parent::__construct();

        foreach ($this->fields as $field => $meta) {
            $this->fields->$field->req = false;
        }
    }
}
