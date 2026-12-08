<?php

namespace App\Services\Users;

use App\Repositories\Contracts\BannersRepositoryInterface;

class BannerService
{
    public function __construct(
        private readonly BannersRepositoryInterface $bannerRepository,
    ) {}

    public function getBannerHome()
    {
        return $this->bannerRepository->getBannerHome();
    }
}
