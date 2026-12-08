<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SettingRequest;
use App\Services\Admin\SettingService;

class SettingController extends Controller
{
    protected $settingService;

    public function __construct(SettingService $settingService)
    {
        breadcrumb_clear();
        $this->settingService = $settingService;
    }

    public function index()
    {
        breadcrumb_add(__('admin.setting.index.title'), route('admin.setting.index'));
        $settings = $this->settingService->all()->pluck('value', 'key')->toArray();

        return view('admin.pages.settings.index', compact('settings'));
    }

    public function update(SettingRequest $request)
    {
        $this->settingService->set($request->validated());

        return redirect()->back()->with('success', 'Settings updated successfully');
    }
}
