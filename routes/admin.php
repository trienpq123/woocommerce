<?php

use App\Http\Controllers\Admin\AttributeController;
use App\Http\Controllers\Admin\BannersController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DashboardWidgetController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\OrdersController;
use App\Http\Controllers\Admin\PasswordResetController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TopicController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\RoleController;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function (Router $router) {
    // Redirect routes without locale to default locale
    $router->get('/', function () {
        return redirect()->route('admin.login', ['locale' => config('app.locale')]);
    });

    // Redirect /admin/login to /admin/{locale}/login
    $router->get('/login', function () {
        return redirect()->route('admin.login', ['locale' => config('app.locale')]);
    });

    $router->middleware('guest:admin')->group(function (Router $router) {
        $router->get('/login', [LoginController::class, 'showLoginForm'])->name('login');
        $router->post('/login', [LoginController::class, 'login'])->middleware('throttle:5,1')->name('login');
        // forgotPassword
        Route::resource('/password/forgot', PasswordResetController::class);
    });

    $router->middleware(['auth:admin', 'request-id', '2fa'])->group(function (Router $router) {
        Route::resource('profile', ProfileController::class);
        Route::resource('user', UserController::class);
        Route::resource('role', RoleController::class);
        Route::resource('permission', PermissionController::class);
        Route::resource('category', AdminCategoryController::class);
        Route::resource('article', ArticleController::class);
        Route::resource('dashboard-widgets', DashboardWidgetController::class);
        Route::resource('menu-widget', MenuController::class);
        Route::resource('topic', TopicController::class);
        Route::resource('banner', BannersController::class);
        Route::resource('products', ProductController::class);
        Route::resource('orders', OrdersController::class);
        Route::resource('attribute', AttributeController::class);
        Route::resource('coupon', CouponController::class);
        Route::resource('promotion', PromotionController::class);
        Route::resource('review', ReviewController::class)->only(['index', 'show', 'update', 'destroy']);

        Route::get('setting', [SettingController::class, 'index'])->name('setting.index');
        Route::put('setting', [SettingController::class, 'update'])->name('setting.update');
        $router->get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        $router->get('/logout', [LoginController::class, 'logout'])->name('logout');
        $router->put('/profile/{uuid}/change-password', [ProfileController::class, 'changePassword'])->name('profile.change-password');

        Route::resource('setting', SettingController::class)->except(['show', 'destroy', 'create', 'edit']);

        // Notifications
        Route::prefix('notifications')->name('notifications.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\NotificationController::class, 'index'])->name('index');
            Route::get('/unread', [\App\Http\Controllers\Admin\NotificationController::class, 'unread'])->name('unread');
            Route::post('/{id}/read', [\App\Http\Controllers\Admin\NotificationController::class, 'markRead'])->name('read');
            Route::post('/read-all', [\App\Http\Controllers\Admin\NotificationController::class, 'markAllRead'])->name('read-all');
            Route::delete('/{id}', [\App\Http\Controllers\Admin\NotificationController::class, 'destroy'])->name('destroy');
        });

        // Product Specs
        Route::prefix('product/{uuid}/specs')->name('product.specs.')->group(function () {
            Route::post('/', [\App\Http\Controllers\Admin\ProductSpecController::class, 'store'])->name('store');
            Route::post('/crawl', [\App\Http\Controllers\Admin\ProductSpecController::class, 'crawl'])->name('crawl');
        });

        // Product Media (AJAX upload)
        Route::prefix('product/{uuid}/media')->name('product.media.')->group(function () {
            Route::post('/', [\App\Http\Controllers\Admin\ProductController::class, 'uploadMedia'])->name('store');
            Route::delete('/{mediaId}', [\App\Http\Controllers\Admin\ProductController::class, 'deleteMedia'])->name('destroy');
        });

        // Export
        Route::prefix('excel')->group(function () {
            // order
            Route::get('orders', [ExportController::class, 'exportOrders'])->name('exports.orders');
        });

        include __DIR__.'/ajax.php';
    });

    include __DIR__.'/2fa.php';
})->middleware('security-headers');
