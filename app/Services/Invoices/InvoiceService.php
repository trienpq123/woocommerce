<?php

namespace App\Services\Invoices;

use App\Models\Orders;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class InvoiceService
{
    const PATH = 'invoices/';

    public function generate(Orders $order)
    {
        // TODO: Generate invoice
        return Pdf::loadView('pdf.invoice', [
            'order' => $order,
        ])->setPaper('a4', 'portrait');
    }

    public function download(Orders $order)
    {
        $path = $this->getPath($order);

        return $this->generate($order)->download($path);
    }

    public function handle(Orders $order): string
    {
        if (Storage::exists($this->getPath($order))) {
            return $this->getPath($order);
        }

        $pdf = $this->generate($order);
        $path = $this->getPath($order);
        $content = $pdf->output();

        Storage::put($path, $content);

        return $path;
    }

    public function getPath(Orders $order): string
    {
        return self::PATH."invoice_{$order->id}.pdf";
    }
}
