<?php

namespace App\Http\Controllers\Users;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Users\ProductQuestionRequest;
use App\Models\Product;
use App\Services\Ai\Chat\ProductQuestionService;
use App\Services\Ai\Exceptions\AiException;
use App\Services\Ai\Exceptions\AiRateLimitedException;
use App\Services\Ai\Guard\AiActor;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class ProductQuestionController extends Controller
{
    public function __construct(private ProductQuestionService $qa) {}

    public function ask(ProductQuestionRequest $request, string $slug): JsonResponse
    {
        // Chỉ sản phẩm đang bán; nháp/ẩn coi như không tồn tại để không lộ dữ liệu chưa công khai.
        $product = Product::query()->where('slug', $slug)->where('status', ProductStatus::PUBLISHED)->firstOrFail();

        try {
            $reply = $this->qa->ask($product, $request->validated('message'), AiActor::fromRequest($request));
        } catch (AiRateLimitedException $e) {
            return response()->json(['message' => $e->getMessage()], 429)->header('Retry-After', (string) $e->retryAfter);
        } catch (AiException $e) {
            Log::warning('AI product QA unavailable.', ['error' => class_basename($e)]);

            return response()->json(['message' => 'Trợ lý đang bận, bạn vui lòng thử lại sau nhé.'], 503);
        }

        return response()->json($reply);
    }
}
