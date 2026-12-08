<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Services\Users\ArticleService;
use App\Services\Users\BannerService;
use App\Services\Users\CategoryService;
use App\Services\Users\PromotionService;
use App\Services\Users\ProductCatalogService;
use App\Services\Users\TopicService;
use Illuminate\Http\Request;

class IndexController extends Controller
{
    public function __construct(
        private readonly CategoryService $categoryService,
        private readonly TopicService $topicService,
        private readonly ArticleService $articleService,
        private readonly BannerService $bannerService,
        private readonly PromotionService $promotionService,
        private readonly ProductCatalogService $productCatalogService,
    ) {}

    public function index(Request $request)
    {
        $categories = $this->categoryService->getCategories();
        $topics = $this->topicService->getAll();
        $articles = $this->articleService->getLatestPublishedArticles(6);
        $bannerHome = $this->bannerService->getBannerHome();
        $flashSales = $this->promotionService->getActiveFlashSales();
        $featuredProducts = $this->productCatalogService->getFeaturedProducts(10);

        return view('users.pages.home', compact('categories', 'topics', 'articles', 'bannerHome', 'flashSales', 'featuredProducts'));
    }
}
