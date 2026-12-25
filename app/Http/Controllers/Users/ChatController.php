<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\ChatRequest;
use App\Services\Ai\Chat\ProductChatService;
use App\Services\Ai\Exceptions\AiException;
use App\Services\Ai\Exceptions\AiRateLimitedException;
use App\Services\Ai\Guard\AiActor;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class ChatController extends Controller
{
    public function __construct(private ProductChatService $chat) {}

    public function ask(ChatRequest $request): JsonResponse
    {
        abort_unless(config('ai.enabled') && config('ai.chat.enabled'), 404); // tắt thì như thể không tồn tại

        try {
            $reply = $this->chat->ask($request->validated('message'), AiActor::fromRequest($request));
        } catch (AiRateLimitedException $e) {
            return response()->json(['message' => $e->getMessage()], 429)->header('Retry-After', (string) $e->retryAfter);
        } catch (AiException $e) { // hết ngân sách ngày, nhà cung cấp lỗi...: nói gọn, không lộ chi tiết nội bộ
            Log::warning('AI chat unavailable.', ['error' => class_basename($e)]);

            return response()->json(['message' => 'Trợ lý đang bận, bạn vui lòng thử lại sau hoặc dùng ô tìm kiếm nhé.'], 503);
        }

        return response()->json($reply);
    }
}
