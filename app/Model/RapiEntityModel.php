<?php

namespace app\Model;

abstract class RapiEntityModel extends ModelNew
{
    protected $jsonFields = [];
    protected $booleanFields = [];

    public function ProsesField($Request)
    {
        $fields = array_keys(get_object_vars($this->fields));
        $input = is_object($Request) ? ($Request->input ?? null) : null;

        if (is_array($input)) {
            $input = (object) $input;
        }

        if (!is_object($input)) {
            throw new \InvalidArgumentException('Payload input wajib berupa object.');
        }

        return collect($input)
            ->only($fields)
            ->reject(function ($item, $key) {
                // Soft-delete state is managed by the API and must never be
                // writable from a client payload.
                return $key === 'deletedAt';
            })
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

        // Primary keys are server-owned. A stale browser counter or a copied
        // payload must never be able to select the key of a new row.
        unset($input[$this->primary]);

        if (empty($input)) {
            throw new \InvalidArgumentException('Tidak ada field valid untuk disimpan.');
        }

        foreach ($this->cekP as $k) {
            $this->cekUnik($k, $input, $Request);
        }

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $input[$this->primary] = $this->generatePrimaryKey();

            try {
                $this->getDB()->insert($this->table, $input);
                return $input[$this->primary];
            } catch (\PDOException $error) {
                // The existence check in generatePrimaryKey closes the
                // normal path; retry once more for the rare concurrent race.
                if ((string) $error->getCode() !== '23000') {
                    throw $error;
                }
            }
        }

        throw new \RuntimeException('ID baru tidak dapat dibuat secara unik.');
    }

    protected function generatePrimaryKey(): string
    {
        $prefixes = [
            'incidents' => 'INC-',
            'victims' => 'VIC-',
            'needs' => 'NEED-',
            'photos' => 'PHT-',
            'activity_logs' => 'LOG-',
            'need_distribution_history' => 'NDH-',
            'shelters' => 'SHL-',
            'evacuation_points' => 'EVP-',
            'custom_marker_types' => 'CMT-',
            'custom_markers' => 'CM-',
            'users' => 'USR-',
        ];
        $prefix = $prefixes[$this->table] ?? 'ENT-';

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $candidate = $prefix . date('ymdHis') . bin2hex(random_bytes(5));
            $existing = $this->getDB()->safeQuery(
                "SELECT `{$this->primary}` FROM `{$this->table}` WHERE `{$this->primary}` = ? LIMIT 1",
                [$candidate]
            );

            if (count($existing) === 0) {
                return $candidate;
            }
        }

        throw new \RuntimeException('ID baru tidak dapat dibuat secara unik.');
    }
}
