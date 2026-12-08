<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderRequest;
use App\Http\Requests\OrderRequest;
use App\Services\Admin\OrdersService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OrdersController extends Controller
{
    public function __construct(private OrdersService $orderSerivce)
    {
        breadcrumb_clear();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        breadcrumb_add(__('admin.order.index'));

        $orders = $this->orderSerivce->getAll($request->all(), 10);

        $orders->each(function ($order) {
            $order->edit_url = route('admin.orders.edit', $order->id);
            $order->delete_url = route('admin.orders.destroy', $order->id);
            $order->order_status = "<span class='badge badge-pill badge-{$order->status->color()}'>{$order->status->label()}</span>";
            $order->p_status = "<span class='badge badge-pill badge-{$order?->payment_status?->color()}'>{$order?->payment_status?->label()}</span>";
            $order->p_method = "<span class='badge badge-pill badge-{$order?->payment_method?->color()}'>{$order?->payment_method?->label()}</span>";
        });

        $columns = $this->orderSerivce->getColumns();

        return view('admin.pages.orders.index', compact('orders', 'columns'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        breadcrumb_add(__('admin.order.create'));

        $payment_method = $this->orderSerivce->getPaymentMethod();
        $payment_status = $this->orderSerivce->getPaymentStatus();

        return view('admin.pages.orders.create', compact('payment_method', 'payment_status'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(OrderRequest $request)
    {
        $data = $request->validated();
        $data['status'] = OrderStatus::PROCESS;

        try {
            $this->orderSerivce->create($data);
            toastr()->success(__('admin.order.created_successfully'));

            return redirect()->route('admin.orders.index');
        } catch (Exception $e) {
            toastr()->error($e->getMessage());

            return redirect()->back();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(int $id)
    {
        $order = $this->orderSerivce->getById($id);

        return view('admin.pages.orders.show', compact('order'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(int $id)
    {
        breadcrumb_add(__('admin.order.edit'));

        $order = $this->orderSerivce->getById($id);
        $payment_method = $this->orderSerivce->getPaymentMethod();
        $payment_status = $this->orderSerivce->getPaymentStatus();

        return view('admin.pages.orders.edit', compact('order', 'payment_method', 'payment_status'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateOrderRequest $request, int $id)
    {
        $data = $request->validated();
        try {
            $this->orderSerivce->update($id, $data, $request->user('admin'));
            toastr()->success(__('admin.order.updated_successfully'));

            return redirect()->route('admin.orders.index');
        } catch (ValidationException|ModelNotFoundException $e) {
            throw $e;
        } catch (Exception $e) {
            report($e);
            toastr()->error($e->getMessage());

            return redirect()->back();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $id)
    {
        try {
            $this->orderSerivce->delete($id);
            toastr()->success(__('admin.order.deleted_successfully'));

            return redirect()->route('admin.orders.index');
        } catch (ModelNotFoundException $e) {
            throw $e;
        } catch (Exception $e) {
            toastr()->error($e->getMessage());

            return redirect()->back();
        }
    }
}
