<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\Admin\CouponService;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    public function __construct(protected CouponService $couponService)
    {
    }

    public function index()
    {
        $coupons = $this->couponService->getAll();
        return view('admin.pages.coupon.index', compact('coupons'));
    }

    public function create()
    {
        $products = Product::select('id', 'title')->orderBy('title')->get();
        $categories = Category::select('id', 'name')->orderBy('name')->get();
        $users = User::select('id', 'first_name', 'last_name', 'email')->orderBy('first_name')->get();

        return view('admin.pages.coupon.create', compact('products', 'categories', 'users'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:50|unique:coupons,code',
            'type' => 'required|in:percent,fixed,free_ship',
            'value' => 'required|numeric|min:0',
            'min_order_amount' => 'nullable|numeric|min:0',
            'max_discount' => 'nullable|numeric|min:0',
            'usage_limit' => 'nullable|integer|min:1',
            'per_user_limit' => 'nullable|integer|min:1',
            'is_active' => 'boolean',
            'starts_at' => 'nullable|date',
            'expires_at' => 'nullable|date|after:starts_at',
            'description' => 'nullable|string',
            'product_ids' => 'nullable|array',
            'product_ids.*' => 'integer|exists:products,id',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'integer|exists:categories,id',
            'user_ids' => 'nullable|array',
            'user_ids.*' => 'integer|exists:users,id',
            'user_role' => 'nullable|string|in:customer,vip,admin',
        ]);

        $this->couponService->create($data);

        return redirect()->route('admin.coupon.index')->with('success', 'Tạo mã giảm giá thành công.');
    }

    public function edit(int $id)
    {
        $coupon = $this->couponService->findById($id);
        $products = Product::select('id', 'title')->orderBy('title')->get();
        $categories = Category::select('id', 'name')->orderBy('name')->get();
        $users = User::select('id', 'first_name', 'last_name', 'email')->orderBy('first_name')->get();

        return view('admin.pages.coupon.edit', compact('coupon', 'products', 'categories', 'users'));
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'code' => 'required|string|max:50|unique:coupons,code,'.$id,
            'type' => 'required|in:percent,fixed,free_ship',
            'value' => 'required|numeric|min:0',
            'min_order_amount' => 'nullable|numeric|min:0',
            'max_discount' => 'nullable|numeric|min:0',
            'usage_limit' => 'nullable|integer|min:1',
            'per_user_limit' => 'nullable|integer|min:1',
            'is_active' => 'boolean',
            'starts_at' => 'nullable|date',
            'expires_at' => 'nullable|date|after:starts_at',
            'description' => 'nullable|string',
            'product_ids' => 'nullable|array',
            'product_ids.*' => 'integer|exists:products,id',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'integer|exists:categories,id',
            'user_ids' => 'nullable|array',
            'user_ids.*' => 'integer|exists:users,id',
            'user_role' => 'nullable|string|in:customer,vip,admin',
        ]);

        $this->couponService->update($id, $data);

        return redirect()->route('admin.coupon.index')->with('success', 'Cập nhật mã giảm giá thành công.');
    }

    public function destroy(int $id)
    {
        $this->couponService->delete($id);
        return back()->with('success', 'Xóa mã giảm giá thành công.');
    }
}
