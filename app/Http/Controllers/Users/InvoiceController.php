<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Services\Users\OrderService;
use Barryvdh\DomPDF\Facade\Pdf;

class InvoiceController extends Controller
{
    public function __construct(
        protected OrderService $orderService,
    ) {}

    public function preview(int $id)
    {
        try {
            $order = $this->orderService->getOrderForUserOrFail($id, auth()->id());

            $pdf = Pdf::loadView('pdf.invoice', [
                'order' => $order,
            ])->setPaper('a4', 'portrait');

            return $pdf->stream("invoice_{$order->id}.pdf");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function download(int $id)
    {
        try {
            $order = $this->orderService->getOrderForUserOrFail($id, auth()->id());

            $pdf = Pdf::loadView('pdf.invoice', [
                'order' => $order,
            ])->setPaper('a4', 'portrait');

            return $pdf->download("invoice_{$order->id}.pdf");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
