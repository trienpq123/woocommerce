<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $reviews = Review::with(['product', 'user'])
            ->when($request->status === 'pending', fn ($q) => $q->where('is_approved', false))
            ->when($request->status === 'approved', fn ($q) => $q->where('is_approved', true))
            ->latest()
            ->paginate(20);

        return view('admin.pages.review.index', compact('reviews'));
    }

    public function show(int $id)
    {
        $review = Review::with(['product', 'user', 'order'])->findOrFail($id);

        return view('admin.pages.review.show', compact('review'));
    }

    public function update(Request $request, int $id)
    {
        $review = Review::findOrFail($id);
        $review->update(['is_approved' => $request->boolean('is_approved')]);

        return back()->with('success', $review->is_approved ? 'Đã duyệt đánh giá.' : 'Đã ẩn đánh giá.');
    }

    public function destroy(int $id)
    {
        Review::findOrFail($id)->delete();

        return back()->with('success', 'Đã xóa đánh giá.');
    }
}
