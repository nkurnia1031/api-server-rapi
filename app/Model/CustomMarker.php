<?php

namespace app\Model;

class CustomMarker extends RapiEntityModel
{
    public $cekP = [];

    public function __construct()
    {
        $this->table = 'custom_markers';
        $this->primary = 'id';
        $this->jsonFields = ['location', 'attributeValues'];

        parent::__construct();

        foreach ($this->fields as $field => $meta) {
            $this->fields->$field->req = false;
        }
    }
}
