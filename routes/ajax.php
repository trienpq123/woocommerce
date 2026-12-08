<?php

use App\Http\Controllers\Ajax\Admin\AttributeController;
use App\Http\Controllers\Ajax\Admin\AttributeValueController as AdminAttributeValueController;
use App\Http\Controllers\Ajax\Admin\ProductController;
use App\Http\Controllers\Ajax\CouponController;
use App\Http\Controllers\Ajax\IndexController;
use App\Http\Controllers\Ajax\MenuItemController;
use App\Http\Controllers\Ajax\ProvinceController;
use App\Http\Controllers\Ajax\ShippingController;
use App\Http\Controllers\RoleController;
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

    // Province API (public - no auth needed)
    Route::get('provinces', [ProvinceController::class, 'provinces'])->name('provinces');
    Route::get('districts/{provinceCode}', [ProvinceController::class, 'districts'])->name('districts');
    Route::get('wards/{districtCode}', [ProvinceController::class, 'wards'])->name('wards');

    // Coupon
    Route::post('coupon/apply', [CouponController::class, 'apply'])->name('coupon.apply');
    Route::delete('coupon/remove', [CouponController::class, 'remove'])->name('coupon.remove');

    // Shipping fee calculation
    Route::post('shipping/fee', [ShippingController::class, 'calculateFee'])->name('shipping.fee');
});
