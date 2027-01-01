<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use App\Models\Orders;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReviewController extends Controller
{
    public function store(Request $request, int $productId)
    {
        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'title' => 'nullable|string|max:150',
            'body' => 'required|string|min:10',
            'images' => ['nullable', 'array', 'max:5'],
            // Raster only: `image` alone would accept SVG (stored XSS).
            'images.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048'],
            // Only the user's own orders may be referenced.
            'order_id' => [
                'nullable',
                'integer',
                Rule::exists('orders', 'id')->where('user_id', auth()->id()),
            ],
        ]);

        // Check if user already reviewed this product
        $existing = Review::where('product_id', $productId)
            ->where('user_id', auth()->id())
            ->first();

        if ($existing) {
            return back()->with('error', 'Bạn đã đánh giá sản phẩm này rồi.');
        }

        // Check verified purchase
        $isVerified = false;
        if (! empty($data['order_id'])) {
            $isVerified = Orders::where('id', $data['order_id'])
                ->where('user_id', auth()->id())
                ->whereHas('orderDetails', fn ($q) => $q->where('product_id', $productId))
                ->exists();
        }

        // Handle image uploads
        $images = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = $image->store('reviews', 'public');
                $images[] = $path;
            }
        }

        $review = Review::create([
            'product_id' => $productId,
            'user_id' => auth()->id(),
            'order_id' => $data['order_id'] ?? null,
            'rating' => $data['rating'],
            'title' => $data['title'] ?? null,
            'body' => $data['body'],
            'images' => $images,
            'is_verified_purchase' => $isVerified,
            'is_approved' => false,
        ]);

        // Admin notification
        try {
            $product = Product::find($productId);
            AdminNotification::notifyNewReview($review->id, $product?->title ?? "#{$productId}");
        } catch (\Throwable) {
        }

        return back()->with('success', 'Cảm ơn bạn đã đánh giá sản phẩm!');
    }
}
