<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DashboardWidget;
use App\Http\Controllers\Controller;
use App\Http\Requests\DashboardWidgetRequest;
use App\Services\Admin\DashboardWidgetService;
use Illuminate\Http\Request;

class DashboardWidgetController extends Controller
{
    protected $dashboardWidgetService;

    public function __construct(DashboardWidgetService $dashboardWidgetService)
    {
        breadcrumb_clear();
        breadcrumb_add(__('admin.dashboard_widget.index.title'), route('admin.dashboard-widgets.index'));
        $this->dashboardWidgetService = $dashboardWidgetService;
    }

    public function index(Request $request)
    {
        breadcrumb_add(__('admin.dashboard_widget.index.title'), route('admin.dashboard-widgets.index'));

        $widgets = $this->dashboardWidgetService->getAll($request->all());
        $widgets->each(function ($widget) {
            $widget->edit_url = route('admin.dashboard-widgets.edit', $widget->id);
            $widget->delete_url = route('admin.dashboard-widgets.destroy', $widget->id);
            $widget->is_active = '<span class="badge badge-'.($widget->is_active == DashboardWidget::ACTIVE->value ? 'success' : 'danger').'">'.
                ($widget->is_active == DashboardWidget::ACTIVE->value ? 'Active' : 'Inactive').'</span>';
        });

        $columns = [
            ['field' => 'title', 'label' => __('admin.dashboard_widget.table.columns.title')],
            ['field' => 'is_active', 'label' => __('admin.dashboard_widget.table.columns.status'), 'render' => 'true'],
        ];

        return view('admin.pages.dashboard-widgets.index', compact('widgets', 'columns'));
    }

    public function create()
    {
        breadcrumb_add(__('admin.dashboard_widget.create.title'), route('admin.dashboard-widgets.create'));

        return view('admin.pages.dashboard-widgets.create');
    }

    public function store(DashboardWidgetRequest $request)
    {
        $validated = $request->validated();

        $this->dashboardWidgetService->create($validated);
        toastr()->success(__('admin.dashboard_widget.create.success'));

        return redirect()->route('admin.dashboard-widgets.index');
    }

    public function edit($id)
    {
        $widget = $this->dashboardWidgetService->findById($id);

        return view('admin.pages.dashboard-widgets.edit', compact('widget'));
    }

    public function update(DashboardWidgetRequest $request, $id)
    {
        $validated = $request->validated();

        $this->dashboardWidgetService->update($id, $validated);

        toastr()->success(__('admin.dashboard_widget.update.success'));

        return redirect()->route('admin.dashboard-widgets.index');
    }

    public function destroy($id)
    {
        $this->dashboardWidgetService->delete($id);

        toastr()->success(__('admin.dashboard_widget.delete.success'));

        return response()->json(['success' => true]);
    }
}
