<?php

namespace app\Model;

class Shelter extends RapiEntityModel
{
    public $cekP = [];

    public function __construct()
    {
        $this->table = 'shelters';
        $this->primary = 'id';
        $this->jsonFields = ['location', 'capacity', 'facilities', 'contact', 'taggedMemberIds'];

        parent::__construct();

        foreach ($this->fields as $field => $meta) {
            $this->fields->$field->req = false;
        }
    }
}
