<?php

namespace App\Observers;

use App\Models\Product;
use Ramsey\Uuid\Rfc4122\UuidV4;

class ProductObserver
{
    public function creating(Product $product)
    {
        $product->uuid = UuidV4::uuid4()->toString();
    }
}
