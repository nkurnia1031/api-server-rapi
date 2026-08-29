<?php

namespace app\Model;

class EvacuationPoint extends RapiEntityModel
{
    public $cekP = [];

    public function __construct()
    {
        $this->table = 'evacuation_points';
        $this->primary = 'id';
        $this->jsonFields = ['location', 'capacity', 'accessibility', 'facilities', 'taggedMemberIds'];
        $this->booleanFields = ['assembly'];

        parent::__construct();

        foreach ($this->fields as $field => $meta) {
            $this->fields->$field->req = false;
        }
    }
}
