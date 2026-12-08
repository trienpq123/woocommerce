<?php

namespace App\Exports\Admin;

use App\Models\Orders;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class OrdersExport implements FromQuery, WithHeadings, WithMapping
{
    /** Filters accepted by the export; anything else is dropped. */
    public const ALLOWED_FILTERS = ['status', 'date_from', 'date_to'];

    protected array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = array_intersect_key($filters, array_flip(self::ALLOWED_FILTERS));
    }

    public function filters(): array
    {
        return $this->filters;
    }

    public function query()
    {
        $query = Orders::query();

        if (isset($this->filters['status']) && $this->filters['status'] !== '') {
            $query->where('status', (int) $this->filters['status']);
        }

        if (! empty($this->filters['date_from'])) {
            $query->whereDate('created_at', '>=', $this->filters['date_from']);
        }

        if (! empty($this->filters['date_to'])) {
            $query->whereDate('created_at', '<=', $this->filters['date_to']);
        }

        return $query->orderBy('created_at', 'desc');
    }

    public function headings(): array
    {
        return [
            'ID',
            'Order Number',
            'Customer Name',
            'Customer Email',
            'Total',
            'Status',
            'Payment Method',
            'Date',
        ];
    }

    public function map($order): array
    {
        return [
            $order->id,
            $order->order_number,
            $order->customer_name,
            $order->customer_email,
            $order->total,
            $order?->status?->label() ?? '',
            $order?->payment_method?->value ?? '',
            $order->created_at->format('Y-m-d H:i:s'),
        ];
    }
}
