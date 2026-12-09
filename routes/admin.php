<?php

use App\Http\Controllers\Admin\ArticleController;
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
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TopicController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware('security-headers')->group(function (Router $router) {
    $router->get('/', function () {
        return redirect()->route('admin.login');
    });

    $router->middleware('guest:admin')->group(function (Router $router) {
        $router->get('/login', [LoginController::class, 'showLoginForm'])->name('login');
        $router->post('/login', [LoginController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
        // forgotPassword
        Route::resource('/password/forgot', PasswordResetController::class);
    });

    $router->middleware(['auth:admin', 'request-id', '2fa'])->group(function (Router $router) {
        // T13 / SEC-10: every back-office resource is gated by a Spatie permission
        // on the admin guard (`<resource>.view|create|update|delete`, see
        // docs/permissions.md). `super-admin` passes everything via Gate::before.
        $can = static fn (string $permission): string => "permission:{$permission},admin";
        $resource = static function (string $name, string $controller, string $permission) use ($can) {
            return Route::resource($name, $controller)
                ->middlewareFor(['index', 'show'], $can("{$permission}.view"))
                ->middlewareFor(['create', 'store'], $can("{$permission}.create"))
                ->middlewareFor(['edit', 'update'], $can("{$permission}.update"))
                ->middlewareFor('destroy', $can("{$permission}.delete"));
        };

        // Available to every back-office account.
        Route::resource('profile', ProfileController::class)->only(['index', 'update']);
        $router->get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        $router->get('/logout', [LoginController::class, 'logout'])->name('logout');
        $router->put('/profile/{uuid}/change-password', [ProfileController::class, 'changePassword'])->name('profile.change-password');

        $resource('user', UserController::class, 'user');
        $resource('role', RoleController::class, 'role');
        $resource('permission', PermissionController::class, 'permission');
        $resource('category', AdminCategoryController::class, 'category');
        $resource('article', ArticleController::class, 'article');
        $resource('dashboard-widgets', DashboardWidgetController::class, 'dashboard-widgets');
        $resource('menu-widget', MenuController::class, 'menu-widget');
        $resource('topic', TopicController::class, 'topic');
        $resource('banner', BannersController::class, 'banner');
        $resource('products', ProductController::class, 'products');
        $resource('orders', OrdersController::class, 'orders');
        $resource('attribute', AttributeController::class, 'attribute');
        $resource('coupon', CouponController::class, 'coupon');
        $resource('promotion', PromotionController::class, 'promotion');
        $resource('review', ReviewController::class, 'review')->only(['index', 'show', 'update', 'destroy']);

        Route::get('setting', [SettingController::class, 'index'])->middleware($can('setting.view'))->name('setting.index');
        Route::put('setting', [SettingController::class, 'update'])->middleware($can('setting.update'))->name('setting.update');

        // Notifications
        Route::prefix('notifications')->name('notifications.')->group(function () use ($can) {
            Route::get('/', [\App\Http\Controllers\Admin\NotificationController::class, 'index'])->middleware($can('notifications.view'))->name('index');
            Route::get('/unread', [\App\Http\Controllers\Admin\NotificationController::class, 'unread'])->middleware($can('notifications.view'))->name('unread');
            Route::post('/{id}/read', [\App\Http\Controllers\Admin\NotificationController::class, 'markRead'])->middleware($can('notifications.update'))->name('read');
            Route::post('/read-all', [\App\Http\Controllers\Admin\NotificationController::class, 'markAllRead'])->middleware($can('notifications.update'))->name('read-all');
            Route::delete('/{id}', [\App\Http\Controllers\Admin\NotificationController::class, 'destroy'])->middleware($can('notifications.delete'))->name('destroy');
        });

        // Product Specs
        Route::prefix('product/{uuid}/specs')->name('product.specs.')->middleware($can('products.update'))->group(function () {
            Route::post('/', [\App\Http\Controllers\Admin\ProductSpecController::class, 'store'])->name('store');
            Route::post('/crawl', [\App\Http\Controllers\Admin\ProductSpecController::class, 'crawl'])->name('crawl');
        });

        // Product Media (AJAX upload)
        Route::prefix('product/{uuid}/media')->name('product.media.')->middleware($can('products.update'))->group(function () {
            Route::post('/', [\App\Http\Controllers\Admin\ProductController::class, 'uploadMedia'])->name('store');
            Route::delete('/{mediaId}', [\App\Http\Controllers\Admin\ProductController::class, 'deleteMedia'])->name('destroy');
        });

        // Export
        Route::prefix('excel')->middleware($can('exports.view'))->group(function () {
            // order
            Route::get('orders', [ExportController::class, 'exportOrders'])->name('exports.orders');
        });

        include __DIR__.'/ajax.php';
    });

    include __DIR__.'/2fa.php';
});
