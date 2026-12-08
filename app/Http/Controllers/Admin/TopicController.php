<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\TopicRequest;
use App\Services\Admin\TopicService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TopicController extends Controller
{
    protected $topicService;

    public function __construct(TopicService $topicService)
    {
        breadcrumb_clear();

        $this->topicService = $topicService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        breadcrumb_add(__('admin.topic.index'));

        $topics = $this->topicService->getAll($request->all(), 10);
        $topics->each(function ($topic) {
            $topic->edit_url = route('admin.topic.edit', $topic->slug);
            $topic->delete_url = route('admin.topic.destroy', $topic->id);
            $topic->image_html = $topic->image ? '<img class="rounded border" src="'.asset('storage/'.$topic->image).'" alt="'.e($topic->title).'" width="40"/>' : '';
            $topic->status_html = $topic->status == 1 ? '<span class="badge bg-success text-white">'.__('admin.topic.active').'</span>' : '<span class="badge bg-danger text-white">'.__('admin.topic.inactive').'</span>';
        });

        $columns = [
            ['field' => 'image_html', 'label' => 'Image', 'render' => true],
            ['field' => 'title', 'label' => 'Title'],
            ['field' => 'status_html', 'label' => 'Status', 'render' => true],
        ];

        return view('admin.pages.topics.index', compact('topics', 'columns'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        breadcrumb_add(__('admin.topic.index'));
        breadcrumb_add(__('admin.topic.create'));

        return view('admin.pages.topics.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(TopicRequest $request)
    {
        $topic = $request->validated();
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('topic', 'public');
            $topic['image'] = $path;
        }

        $topic['sort'] ??= 0;

        $this->topicService->create($topic);

        return redirect()->back()->with('success', __('admin.topic.create_success'));
        // return redirect()->route('admin.topic.index')->with('success', __('admin.topic.create_success'));
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $locale, string $slug)
    {
        breadcrumb_add(__('admin.topic.edit'));
        $topic = $this->topicService->getBySlug($slug);
        $topic->image = asset('storage/'.$topic->image);
        breadcrumb_add($topic->title);

        return view('admin.pages.topics.edit', compact('topic'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(TopicRequest $request, string $locale, string $slug): RedirectResponse
    {
        $data = $request->validated();

        $topic = $this->topicService->getBySlug($slug);

        if ($request->hasFile('image')) {
            if ($topic->image) {
                Storage::disk('public')->delete($topic->image);
            }
            $data['image'] = $request->file('image')->store('topic', 'public');
        }

        $topic = $this->topicService->update($topic, $data);
        toastr()->success(__('admin.topic.update_success'));

        return redirect()->route('admin.topic.edit', $topic->slug);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $locale, string $id): JsonResponse
    {
        try {
            $this->topicService->delete((int) $id);
        } catch (\Exception $ex) {
            return response()->json([
                'message' => 'Error deleting topic: '.$ex->getMessage(),
                'status' => 500,
            ]);
        }

        return response()->json([
            'message' => __('admin.topic.delete_success'),
            'status' => 200,
        ]);
    }
}
