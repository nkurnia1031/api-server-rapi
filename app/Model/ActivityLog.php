<?php

namespace app\Model;

class ActivityLog extends RapiEntityModel
{
    public $cekP = [];

    public function __construct()
    {
        $this->table = 'activity_logs';
        $this->primary = 'id';

        parent::__construct();

        foreach ($this->fields as $field => $meta) {
            $this->fields->$field->req = false;
        }
    }
}
