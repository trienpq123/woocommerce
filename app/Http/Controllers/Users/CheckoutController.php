<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\CheckoutRequest;
use App\Services\Users\CartService;
use App\Services\Users\CheckoutService;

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

            $carts = $this->cartService->getCart();
            $data['carts'] = $carts;
            $totalAmount = $this->cartService->getTotalAmount();
            $data['total_amount'] = $totalAmount;

            $order = $this->checkoutService->createOrder($data);
            if ($order) {
                $this->cartService->clearCart();

                return redirect()->route('payment.index', $order->id);
            }
        } catch (\Throwable $th) {
            \Illuminate\Support\Facades\Log::error($th->getMessage());
            \Illuminate\Support\Facades\Log::error($th->getTraceAsString());

            return back()->with('error', $th->getMessage());
        }
    }
}
