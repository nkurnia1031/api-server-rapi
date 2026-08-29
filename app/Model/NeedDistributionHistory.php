<?php

namespace app\Model;

class NeedDistributionHistory extends RapiEntityModel
{
    public $cekP = [];

    public function __construct()
    {
        $this->table = 'need_distribution_history';
        $this->primary = 'id';

        parent::__construct();

        foreach ($this->fields as $field => $meta) {
            $this->fields->$field->req = false;
        }
    }
}
