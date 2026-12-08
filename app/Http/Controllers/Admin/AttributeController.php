<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\AttributeRequest;
use App\Repositories\Contracts\AttributeRepositoryInterface;
use App\Services\Admin\AttributeService;
use Illuminate\Http\Request;

class AttributeController extends BaseController
{
    protected $attributeService;

    protected $attributeRepository;

    public function __construct(
        AttributeService $attributeService,
        AttributeRepositoryInterface $attributeRepository
    ) {
        $this->attributeService = $attributeService;
        $this->attributeRepository = $attributeRepository;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $attributes = $this->attributeService->getAll($request->all());

        return view('admin.pages.attribute.index', compact('attributes'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.pages.attribute.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(AttributeRequest $request)
    {
        $this->attributeService->createAttribute($request->validated());

        return redirect()->route('admin.attribute.index')
            ->with('success', __('Attribute created successfully'));
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $attribute = $this->attributeRepository->find($id);

        return view('admin.pages.attribute.show', compact('attribute'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $attribute = $this->attributeRepository->find($id);

        return view('admin.pages.attribute.edit', compact('attribute'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(AttributeRequest $request, string $id)
    {
        $this->attributeService->updateAttribute($id, $request->validated());

        return redirect()->route('admin.attribute.index')
            ->with('success', __('Attribute updated successfully'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $this->attributeService->deleteAttribute($id);

        return redirect()->route('admin.attribute.index')
            ->with('success', __('Attribute deleted successfully'));
    }
}
