<?php

use App\Http\Controllers\Ajax\CouponController;
use App\Http\Controllers\Ajax\ProvinceController;
use App\Http\Controllers\Users\AboutController;
use App\Http\Controllers\Users\AddressController;
use App\Http\Controllers\Users\Auth\AuthController;
use App\Http\Controllers\Users\BlogController;
use App\Http\Controllers\Users\CartController;
use App\Http\Controllers\Users\CategoryController;
use App\Http\Controllers\Users\ChatController;
use App\Http\Controllers\Users\CheckoutController;
use App\Http\Controllers\Users\ContactController;
use App\Http\Controllers\Users\IndexController;
use App\Http\Controllers\Users\InvoiceController;
use App\Http\Controllers\Users\OrderController;
use App\Http\Controllers\Users\PaymentController;
use App\Http\Controllers\Users\PolicyController;
use App\Http\Controllers\Users\ProductDetailController;
use App\Http\Controllers\Users\ProductQuestionController;
use App\Http\Controllers\Users\ProfileController;
use App\Http\Controllers\Users\ReviewController;
use App\Http\Controllers\Users\SearchController;
use App\Http\Controllers\Users\SitemapController;
use App\Http\Controllers\Users\SocialAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', [IndexController::class, 'index'])->name('index');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
// group product
Route::prefix('product')->group(function () {
    Route::get('/{slug}', [ProductDetailController::class, 'index'])->name('product.detail');
    Route::post('/{slug}/ask', [ProductQuestionController::class, 'ask'])->middleware('throttle:30,1')->name('ai.product.ask');
});
Route::get('/category/{slug}', [CategoryController::class, 'index'])->name('category');
Route::get('/new-category/{slug}', [CategoryController::class, 'index'])->name('new.category');
Route::get('/blog', [BlogController::class, 'index'])->name('blog');
Route::get('/blog/{topic}/{slug}', [BlogController::class, 'detail'])->name('blog.detail');
Route::get('/blog/{topic}', [BlogController::class, 'topic'])->name('blog.topic');
Route::get('/contact', [ContactController::class, 'index'])->name('contact');
Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::post('/cart/add', [CartController::class, 'addCart'])->name('cart.add');
Route::post('/cart/update', [CartController::class, 'updateCart'])->name('cart.update');
Route::post('/cart/delete', [CartController::class, 'delete'])->name('cart.delete');
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/about', [AboutController::class, 'index'])->name('about');
Route::get('/policy', [PolicyController::class, 'index'])->name('policy');
Route::get('/order', [OrderController::class, 'index'])->name('order');
Route::get('/order/success/{id}', [OrderController::class, 'success'])->name('order.success');
Route::get('/order/{id}', [OrderController::class, 'show'])->name('order.show');

// Payment page (auth required)
Route::middleware('auth')->group(function () {
    Route::get('/payment/{id}', [PaymentController::class, 'index'])->whereNumber('id')->name('payment.index');
    Route::post('/payment/{id}', [PaymentController::class, 'submit'])->whereNumber('id')->name('payment.submit');
    Route::get('/payment/{id}/bank-transfer', [PaymentController::class, 'bankTransfer'])->whereNumber('id')->name('payment.bank.info');

    Route::prefix('mypage')->group(function () {
        Route::prefix('invoice')->group(function () {
            Route::get('/{id}/preview', [InvoiceController::class, 'preview'])->name('mypage.invoice.preview');
            Route::get('/{id}/download', [InvoiceController::class, 'download'])->name('mypage.invoice.download');
        });
    });

    // Customer abandons the payment: cancels only the own, still unpaid order.
    Route::post('/payment/fail/{id}', [PaymentController::class, 'fail'])->whereNumber('id')->name('payment.fail');

    // MoMo status polling: owner only, throttled.
    Route::get('/payment/momo/status/{orderNumber}', [PaymentController::class, 'momoStatus'])
        ->middleware('throttle:30,1')
        ->name('payment.momo.status');
});

// Gateway return URLs: no auth (the session may expire at the gateway). They verify the
// signature and order owner and only display the result; the IPN confirms the payment.
Route::get('/payment/success/{id}', [PaymentController::class, 'success'])->whereNumber('id')->name('payment.success');
Route::get('/payment/momo/return', [PaymentController::class, 'momoReturn'])->name('payment.momo.return');

// Server to server IPN (CSRF excluded in bootstrap/app.php)
Route::post('/payment/momo/ipn', [PaymentController::class, 'momoIpn'])->name('payment.momo.ipn');
Route::match(['get', 'post'], '/payment/vnpay/ipn', [PaymentController::class, 'vnpayIpn'])->name('payment.vnpay.ipn');

Route::get('/search', [SearchController::class, 'index'])->name('search');
Route::post('/ai/chat', [ChatController::class, 'ask'])->middleware('throttle:30,1')->name('ai.chat'); // lớp ngoài rẻ; hạn mức theo người nằm ở AskLimiter

Route::get('/auth/{provider}/redirect', [SocialAuthController::class, 'redirect'])
    ->name('social.redirect');
Route::get('/auth/{provider}/callback', [SocialAuthController::class, 'callback'])
    ->name('social.callback');

// Public AJAX routes (no auth required)
Route::prefix('ajax')->name('ajax.')->group(function () {
    Route::get('provinces', [ProvinceController::class, 'provinces'])->name('provinces');
    Route::get('districts/{provinceCode}', [ProvinceController::class, 'districts'])->name('districts');
    Route::get('wards/{districtCode}', [ProvinceController::class, 'wards'])->name('wards');
    Route::post('coupon/apply', [CouponController::class, 'apply'])->name('coupon.apply');
    Route::delete('coupon/remove', [CouponController::class, 'remove'])->name('coupon.remove');
});

// Profile (auth required)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile');
    Route::post('/profile/update', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

// Address management (auth required)
Route::middleware('auth')->group(function () {
    Route::get('/addresses', [AddressController::class, 'index'])->name('address.index');
    Route::post('/addresses', [AddressController::class, 'store'])->name('address.store');
    Route::put('/addresses/{id}', [AddressController::class, 'update'])->name('address.update');
    Route::delete('/addresses/{id}', [AddressController::class, 'destroy'])->name('address.destroy');
    Route::patch('/addresses/{id}/default', [AddressController::class, 'setDefault'])->name('address.default');
});

// Reviews
Route::middleware('auth')->post('/product/{productId}/review', [ReviewController::class, 'store'])->name('review.store');

// auth
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/login', [AuthController::class, 'postLogin'])->name('loginPost');
    Route::post('/register', [AuthController::class, 'postRegister'])->name('register');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/order-history', [OrderController::class, 'index'])->name('order.history');
});
