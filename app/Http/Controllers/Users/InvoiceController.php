<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Models\Orders;
use App\Services\Users\OrderService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;

class InvoiceController extends Controller
{
    public function __construct(
        protected OrderService $orderService,
    ) {}

    public function preview(int $id)
    {
        $order = $this->resolveOwnedOrder($id);
        if (! $order) {
            return redirect()->route('login');
        }

        try {
            return $this->buildPdf($order)->stream("invoice_{$order->id}.pdf");
        } catch (\Exception $e) {
            Log::error('Invoice preview failed: '.$e->getMessage());

            return redirect()->back()->with('error', 'Không thể tạo hóa đơn, vui lòng thử lại.');
        }
    }

    public function download(int $id)
    {
        $order = $this->resolveOwnedOrder($id);
        if (! $order) {
            return redirect()->route('login');
        }

        try {
            return $this->buildPdf($order)->download("invoice_{$order->id}.pdf");
        } catch (\Exception $e) {
            Log::error('Invoice download failed: '.$e->getMessage());

            return redirect()->back()->with('error', 'Không thể tạo hóa đơn, vui lòng thử lại.');
        }
    }

    /**
     * Null for guests; 404 (ModelNotFoundException) when the order belongs to someone else.
     */
    private function resolveOwnedOrder(int $id): ?Orders
    {
        if (! auth()->check()) {
            return null;
        }

        $order = $this->orderService->getOrderForUserOrFail($id, auth()->id());
        $this->authorize('view', $order);

        return $order;
    }

    private function buildPdf(Orders $order)
    {
        return Pdf::loadView('pdf.invoice', [
            'order' => $order,
        ])->setPaper('a4', 'portrait');
    }
}
