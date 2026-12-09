<?php

namespace Tests\Feature\Security;

use App\Enums\AdminStatus;
use App\Enums\OrderStatus;
use App\Enums\RoleStatus;
use App\Exports\Admin\OrdersExport;
use App\Models\Admin;
use App\Models\Article;
use App\Models\Orders;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Services\Crawler\Parsers\CellphoneSParser;
use App\Services\Security\OutboundUrlGuard;
use App\Services\Security\UnsafeUrlException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T14: SEC-13 (raster-only uploads), FEAT-19 (review order ownership),
 * SEC-25 (rich HTML sanitizing), SEC-24 (crawler SSRF), FEAT-18 (export filter whitelist).
 */
class ContentSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const DIRTY_HTML = '<p onclick="steal()"><strong>Bold</strong> <a href="https://example.com/x">ok</a>'
        .' <a href="javascript:alert(1)">bad</a></p><script>alert(1)</script>'
        .'<img src="https://example.com/a.png" onerror="alert(1)"><div style="width:expression(alert(1))">d</div>'
        .'<iframe src="https://evil.com/frame"></iframe>';

    private function customer(): User
    {
        return User::factory()->create([
            'role' => RoleStatus::CUSTOMER->value,
            'status' => AdminStatus::ACTIVE->value,
        ]);
    }

    private function verifiedAdmin(): Admin
    {
        $user = User::factory()->create([
            'role' => RoleStatus::ADMIN->value,
            'status' => AdminStatus::ACTIVE->value,
        ]);
        $user->forceFill([
            'google2fa_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
            'two_factor_confirmed' => true,
            'two_factor_enabled' => true,
        ])->save();

        $admin = Admin::findOrFail($user->id);
        $admin->assignRole('super-admin');
        $this->actingAs($admin, 'admin')
            ->withSession(['google2fa' => ['authenticated' => (string) $admin->id]]);

        return $admin;
    }

    private function assertClean(?string $html): void
    {
        $this->assertNotNull($html);
        $lower = strtolower($html);
        $this->assertStringNotContainsString('<script', $lower);
        $this->assertStringNotContainsString('onclick', $lower);
        $this->assertStringNotContainsString('onerror', $lower);
        $this->assertStringNotContainsString('javascript:', $lower);
        $this->assertStringNotContainsString('expression', $lower);
        $this->assertStringNotContainsString('evil.com', $lower);
        // Safe markup is kept.
        $this->assertStringContainsString('<p>', $html);
        $this->assertStringContainsString('<strong>Bold</strong>', $html);
        $this->assertStringContainsString('href="https://example.com/x"', $html);
        $this->assertStringContainsString('src="https://example.com/a.png"', $html);
    }

    // ---- SEC-13: review uploads are raster only -----------------------------

    public function test_review_rejects_svg_upload(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create();
        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"></svg>');

        $this->actingAs($this->customer())
            ->postJson(route('review.store', $product->id), [
                'rating' => 5, 'body' => 'Very good product indeed', 'images' => [$svg],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('images.0');

        $this->assertSame(0, Review::count());
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_review_rejects_svg_disguised_as_png(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create();
        // A real UploadedFile sniffs the content; Laravel's fake file derives the MIME type from its name.
        $path = tempnam(sys_get_temp_dir(), 'svg');
        file_put_contents($path, '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $fake = new UploadedFile($path, 'x.png', null, null, true);

        $this->actingAs($this->customer())
            ->postJson(route('review.store', $product->id), [
                'rating' => 5, 'body' => 'Very good product indeed', 'images' => [$fake],
            ])
            ->assertStatus(422);
    }

    public function test_review_accepts_png_upload(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create();

        $this->actingAs($this->customer())
            ->post(route('review.store', $product->id), [
                'rating' => 5, 'body' => 'Very good product indeed',
                'images' => [UploadedFile::fake()->image('photo.png', 20, 20)],
            ])
            ->assertSessionHasNoErrors();

        $review = Review::firstOrFail();
        $this->assertCount(1, $review->images);
        Storage::disk('public')->assertExists($review->images[0]);
    }

    // ---- FEAT-19: order_id must belong to the reviewer ---------------------

    public function test_review_rejects_order_of_another_user(): void
    {
        $product = Product::factory()->create();
        $other = $this->customer();
        $foreignOrder = Orders::factory()->create(['user_id' => $other->id]);

        $this->actingAs($this->customer())
            ->postJson(route('review.store', $product->id), [
                'rating' => 5, 'body' => 'Very good product indeed', 'order_id' => $foreignOrder->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('order_id');

        $this->assertSame(0, Review::count());
    }

    public function test_review_accepts_own_order(): void
    {
        $product = Product::factory()->create();
        $user = $this->customer();
        $order = Orders::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->post(route('review.store', $product->id), [
                'rating' => 4, 'body' => 'Very good product indeed', 'order_id' => $order->id,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame($order->id, Review::firstOrFail()->order_id);
    }

    // ---- SEC-25: rich HTML sanitizing ---------------------------------------

    public function test_product_description_is_sanitized_on_save(): void
    {
        $product = Product::factory()->create(['description' => self::DIRTY_HTML]);

        $stored = DB::table('products')->where('id', $product->id)->value('description');
        $this->assertClean($stored);
        $this->assertClean($product->fresh()->description);
    }

    public function test_article_content_is_sanitized_on_save(): void
    {
        $article = Article::create([
            'title' => 'Post', 'slug' => 'post', 'content' => self::DIRTY_HTML,
            'category_id' => 1, 'author_id' => 1,
        ]);

        $this->assertClean(DB::table('articles')->where('id', $article->id)->value('content'));
    }

    public function test_legacy_unsanitized_rows_render_clean_and_command_cleans_them(): void
    {
        $product = Product::factory()->create(['description' => '<p>x</p>']);
        // Simulate data saved before SEC-25 (bypasses the cast).
        DB::table('products')->where('id', $product->id)->update(['description' => self::DIRTY_HTML]);

        $this->assertClean($product->fresh()->description);

        $this->artisan('content:sanitize', ['--dry-run' => true])->assertSuccessful();
        $this->assertStringContainsString('<script>', DB::table('products')->where('id', $product->id)->value('description'));

        $this->artisan('content:sanitize')->assertSuccessful();
        $this->assertClean(DB::table('products')->where('id', $product->id)->value('description'));
    }

    public function test_safe_youtube_iframe_is_kept(): void
    {
        $product = Product::factory()->create([
            'description' => '<iframe src="https://www.youtube.com/embed/abc"></iframe>',
        ]);

        $this->assertStringContainsString('https://www.youtube.com/embed/abc', $product->fresh()->description);
    }

    // ---- SEC-24: crawler SSRF -------------------------------------------------

    public static function blockedUrls(): array
    {
        return [
            'metadata http' => ['http://169.254.169.254/latest/meta-data/'],
            'metadata https ip' => ['https://169.254.169.254/latest/meta-data/'],
            'localhost' => ['https://localhost/admin'],
            'loopback ip' => ['https://127.0.0.1/'],
            'ipv6 loopback' => ['https://[::1]/'],
            'other host' => ['https://evil.com/iphone.html'],
            'suffix trick' => ['https://cellphones.com.vn.evil.com/x.html'],
            'userinfo trick' => ['https://cellphones.com.vn@evil.com/x.html'],
            'plain http allowed host' => ['http://cellphones.com.vn/x.html'],
            'odd port' => ['https://cellphones.com.vn:8443/x.html'],
            'file scheme' => ['file:///etc/passwd'],
        ];
    }

    #[DataProvider('blockedUrls')]
    public function test_crawler_rejects_unsafe_urls_without_http_call(string $url): void
    {
        Http::fake();
        $this->app->instance(OutboundUrlGuard::class, new OutboundUrlGuard(fn () => ['104.16.0.1']));

        try {
            $this->app->make(CellphoneSParser::class)->parse($url);
            $this->fail("URL should have been rejected: {$url}");
        } catch (UnsafeUrlException) {
            // expected
        }

        Http::assertNothingSent();
    }

    public static function privateResolutions(): array
    {
        return [
            ['10.0.0.5'], ['172.16.3.4'], ['192.168.1.1'], ['127.0.0.1'], ['169.254.169.254'],
            ['100.64.0.1'], ['::1'], ['fd00::1'], ['fe80::1'], ['::ffff:127.0.0.1'],
        ];
    }

    #[DataProvider('privateResolutions')]
    public function test_crawler_rejects_allowed_host_resolving_to_private_ip(string $ip): void
    {
        Http::fake();
        $this->app->instance(OutboundUrlGuard::class, new OutboundUrlGuard(fn () => ['104.16.0.1', $ip]));

        $this->expectException(UnsafeUrlException::class);

        try {
            $this->app->make(CellphoneSParser::class)->parse('https://cellphones.com.vn/iphone.html');
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_crawler_fetches_allowlisted_public_host_without_redirects(): void
    {
        Http::fake(['*' => Http::response('<html><table class="table-bordered"><tr><td>a</td><td>b</td></tr></table></html>')]);
        $this->app->instance(OutboundUrlGuard::class, new OutboundUrlGuard(fn () => ['104.16.0.1']));

        $this->app->make(CellphoneSParser::class)->parse('https://www.cellphones.com.vn/iphone.html');
        $this->app->make(CellphoneSParser::class)->parse('iphone-15.html');

        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request->url() === 'https://www.cellphones.com.vn/iphone.html');
        Http::assertSent(fn ($request) => $request->url() === 'https://cellphones.com.vn/iphone-15.html');
    }

    public function test_crawl_endpoint_returns_422_for_metadata_url(): void
    {
        Http::fake();
        $product = Product::factory()->create();
        $this->verifiedAdmin();

        $this->postJson(route('admin.product.specs.crawl', $product->uuid), ['crawl_url' => 'http://169.254.169.254/latest'])
            ->assertStatus(422);

        $this->postJson(route('admin.product.specs.crawl', $product->uuid), ['crawl_url' => 'https://evil.com/x.html'])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        Http::assertNothingSent();
    }

    // ---- FEAT-18: export filters are whitelisted -----------------------------

    public function test_export_ignores_unknown_parameters(): void
    {
        Excel::fake();
        $this->travelTo(now()->setDateTime(2026, 1, 2, 3, 4, 5));
        $this->verifiedAdmin();

        $this->get(route('admin.exports.orders', [
            'status' => OrderStatus::PROCESS->value,
            'date_from' => '2026-01-01',
            'user_id' => 999,
            'start_date' => '1970-01-01',
            'order_number' => "x' OR 1=1",
        ]))->assertOk();

        Excel::assertDownloaded('orders_2026-01-02_03-04-05.xlsx', function (OrdersExport $export) {
            $this->assertSame(['status' => '1', 'date_from' => '2026-01-01'], $export->filters());

            $sql = $export->query()->toSql();
            $this->assertStringNotContainsString('user_id', $sql);
            $this->assertStringNotContainsString('order_number', $sql);

            return true;
        });
    }

    public function test_export_rejects_invalid_filter_values(): void
    {
        Excel::fake();
        $this->verifiedAdmin();

        $this->get(route('admin.exports.orders', ['status' => 99, 'date_from' => 'yesterday']))
            ->assertSessionHasErrors(['status', 'date_from']);
    }

    public function test_orders_export_drops_unknown_filters_in_constructor(): void
    {
        $export = new OrdersExport(['status' => 2, 'user_id' => 5, 'date_to' => '2026-01-31']);

        $this->assertSame(['status' => 2, 'date_to' => '2026-01-31'], $export->filters());
    }
}
