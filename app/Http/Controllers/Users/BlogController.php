<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Services\Users\ArticleService;
use App\Services\Users\TopicService;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function __construct(
        protected ArticleService $articleService,
        protected TopicService $topicService,
    ) {}

    public function index(Request $request)
    {
        $topics = $this->topicService->getAll();
        $articles = $this->articleService->getPublishedArticles(12);

        return view('users.pages.blog', compact('topics', 'articles'));
    }

    public function topic(string $topic)
    {
        $topic = $this->topicService->getBySlug($topic);
        $articles = $this->articleService->getPublishedArticlesByTopic($topic, 12);

        return view('users.pages.blog-topic', compact('topic', 'articles'));
    }

    public function detail(string $topic, string $slug)
    {
        $article = $this->articleService->findPublishedBySlug($slug);

        abort_if(! $article || $article->topic?->slug !== $topic, 404);

        return view('users.pages.blog-detail', compact('article'));
    }
}
