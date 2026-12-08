<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\CategoryRequest as AdminCategoryRequest;
use App\Models\Category;
use App\Services\Admin\CategoryService;
use Illuminate\Http\Request;

class CategoryController extends BaseController
{
    protected CategoryService $categoryService;

    public function __construct(CategoryService $categoryService)
    {
        parent::__construct();
        $this->categoryService = $categoryService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        breadcrumb_clear();
        breadcrumb_add(__('admin.category.breadcrumb.index'), route('admin.category.index'));

        $categories = $this->categoryService->getAll($request->all(), 10);

        $categories->each(function ($category) {
            $category->edit_url = route('admin.category.edit', $category->id);
            $category->delete_url = route('admin.category.destroy', $category->id);
            // formart image to html
            $category->image_html = $category->image ? '<img class="rounded border" src="'.asset('storage/'.$category->image).'" alt="'.e($category->name).'" width="80" height="80" />' : '';
        });

        $columns = [
            ['field' => 'image_html', 'label' => 'Image', 'render' => true],
            ['field' => 'name', 'label' => 'Name'],
        ];

        return view('admin.pages.category.index', compact('categories', 'columns'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        breadcrumb_clear();
        breadcrumb_add(__('admin.category.breadcrumb.index'), route('admin.category.index'));
        $categories = $this->categoryService->getAll([]);

        return view('admin.pages.category.create', compact('categories'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(AdminCategoryRequest $request)
    {
        $data = $request->validated();

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('categories', 'public');
        }

        try {
            toastr()->success(__('admin.category.success'));
            $category = $this->categoryService->createCategory($data);

            return redirect()->route('admin.category.index')->with('success', __('admin.category.store.success'));
        } catch (\Exception $e) {
            toastr()->error(__('admin.category.error'));

            return redirect()->route('admin.category.index')->with('error', __('admin.category.store.error'));
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Category $category)
    {
        breadcrumb_clear();
        breadcrumb_add(__('admin.category.breadcrumb.index'), route('admin.category.index'));
        breadcrumb_add(__('admin.category.breadcrumb.edit'), route('admin.category.edit', $category->id));

        $categories = $this->categoryService->getAll();

        return view('admin.pages.category.edit', compact('category', 'categories'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(AdminCategoryRequest $request, Category $category)
    {
        $data = $request->validated();
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('categories', 'public');
        }

        try {
            $this->categoryService->updateCategory($category->id, $data);

            return redirect()->route('admin.category.index')->with('success', __('admin.category.update.success'));
        } catch (\Exception $e) {
            toastr()->error(__('admin.category.error'));
            logger()->error($e->getMessage());

            return redirect()->route('admin.category.index')->with('error', __('admin.category.update.error'));
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Category $category)
    {
        try {
            $category->delete();
            toastr()->success(__('admin.category.success'));

            return response()->json([
                'status' => 200,
                'success' => true,
                'message' => __('admin.category.delete.success'),
            ]);
        } catch (\Exception $e) {
            toastr()->error(__('admin.category.error'));

            return response()->json([
                'status' => 500,
                'success' => false,
                'message' => __('admin.category.delete.error'),
            ]);
        }
    }
}
