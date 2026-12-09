<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class SitemapController extends Controller
{
    public function index()
    {
        $sitemap = Sitemap::create();

        // Homepage
        $sitemap->add(Url::create(route('index'))
            ->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY)
            ->setPriority(1.0));

        // Categories
        Category::where('status', 'active')->get()->each(function ($category) use ($sitemap) {
            $sitemap->add(Url::create(route('category', $category->slug))
                ->setLastModificationDate($category->updated_at)
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)
                ->setPriority(0.8));
        });

        // Products
        Product::where('status', 'published')
            ->select(['id', 'slug', 'updated_at'])
            ->chunk(500, function ($products) use ($sitemap) {
                foreach ($products as $product) {
                    $sitemap->add(Url::create(route('product.detail', $product->slug))
                        ->setLastModificationDate($product->updated_at)
                        ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)
                        ->setPriority(0.7));
                }
            });

        return $sitemap->toResponse(request());
    }
}
