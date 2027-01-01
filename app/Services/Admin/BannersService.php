<?php

namespace App\Services\Admin;

use App\Models\Banners;
use App\Repositories\Contracts\BannersRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class BannersService
{
    private const HOMEPAGE_BANNER_CACHE_KEY = 'homepage:banners';

    protected $bannerRepo;

    public function __construct(BannersRepositoryInterface $bannerRepo)
    {
        $this->bannerRepo = $bannerRepo;
    }

    /**
     * @return LengthAwarePaginator
     */
    public function getAll(array $request = [], ?int $perPage = null)
    {
        return $this->bannerRepo->getAll($request, $perPage);
    }

    public function createBanner(array $data)
    {
        if (isset($data['image']) && $data['image'] != null) {
            $data['image'] = $data['image']->store('banner', 'public');
        }
        $banner = $this->bannerRepo->create($data);
        cache()->forget(self::HOMEPAGE_BANNER_CACHE_KEY);

        return $banner;
    }

    public function getById(int $id)
    {
        return $this->bannerRepo->getById($id);
    }

    public function update(int $id, array $data): Banners
    {
        if (isset($data['image']) && $data['image'] != null) {
            $data['image'] = $data['image']->store('banner', 'public');
        }
        $banner = $this->bannerRepo->update($id, $data);
        cache()->forget(self::HOMEPAGE_BANNER_CACHE_KEY);

        return $banner;
    }

    public function getBannerHome()
    {
        return $this->bannerRepo->getBannerHome();
    }

    public function delete(int $id)
    {
        cache()->forget(self::HOMEPAGE_BANNER_CACHE_KEY);
        $this->bannerRepo->delete($id);
    }
}
