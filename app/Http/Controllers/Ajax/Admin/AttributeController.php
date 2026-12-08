<?php

namespace App\Http\Controllers\Ajax\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AttributeRequest;
use App\Models\Attribute;
use Illuminate\Support\Facades\Log;

class AttributeController extends Controller
{
    public function index()
    {
        try {
            $attributes = Attribute::with('attributeValues')->get();

            return response()->json([
                'status' => 200,
                'data' => $attributes,
            ]);
        } catch (\Throwable $th) {
            Log::error($th->getMessage());

            return response()->json([
                'status' => 500,
                'message' => __('admin.attribute.error'),
            ]);
        }
    }

    public function show(Attribute $attribute)
    {
        try {
            $attribute = $attribute->load('attributeValues');

            return response()->json([
                'status' => 200,
                'data' => $attribute,
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => 500,
                'message' => __('admin.attribute.error'),
            ]);
        }
    }

    public function update(AttributeRequest $request, Attribute $attribute)
    {
        $data = $request->validated();

        try {
            $attribute->update($data);

            return response()->json([
                'status' => 200,
                'message' => __('admin.attribute.update_success'),
                'data' => $attribute,
            ]);
        } catch (\Throwable $th) {
            Log::error($th->getMessage());

            return response()->json([
                'status' => 500,
                'message' => __('admin.attribute.error'),
            ]);
        }
    }

    public function destroy(Attribute $attribute)
    {
        try {
            $attribute->delete();

            return response()->json([
                'status' => 200,
                'message' => __('admin.attribute.delete_success'),
            ]);
        } catch (\Throwable $th) {
            Log::error($th->getMessage());

            return response()->json([
                'status' => 500,
                'message' => __('admin.attribute.error'),
            ]);
        }
    }
}
