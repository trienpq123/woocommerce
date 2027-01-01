<?php

namespace App\Providers;

use App\Contracts\CancelsOrders;
use App\Repositories\ArticleRepository;
use App\Repositories\AttributeRepository;
use App\Repositories\BannersRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\ComboItemRepository;
use App\Repositories\Contracts\ArticleRepositoryInterface;
use App\Repositories\Contracts\AttributeRepositoryInterface;
use App\Repositories\Contracts\BannersRepositoryInterface;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\ComboItemRepositoryInterface;
use App\Repositories\Contracts\CouponRepositoryInterface;
use App\Repositories\Contracts\DashboardWidgetRepositoryInterface;
use App\Repositories\Contracts\MenuItemRepositoryInterface;
use App\Repositories\Contracts\MenusRepositoryInterface;
use App\Repositories\Contracts\OrdersRepositoryInterface;
use App\Repositories\Contracts\PermissionRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\RoleRepositoryInterface;
use App\Repositories\Contracts\SettingRepositoryInterface;
use App\Repositories\Contracts\TagRepositoryInterface;
use App\Repositories\Contracts\TopicRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\CouponRepository;
use App\Repositories\DashboardWidgetRepository;
use App\Repositories\MenuItemRepository;
use App\Repositories\MenusRepository;
use App\Repositories\OrdersRepository;
use App\Repositories\PermissionRepository;
use App\Repositories\ProductRepository;
use App\Repositories\RoleRepository;
use App\Repositories\SettingRepository;
use App\Repositories\TagRepository;
use App\Repositories\TopicRepository;
use App\Repositories\UserRepository;
use App\Services\Users\OrderCancellationService;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Add repository with interface
        $this->app->singleton(UserRepositoryInterface::class, UserRepository::class);
        $this->app->singleton(RoleRepositoryInterface::class, RoleRepository::class);
        $this->app->singleton(PermissionRepositoryInterface::class, PermissionRepository::class);
        $this->app->singleton(CategoryRepositoryInterface::class, CategoryRepository::class);
        $this->app->singleton(ArticleRepositoryInterface::class, ArticleRepository::class);
        $this->app->singleton(TagRepositoryInterface::class, TagRepository::class);
        $this->app->singleton(SettingRepositoryInterface::class, SettingRepository::class);
        $this->app->singleton(DashboardWidgetRepositoryInterface::class, DashboardWidgetRepository::class);
        $this->app->singleton(MenusRepositoryInterface::class, MenusRepository::class);
        $this->app->singleton(MenuItemRepositoryInterface::class, MenuItemRepository::class);
        $this->app->singleton(TopicRepositoryInterface::class, TopicRepository::class);
        $this->app->singleton(BannersRepositoryInterface::class, BannersRepository::class);
        $this->app->singleton(ProductRepositoryInterface::class, ProductRepository::class);
        $this->app->singleton(ComboItemRepositoryInterface::class, ComboItemRepository::class);
        $this->app->singleton(OrdersRepositoryInterface::class, OrdersRepository::class);
        $this->app->singleton(AttributeRepositoryInterface::class, AttributeRepository::class);
        $this->app->singleton(CouponRepositoryInterface::class, CouponRepository::class);
        $this->app->bind(CancelsOrders::class, OrderCancellationService::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
