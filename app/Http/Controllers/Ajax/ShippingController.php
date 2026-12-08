<?php

namespace App\Http\Controllers\Ajax;

use App\Http\Controllers\Controller;
use App\Services\Shipping\GHNService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShippingController extends Controller
{
    public function __construct(protected GHNService $ghnService) {}

    /**
     * Calculate shipping fee via GHN
     */
    public function calculateFee(Request $request): JsonResponse
    {
        $request->validate([
            'to_district_id' => 'required|integer',
            'to_ward_code'   => 'required|string',
            'weight'         => 'nullable|integer|min:1',
        ]);

        $result = $this->ghnService->calculateFee([
            'to_district_id' => $request->to_district_id,
            'to_ward_code'   => $request->to_ward_code,
            'weight'         => $request->weight ?? 500,
        ]);

        if ($result['success']) {
            return response()->json([
                'success' => true,
                'fee'     => $result['fee'],
                'fee_formatted' => number_format($result['fee'], 0, '.', ',') . '₫',
            ]);
        }

        // Fallback fee if GHN not configured
        return response()->json([
            'success'       => true,
            'fee'           => 30000,
            'fee_formatted' => '30,000₫',
            'fallback'      => true,
        ]);
    }
}
