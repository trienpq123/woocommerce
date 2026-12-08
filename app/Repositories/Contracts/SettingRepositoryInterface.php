<?php

namespace App\Repositories\Contracts;

interface SettingRepositoryInterface
{
    public function all();

    public function get(string $key, $default = null);

    public function set(array $data);
}
