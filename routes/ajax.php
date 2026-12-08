<?php

use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Ajax\Admin\AttributeController;
use App\Http\Controllers\Ajax\Admin\AttributeValueController as AdminAttributeValueController;
use App\Http\Controllers\Ajax\Admin\ProductController;
use App\Http\Controllers\Ajax\IndexController;
use App\Http\Controllers\Ajax\MenuItemController;
use App\Http\Controllers\Ajax\ShippingController;
use Illuminate\Support\Facades\Route;

Route::prefix('ajax')->name('ajax.')->group(function () {
    Route::get('role/permisions', [RoleController::class, 'getPermissionByRole'])->name('role_permissions');

    // Menu Item
    Route::resource('menu-item', MenuItemController::class);

    // process type page, category,...
    Route::get('get-references/{type}', [IndexController::class, 'getAll'])->name('getReferences');
    Route::get('products', [ProductController::class, 'getAll'])->name('products');

    Route::resource('attribute-value', AdminAttributeValueController::class);
    Route::resource('attribute', AttributeController::class);

    // Province and coupon endpoints are public storefront routes (routes/user.php, name ajax.*).

    // Shipping fee calculation
    Route::post('shipping/fee', [ShippingController::class, 'calculateFee'])->name('shipping.fee');
});
