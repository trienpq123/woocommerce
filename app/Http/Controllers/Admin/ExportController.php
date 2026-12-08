<?php

namespace App\Http\Controllers\Admin;

use App\Exports\Admin\OrdersExport;
use App\Http\Controllers\Controller;
use Maatwebsite\Excel\Facades\Excel;

class ExportController extends Controller
{
    public function exportOrders()
    {
        // TODO: Implement export logic
        $filename = 'orders_'.now()->format('Y-m-d_H-i-s').'.xlsx';
        $filters = request()->all();

        // Return a response or redirect to the download
        return Excel::download(
            new OrdersExport($filters),
            $filename
        );
    }
}
