<?php

namespace app\Model;

class CustomMarkerType extends RapiEntityModel
{
    public $cekP = [];

    public function __construct()
    {
        $this->table = 'custom_marker_types';
        $this->primary = 'id';
        $this->jsonFields = ['attributes'];
        $this->booleanFields = ['isActive'];

        parent::__construct();

        foreach ($this->fields as $field => $meta) {
            $this->fields->$field->req = false;
        }
    }
}
