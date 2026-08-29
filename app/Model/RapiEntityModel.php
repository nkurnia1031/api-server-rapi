<?php

namespace app\Model;

abstract class RapiEntityModel extends ModelNew
{
    protected $jsonFields = [];
    protected $booleanFields = [];

    public function ProsesField($Request)
    {
        $fields = array_keys(get_object_vars($this->fields));

        return collect($Request->input)
            ->only($fields)
            ->map(function ($item, $key) {
                if (in_array($key, $this->jsonFields, true)) {
                    if (is_string($item)) {
                        return $item;
                    }

                    return json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }

                if (in_array($key, $this->booleanFields, true)) {
                    return filter_var($item, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
                }

                return $item;
            })
            ->filter(function ($item) {
                return $item !== "";
            })
            ->toArray();
    }

    public function addData($Request)
    {
        $input = $this->ProsesField($Request);

        foreach ($this->cekP as $k) {
            $this->cekUnik($k, $input, $Request);
        }

        if (empty($input[$this->primary])) {
            $input[$this->primary] = uniqid('', true);
        }

        $this->getDB()->insert($this->table, $input);

        return $input[$this->primary];
    }
}
