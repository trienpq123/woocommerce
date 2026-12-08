<?php

namespace App\Http\Controllers\Ajax;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;

class ProvinceController extends Controller
{
    private const BASE_URL = 'https://provinces.open-api.vn/api';

    public function provinces(): JsonResponse
    {
        $response = Http::timeout(5)->get(self::BASE_URL . '/p/');

        if ($response->failed()) {
            return response()->json(['error' => 'Không thể tải danh sách tỉnh thành'], 500);
        }

        return response()->json($response->json());
    }

    public function districts(int $provinceCode): JsonResponse
    {
        $response = Http::timeout(5)->get(self::BASE_URL . "/p/{$provinceCode}?depth=2");

        if ($response->failed()) {
            return response()->json(['error' => 'Không thể tải danh sách quận huyện'], 500);
        }

        $data = $response->json();
        return response()->json($data['districts'] ?? []);
    }

    public function wards(int $districtCode): JsonResponse
    {
        $response = Http::timeout(5)->get(self::BASE_URL . "/d/{$districtCode}?depth=2");

        if ($response->failed()) {
            return response()->json(['error' => 'Không thể tải danh sách phường xã'], 500);
        }

        $data = $response->json();
        return response()->json($data['wards'] ?? []);
    }
}
