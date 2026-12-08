<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Admin\PromotionService;
use Illuminate\Http\Request;

class PromotionController extends Controller
{
    public function __construct(protected PromotionService $promotionService) {}

    public function index()
    {
        $promotions = $this->promotionService->getAll();
        return view('admin.pages.promotion.index', compact('promotions'));
    }

    public function create()
    {
        $products = Product::where('status', 1)->orderBy('title')->get();
        return view('admin.pages.promotion.create', compact('products'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'           => 'required|string|max:150',
            'type'           => 'required|in:flash_sale,percent,fixed',
            'discount_value' => 'required|numeric|min:0',
            'starts_at'      => 'required|date',
            'ends_at'        => 'required|date|after:starts_at',
            'is_active'      => 'boolean',
            'description'    => 'nullable|string',
            'product_ids'    => 'nullable|array',
            'product_ids.*'  => 'exists:products,id',
        ]);

        $this->promotionService->create($data);

        return redirect()->route('admin.promotion.index')->with('success', 'Tạo chương trình khuyến mãi thành công.');
    }

    public function edit(int $id)
    {
        $promotion = $this->promotionService->findById($id);
        $products = Product::where('status', 1)->orderBy('title')->get();
        $selectedProductIds = $promotion->products->pluck('id')->toArray();
        return view('admin.pages.promotion.edit', compact('promotion', 'products', 'selectedProductIds'));
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'name'           => 'required|string|max:150',
            'type'           => 'required|in:flash_sale,percent,fixed',
            'discount_value' => 'required|numeric|min:0',
            'starts_at'      => 'required|date',
            'ends_at'        => 'required|date|after:starts_at',
            'is_active'      => 'boolean',
            'description'    => 'nullable|string',
            'product_ids'    => 'nullable|array',
            'product_ids.*'  => 'exists:products,id',
        ]);

        $this->promotionService->update($id, $data);

        return redirect()->route('admin.promotion.index')->with('success', 'Cập nhật khuyến mãi thành công.');
    }

    public function destroy(int $id)
    {
        $this->promotionService->delete($id);
        return back()->with('success', 'Xóa khuyến mãi thành công.');
    }
}
