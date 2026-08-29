<?php

namespace app\Model;

class Need extends RapiEntityModel
{
    public $cekP = [];

    public function __construct()
    {
        $this->table = 'needs';
        $this->primary = 'id';

        parent::__construct();

        foreach ($this->fields as $field => $meta) {
            $this->fields->$field->req = false;
        }
    }
}
