<?php

namespace App\Repositories\Contracts;

use App\Models\Product;

interface ComboItemRepositoryInterface
{
    public function create(array $data): Product;
}
