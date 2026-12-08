<?php

namespace Tests\Unit\Services;

use App\Enums\ArticlesStatus;
use App\Enums\ProductStatus;
use App\Enums\TopicStatus;
use App\Models\Article;
use App\Models\Category;
use App\Models\Orders;
use App\Models\Product;
use App\Models\Topic;
use App\Models\User;
use App\Services\Users\ArticleService;
use App\Services\Users\OrderService;
use App\Services\Users\ProductCatalogService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserPublicFlowServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_catalog_service_only_returns_published_products(): void
    {
        $category = Category::factory()->create();

        $publishedProduct = Product::factory()->create([
            'category_id' => $category->id,
            'status' => ProductStatus::PUBLISHED,
            'title' => 'iPhone 16 Pro Max',
        ]);

        Product::factory()->create([
            'category_id' => $category->id,
            'status' => ProductStatus::UNPUBLISHED,
            'title' => 'iPhone 16 Pro Max Secret Draft',
        ]);

        $service = app(ProductCatalogService::class);
        $products = $service->paginatePublishedProducts(['s' => 'iPhone'], 20);

        $this->assertCount(1, $products->items());
        $this->assertTrue($products->getCollection()->contains('id', $publishedProduct->id));
    }

    public function test_article_service_only_returns_published_articles_from_active_topics(): void
    {
        $author = User::factory()->create();
        $category = Category::factory()->create();
        $activeTopic = Topic::create([
            'title' => 'Tin cong nghe',
            'slug' => 'tin-cong-nghe',
            'status' => TopicStatus::ACTIVE,
        ]);
        $inactiveTopic = Topic::create([
            'title' => 'Noi bo',
            'slug' => 'noi-bo',
            'status' => TopicStatus::INACTIVE,
        ]);

        $publishedArticle = Article::create([
            'title' => 'Public article',
            'slug' => 'public-article',
            'status' => ArticlesStatus::PUBLIC->value,
            'author_id' => $author->id,
            'category_id' => $category->id,
            'topic_id' => $activeTopic->id,
            'published_at' => now()->subHour(),
        ]);

        Article::create([
            'title' => 'Draft article',
            'slug' => 'draft-article',
            'status' => ArticlesStatus::DRAFT->value,
            'author_id' => $author->id,
            'category_id' => $category->id,
            'topic_id' => $activeTopic->id,
            'published_at' => now()->subHour(),
        ]);

        Article::create([
            'title' => 'Inactive topic article',
            'slug' => 'inactive-topic-article',
            'status' => ArticlesStatus::PUBLIC->value,
            'author_id' => $author->id,
            'category_id' => $category->id,
            'topic_id' => $inactiveTopic->id,
            'published_at' => now()->subHour(),
        ]);

        $service = app(ArticleService::class);
        $articles = $service->getPublishedArticles(12);

        $this->assertCount(1, $articles->items());
        $this->assertSame($publishedArticle->id, $articles->items()[0]->id);
        $this->assertNotNull($service->findPublishedBySlug('public-article'));
        $this->assertNull($service->findPublishedBySlug('draft-article'));
    }

    public function test_order_service_only_returns_orders_owned_by_the_user(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $ownerOrder = Orders::factory()->create([
            'user_id' => $owner->id,
        ]);
        $otherOrder = Orders::factory()->create([
            'user_id' => $otherUser->id,
        ]);

        $service = app(OrderService::class);

        $resolvedOrder = $service->getOrderForUserOrFail($ownerOrder->id, $owner->id);
        $this->assertSame($ownerOrder->id, $resolvedOrder->id);

        $this->expectException(ModelNotFoundException::class);
        $service->getOrderForUserOrFail($otherOrder->id, $owner->id);
    }
}
