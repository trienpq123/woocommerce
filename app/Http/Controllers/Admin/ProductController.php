<?php

namespace App\Http\Controllers\Admin;

use App\Core\FieldRegistry\FieldManager;
use App\Enums\ProductStatus;
use App\Enums\ProductTypes;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Attribute;
use App\Services\Admin\CategoryService;
use App\Services\Admin\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    protected $productService;

    protected $categoryService;

    public function __construct(ProductService $productService, CategoryService $categoryService)
    {
        $this->productService = $productService;
        $this->categoryService = $categoryService;
    }

    public function index(Request $request)
    {
        $products = $this->productService->getAll($request->all(), 10);

        $data = $this->productService->render($products);

        return view('admin.pages.products.index', $data);
    }

    public function create()
    {
        $categories = $this->categoryService->getAll([]);
        $productTypes = ProductTypes::cases();
        $productStatus = $this->getProductStatuses();
        $products = $this->productService->getAll([], 20); // Limit to 20 products
        $variantAttributes = Attribute::with('attributeValues:id,attribute_id,name,slug')
            ->select(['id', 'name', 'slug'])
            ->get();

        return view('admin.pages.products.create', compact('categories', 'productTypes', 'productStatus', 'products', 'variantAttributes'));
    }

    public function store(ProductRequest $request)
    {
        $data = $this->buildPayloadFromRequest($request);

        try {
            $this->productService->create($data);

            toastr()->success(__('admin.products.create.success'));

            return redirect()->route('admin.products.index');
        } catch (\Throwable $th) {
            \Log::error($th->getMessage());
            toastr()->error(__('admin.products.create.error'));

            return back()
                ->withInput()
                ->withErrors([
                    'form' => $th->getMessage(),
                ]);
        }
    }

    public function edit(string $uuid)
    {
        try {
            $product = $this->productService->findByUuid($uuid);

            $categories = $this->categoryService->getAll([]);
            $productStatus = $this->getProductStatuses();
            $productTypes = ProductTypes::cases();
            $products = $this->productService->getAll([], 20);
            $variantAttributes = Attribute::with('attributeValues:id,attribute_id,name,slug')
                ->select(['id', 'name', 'slug'])
                ->get();
            $specFields = FieldManager::all();

            return view('admin.pages.products.edit', compact('product', 'categories', 'productStatus', 'productTypes', 'products', 'specFields', 'variantAttributes'));
        } catch (\Throwable $th) {
            \Log::error($th->getMessage());
            toastr()->error(__('admin.products.edit.error'));

            return redirect()->route('admin.products.index');
        }
    }

    public function update(ProductRequest $request, string $uuid)
    {
        $data = $this->buildPayloadFromRequest($request, $request->input('old_images', []));

        try {
            $this->productService->updateProduct($uuid, $data);

            toastr()->success(__('admin.products.update.success'));
        } catch (\Throwable $th) {
            \Log::error($th->getMessage());
            toastr()->error(__('admin.products.update.error'));

            return back()
                ->withInput()
                ->withErrors([
                    'form' => $th->getMessage(),
                ]);
        }

        return redirect()->route('admin.products.index');
    }

    public function destroy(string $uuid): JsonResponse
    {
        try {
            $this->productService->deleteProduct($uuid);
            toastr()->success(__('admin.product.delete.success'));
        } catch (\Throwable $th) {
            \Log::error($th->getMessage());
            toastr()->error(__('admin.product.delete.error'));

            return response()->json([
                'message' => __('admin.product.delete.error'),
            ], 500);
        }

        return response()->json([
            'message' => __('admin.product.delete.success'),
        ], 200);
    }

    public function uploadMedia(Request $request, string $uuid): JsonResponse
    {
        $request->validate(['image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096']]);

        try {
            $product = $this->productService->findByUuid($uuid);
            $media = $product->addMediaFromRequest('image')
                ->toMediaCollection('product-images');

            return response()->json([
                'success' => true,
                'media_id' => $media->id,
                'url' => $media->getUrl(),
                'thumb_url' => $media->getUrl('thumb'),
            ]);
        } catch (\Throwable $th) {
            return response()->json(['success' => false, 'message' => $th->getMessage()], 500);
        }
    }

    public function deleteMedia(Request $request, string $uuid, int $mediaId): JsonResponse
    {
        try {
            $product = $this->productService->findByUuid($uuid);
            $media = $product->getMedia('product-images')->find($mediaId);
            if ($media) {
                $media->delete();
            }

            return response()->json(['success' => true]);
        } catch (\Throwable $th) {
            return response()->json(['success' => false, 'message' => $th->getMessage()], 500);
        }
    }

    private function getProductStatuses(): array
    {
        return array_map(function ($item) {
            return [
                'value' => $item->value,
                'name' => $item->getLabel(),
            ];
        }, ProductStatus::cases());
    }

    private function buildPayloadFromRequest(ProductRequest $request, array $oldImages = []): array
    {
        $data = $request->validated();
        $uploadedImages = [];

        if ($request->hasFile('image')) {
            $uploadedImages[] = $this->productService->storeUploadedImage($request->file('image'));
        }

        if ($request->hasFile('images')) {
            $uploadedImages = array_merge(
                $uploadedImages,
                $this->productService->storeUploadedImages($request->file('images'))
            );
        }

        $data['image'] = $this->productService->buildImagePayload($oldImages, $uploadedImages);

        return $data;
    }
}
