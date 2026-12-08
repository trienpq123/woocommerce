<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Admin\UserService;
use Illuminate\Http\Request;

class CustomersController extends Controller
{
    protected $userService;

    protected $userRepository;

    public function __construct(
        UserService $userService,
        UserRepositoryInterface $userRepository
    ) {
        $this->userService = $userService;
        $this->userRepository = $userRepository;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $customers = $this->userService->getAllUsers($request->all());

        return view('admin.pages.customers.index', compact('customers'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.pages.customers.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->userService->createUser($request->validated());

        return redirect()->route('admin.customers.index')
            ->with('success', __('Customer created successfully'));
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $customer = $this->userRepository->find($id);

        return view('admin.pages.customers.show', compact('customer'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $customer = $this->userRepository->find($id);

        return view('admin.pages.customers.edit', compact('customer'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $this->userService->updateUser($id, $request->validated());

        return redirect()->route('admin.customers.index')
            ->with('success', __('Customer updated successfully'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $this->userService->deleteUser($id);

        return redirect()->route('admin.customers.index')
            ->with('success', __('Customer deleted successfully'));
    }
}
