<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Services\Users\AddressService;
use Illuminate\Http\Request;

class AddressController extends Controller
{
    public function __construct(protected AddressService $addressService) {}

    public function index()
    {
        $addresses = $this->addressService->getByUser(auth()->id());
        return view('users.pages.addresses', compact('addresses'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'full_name'      => 'required|string|max:100',
            'phone'          => 'required|string|max:20',
            'province_code'  => 'required|string',
            'province_name'  => 'required|string',
            'district_code'  => 'required|string',
            'district_name'  => 'required|string',
            'ward_code'      => 'nullable|string',
            'ward_name'      => 'nullable|string',
            'address_detail' => 'required|string|max:255',
            'is_default'     => 'boolean',
        ]);

        $this->addressService->create(auth()->id(), $data);

        return back()->with('success', 'Thêm địa chỉ thành công.');
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'full_name'      => 'required|string|max:100',
            'phone'          => 'required|string|max:20',
            'province_code'  => 'required|string',
            'province_name'  => 'required|string',
            'district_code'  => 'required|string',
            'district_name'  => 'required|string',
            'ward_code'      => 'nullable|string',
            'ward_name'      => 'nullable|string',
            'address_detail' => 'required|string|max:255',
            'is_default'     => 'boolean',
        ]);

        $this->addressService->update($id, auth()->id(), $data);

        return back()->with('success', 'Cập nhật địa chỉ thành công.');
    }

    public function destroy(int $id)
    {
        $this->addressService->delete($id, auth()->id());
        return back()->with('success', 'Xóa địa chỉ thành công.');
    }

    public function setDefault(int $id)
    {
        $this->addressService->setDefault($id, auth()->id());
        return back()->with('success', 'Đã đặt làm địa chỉ mặc định.');
    }
}
