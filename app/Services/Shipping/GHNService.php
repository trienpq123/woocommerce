<?php

namespace App\Services\Shipping;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GHNService
{
    private string $token;
    private string $shopId;
    private string $baseUrl;

    public function __construct()
    {
        $this->token   = config('shipping.ghn.token', '');
        $this->shopId  = config('shipping.ghn.shop_id', '');
        $this->baseUrl = config('shipping.ghn.url', 'https://dev-online-gateway.ghn.vn/shiip/public-api');
    }

    /**
     * Calculate shipping fee
     */
    public function calculateFee(array $params): array
    {
        try {
            $response = Http::withHeaders([
                'Token'   => $this->token,
                'ShopId'  => $this->shopId,
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . '/v2/shipping-order/fee', [
                'service_type_id'  => $params['service_type_id'] ?? 2, // 2 = Express
                'from_district_id' => (int) ($params['from_district_id'] ?? config('shipping.ghn.from_district_id')),
                'to_district_id'   => (int) $params['to_district_id'],
                'to_ward_code'     => (string) $params['to_ward_code'],
                'weight'           => (int) ($params['weight'] ?? 500), // grams
                'length'           => (int) ($params['length'] ?? 20),
                'width'            => (int) ($params['width'] ?? 20),
                'height'           => (int) ($params['height'] ?? 10),
                'insurance_value'  => (int) ($params['insurance_value'] ?? 0),
                'coupon'           => $params['coupon'] ?? null,
            ]);

            if ($response->successful() && $response->json('code') === 200) {
                return [
                    'success' => true,
                    'fee'     => $response->json('data.total'),
                    'data'    => $response->json('data'),
                ];
            }

            return ['success' => false, 'fee' => 0, 'message' => $response->json('message', 'GHN error')];
        } catch (\Throwable $e) {
            Log::error('GHN calculateFee error: ' . $e->getMessage());
            return ['success' => false, 'fee' => 0, 'message' => $e->getMessage()];
        }
    }

    /**
     * Get available services between districts
     */
    public function getAvailableServices(int $fromDistrictId, int $toDistrictId): array
    {
        try {
            $response = Http::withHeaders([
                'Token'        => $this->token,
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . '/v2/shipping-order/available-services', [
                'shop_id'          => (int) $this->shopId,
                'from_district'    => $fromDistrictId,
                'to_district'      => $toDistrictId,
            ]);

            if ($response->successful() && $response->json('code') === 200) {
                return ['success' => true, 'services' => $response->json('data', [])];
            }

            return ['success' => false, 'services' => []];
        } catch (\Throwable $e) {
            Log::error('GHN getAvailableServices error: ' . $e->getMessage());
            return ['success' => false, 'services' => []];
        }
    }

    /**
     * Track order by GHN order code
     */
    public function trackOrder(string $orderCode): array
    {
        try {
            $response = Http::withHeaders([
                'Token'        => $this->token,
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . '/v2/shipping-order/detail', [
                'order_code' => $orderCode,
            ]);

            if ($response->successful() && $response->json('code') === 200) {
                return ['success' => true, 'data' => $response->json('data')];
            }

            return ['success' => false, 'data' => null, 'message' => $response->json('message', 'Not found')];
        } catch (\Throwable $e) {
            Log::error('GHN trackOrder error: ' . $e->getMessage());
            return ['success' => false, 'data' => null, 'message' => $e->getMessage()];
        }
    }
}
