<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\CheckoutRequest;
use App\Services\Users\CartService;
use App\Services\Users\CheckoutService;
use Illuminate\Support\Facades\Log;

class CheckoutController extends Controller
{
    public function __construct(protected CartService $cartService, protected CheckoutService $checkoutService) {}

    public function index()
    {
        if (! auth()->check()) {
            return redirect()->route('login')->with('redirect_after_login', route('checkout'));
        }

        $carts = $this->cartService->getCart();
        if (empty($carts)) {
            return redirect()->route('cart');
        }
        $totalAmount = $this->cartService->getTotalAmount();

        return view('users.pages.checkout', compact('carts', 'totalAmount'));
    }

    public function store(CheckoutRequest $request)
    {
        if (! auth()->check()) {
            return redirect()->route('login');
        }

        try {
            $data = $request->validated();
            $data['carts'] = $this->cartService->getCart();
            $data['user_id'] = auth()->id();

            // Totals are computed by CheckoutService from the DB; nothing price-related is passed in.
            $order = $this->checkoutService->createOrder($data, session('applied_coupon'));

            session()->forget('applied_coupon');
            $this->cartService->clearCart();

            return redirect()->route('payment.index', $order->id);
        } catch (\Throwable $th) {
            $couponInvalid = $th->getCode() === CheckoutService::ERR_COUPON_INVALID;
            if ($couponInvalid) {
                session()->forget('applied_coupon');
            }

            Log::error($th->getMessage());
            Log::error($th->getTraceAsString());

            // Only business-rule messages are shown to the customer; never leak DB/internal errors.
            $message = ($couponInvalid || $th instanceof \InvalidArgumentException)
                ? $th->getMessage()
                : 'Đặt hàng không thành công, vui lòng thử lại.';

            return back()->with('error', $message);
        }
    }
}
