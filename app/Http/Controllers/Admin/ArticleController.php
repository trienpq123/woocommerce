<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArticleStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ArticleRequest;
use App\Services\Admin\ArticleService;
use App\Services\Admin\CategoryService;
use App\Services\Admin\TopicService;
use Illuminate\Http\Request;

class ArticleController extends Controller
{
    protected $articleService;

    protected $categoryService;

    protected $topicService;

    public function __construct(ArticleService $articleService, CategoryService $categoryService, TopicService $topicService)
    {
        breadcrumb_clear();

        $this->articleService = $articleService;
        $this->categoryService = $categoryService;
        $this->topicService = $topicService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        breadcrumb_add(__('admin.article.index'), route('admin.article.index'));

        $articles = $this->articleService->getAll($request->all());
        $articles->each(function ($article) {
            $article->edit_url = route('admin.article.edit', $article->slug);
            $article->delete_url = route('admin.article.destroy', $article->id);
            $article->image_html = '<img src="'.asset($article->image).'" alt="'.$article->title.'" width="100" />';
        });
        $columns = [
            ['field' => 'image_html', 'label' => '', 'render' => true],
            ['field' => 'title', 'label' => __('admin.articles.table.title')],
            ['field' => 'status', 'label' => __('admin.articles.table.status')],
            ['field' => 'created_at', 'label' => __('admin.articles.table.created_at')],
        ];

        return view('admin.pages.article.index', compact('articles', 'columns'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        breadcrumb_add(__('admin.article.create'), route('admin.article.create'));

        $articleStatus = ArticleStatus::all();
        $categories = $this->categoryService->getAll();
        $topics = $this->topicService->getAll();

        return view('admin.pages.article.create', compact('articleStatus', 'categories', 'topics'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ArticleRequest $request)
    {
        $data = $request->validated();
        $this->articleService->createArticle($data);

        return redirect()->route('admin.article.index')->with('success', 'Article created successfully');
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
    public function edit(string $slug)
    {
        breadcrumb_add(__('admin.article.edit'), route('admin.article.edit', $slug));

        $article = $this->articleService->findBySlug($slug);
        $tags = implode(',', $article?->tags?->pluck('name')->toArray() ?? []);
        $articleStatus = ArticleStatus::all();
        $categories = $this->categoryService->getAll();
        $topics = $this->topicService->getAll();

        return view('admin.pages.article.edit', compact('tags', 'article', 'articleStatus', 'categories', 'topics'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ArticleRequest $request, string $slug)
    {
        $data = $request->validated();
        try {
            $article = $this->articleService->updateArticle($slug, $data);
            $slug = $article->slug;

            toastr()->success(__('admin.article.update_success'));
        } catch (\Exception $e) {
            toastr()->error(__('admin.article.update_error'));
        }

        return redirect()->route('admin.article.edit', $slug);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $this->articleService->deleteRole($id);

        return redirect()->route('admin.article.index')->with('success', 'Article deleted successfully');
    }
}
