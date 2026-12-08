<?php

namespace App\Repositories\Contracts;

use App\Models\Banners;
use Illuminate\Pagination\LengthAwarePaginator;

interface BannersRepositoryInterface
{
    /**
     * @param  array  $filter
     * @param  int  $perPage
     * @return LengthAwarePaginator
     */

    // public function getALl(array $filter = [], ?int $perPage = null): LengthAwarePaginator;
    public function create(array $data): Banners;

    public function update(int $id, array $data): Banners;

    public function getById(int $id): Banners;

    public function getBannerHome();

    public function delete(int $id);
}
