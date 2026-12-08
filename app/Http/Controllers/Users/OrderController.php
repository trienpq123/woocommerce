<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Services\Users\OrderService;

class OrderController extends Controller
{
    public function __construct(
        protected OrderService $orderService,
    ) {
        $this->middleware('auth')->only(['index', 'show', 'success']);
    }

    public function index()
    {
        $orders = $this->orderService->getOrderHistoryForUser(auth()->id(), 10);

        return view('users.pages.order-history', compact('orders'));
    }

    public function success(int $id)
    {
        $order = $this->orderService->getOrderForUserOrFail($id, auth()->id());

        return view('users.pages.order', compact('order'));
    }

    public function show(int $id)
    {
        $order = $this->orderService->getOrderForUserOrFail($id);
        $this->authorize('view', $order);

        return view('users.pages.order-detail', compact('order'));
    }
}
