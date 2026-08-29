<?php

namespace app\Model;

class Log extends ModelNew
{
    public $cekP = [];

    public function __construct()
    {
        $this->table = 'log';
        $this->primary = 'idLog';

        parent::__construct();

        foreach ($this->fields as $field => $meta) {
            $this->fields->$field->req = false;
        }
    }

    public function ProsesField($Request)
    {
        $fields = array_keys(get_object_vars($this->fields));

        return collect($Request->input)
            ->only($fields)
            ->filter(function ($item) {
                return $item !== "";
            })
            ->toArray();
    }
}
