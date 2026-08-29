<?php

namespace app\Model;

class Incident extends RapiEntityModel
{
    public $cekP = [];

    public function __construct()
    {
        $this->table = 'incidents';
        $this->primary = 'id';
        $this->jsonFields = [
            'location',
            'victimsSummary',
            'taggedMemberIds',
            'damagedFacilities',
            'impactedLivelihoods',
            'conditionUpdates',
        ];

        parent::__construct();

        foreach ($this->fields as $field => $meta) {
            $this->fields->$field->req = false;
        }
    }
}
