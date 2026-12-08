<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Exports\Admin\OrdersExport;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class ExportController extends Controller
{
    public function exportOrders(Request $request)
    {
        // Only whitelisted, validated filters reach the export query.
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);

        $filename = 'orders_'.now()->format('Y-m-d_H-i-s').'.xlsx';

        return Excel::download(new OrdersExport($filters), $filename);
    }
}
