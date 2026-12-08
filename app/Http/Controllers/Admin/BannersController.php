<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BannersStatus;
use App\Enums\Position;
use App\Http\Controllers\Controller;
use App\Http\Requests\BannerRequest;
use App\Services\Admin\BannersService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BannersController extends Controller
{
    protected $bannersService;

    public function __construct(BannersService $bannersService)
    {
        $this->bannersService = $bannersService;
    }

    public function index(Request $request)
    {
        $banners = $this->bannersService->getAll($request->all(), 10);

        if (! empty($banners)) {
            $banners->each(function ($banner) {
                $banner->edit_url = route('admin.banner.edit', $banner->id);
                $banner->delete_url = route('admin.banner.destroy', $banner->id);
            });
        }

        $columns = [
            [
                'label' => __('admin.banner.index.title'),
                'field' => 'title',
            ],
            [
                'label' => __('admin.banner.index.status'),
                'field' => 'status',
            ],
            [
                'label' => __('admin.banner.index.position'),
                'field' => 'position',
            ],
            [
                'label' => __('admin.banner.index.sort'),
                'field' => 'sort',
            ],
            [
                'label' => __('admin.banner.index.start_date'),
                'field' => 'start_date',
            ],
            [
                'label' => __('admin.banner.index.end_date'),
                'field' => 'end_date',
            ],
            [
                'label' => __('admin.banner.index.action'),
                'field' => 'action',
            ],
        ];

        return view('admin.pages.banners.index', compact('banners', 'columns'));
    }

    public function create()
    {
        $bannerStatus = BannersStatus::cases();
        $positions = Position::cases();

        return view('admin.pages.banners.create', compact('bannerStatus', 'positions'));
    }

    public function store(BannerRequest $request)
    {
        $data = $request->validated();
        $this->bannersService->createBanner($data);

        toastr()->success(__('admin.banner.create.success'));

        return redirect()->back();
    }

    public function edit(string $locale, int $id)
    {
        $banner = $this->bannersService->getById($id);
        $bannerStatus = BannersStatus::cases();
        $positions = Position::cases();

        return view('admin.pages.banners.edit', compact('banner', 'bannerStatus', 'positions'));
    }

    public function update(BannerRequest $request, string $locale, int $id)
    {
        $data = $request->validated();
        $this->bannersService->update($id, $data);

        toastr()->success(__('admin.banner.update.success'));

        return redirect()->back();
    }

    public function destroy(string $locale, int $id)
    {
        $banner = $this->bannersService->getById($id);
        // remove banner file image
        if ($banner->image) {
            Storage::disk('public')->delete($banner->image);
        }
        $this->bannersService->delete($id);

        return response()->json([
            'status' => 200,
            'success' => true,
            'message' => __('admin.banner.delete.success'),
        ]);
    }
}
