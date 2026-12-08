<?php

namespace App\Enums;

enum ProductSortOrder: string
{
    const DEFAULT = 'default';

    const PRICE_ASC = 'price_asc';

    const PRICE_DESC = 'price_desc';

    const NEWEST = 'newest';

    const MOST_SOLD = 'most_sold';
}
