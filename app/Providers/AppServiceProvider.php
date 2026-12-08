<?php

namespace App\Providers;

use App\Enums\MenuLocation;
use App\Models\Article;
use App\Models\Product;
use App\Observers\ArticleObserver;
use App\Observers\ProductObserver;
use App\Services\Admin\DashboardService;
use App\Services\Invoices\InvoiceService;
use App\Services\Users\MenuService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(DashboardService::class);
        $this->app->bind(InvoiceService::class, function () {
            return new InvoiceService();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(MenuService $menuService): void
    {
        Schema::defaultStringLength(191);
        Paginator::useBootstrap();

        // Observer
        Article::observe(ArticleObserver::class);
        Product::observe(ProductObserver::class);

        // Lấy menu cho header
        View::composer('*', function ($view) use ($menuService) {
            $view->with('headerMenu', $menuService->getMenusByLocation(MenuLocation::HEADER->value));
            $view->with('footerMenu', $menuService->getMenusByLocation(MenuLocation::FOOTER->value));
            $view->with('sidebarMenu', $menuService->getMenusByLocation(MenuLocation::SIDEBAR->value));
        });
    }
}
