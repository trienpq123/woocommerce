<?php

namespace App\Http\Controllers\Ajax\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AttributeValueRequest;
use App\Models\Attribute;
use App\Models\AttributeValue;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\JsonResponse;

class AttributeValueController extends Controller
{
    public function getByAttributeId(Request $request): JsonResponse
    {
        $attributeValue = AttributeValue::where('attribute_id', $request->attribute_id)->get();

        return response()->json([
            'status' => 200,
            'data' => $attributeValue,
        ]);
    }

    public function store(AttributeValueRequest $request)
    {
        $data = $request->validated();

        $attributeValue = Attribute::find($data['attribute_id'])?->attributeValues()->create($data);

        return response()->json([
            'status' => 200,
            'message' => __('admin.attribute.update_success'),
            'data' => $attributeValue,
        ]);
    }

    public function update(AttributeValueRequest $request, AttributeValue $attributeValue)
    {
        $data = $request->validated();

        try {
            $attributeValue->update($data);

            return response()->json([
                'status' => 200,
                'message' => __('admin.attribute.update_success'),
                'data' => $attributeValue,
            ]);
        } catch (\Throwable $th) {
            \Log::error($th->getMessage());

            return response()->json([
                'status' => 500,
                'message' => __('admin.attribute.error'),
            ]);
        }
    }

    public function destroy(Request $request, AttributeValue $attributeValue)
    {
        try {
            $attributeValue->delete();

            return response()->json([
                'status' => 200,
                'message' => __('admin.attribute.delete_success'),
            ]);
        } catch (\Throwable $th) {
            \Log::error($th->getMessage());

            return response()->json([
                'status' => 500,
                'message' => __('admin.attribute.error'),
            ]);
        }
    }
}
