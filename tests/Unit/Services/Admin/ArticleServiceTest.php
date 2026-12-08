<?php

namespace Tests\Unit\Services\Admin;

use App\Models\Article;
use App\Models\Tags;
use App\Repositories\Contracts\ArticleRepositoryInterface;
use App\Repositories\Contracts\TagRepositoryInterface;
use App\Services\Admin\ArticleService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Unit Tests cho ArticleService
 *
 * ArticleService có 2 dependencies:
 * - ArticleRepositoryInterface  → mock để cô lập DB
 * - TagRepositoryInterface      → mock để cô lập DB
 *
 * STRATEGY:
 * - Mock cả 2 repositories → test thuần logic của Service
 * - Không cần DB, không cần file system (mock Storage)
 * - Mỗi test verify 1 behavior cụ thể
 *
 * LƯU Ý VỀ CODE HIỆN TẠI:
 * - getAllPermissions() và getPermissionByRole() gọi $this->permissionRepo
 *   nhưng property này không được inject → sẽ crash (không test được)
 * - getAll() gọi $this->articleRepo->getAll() nhưng interface có getALl() (typo)
 * - deleteRole() tên không khớp domain (Article service nhưng tên deleteRole)
 * → Test sẽ document những vấn đề này
 */
class ArticleServiceTest extends TestCase
{
    use RefreshDatabase;

    private ArticleRepositoryInterface $articleRepo;
    private TagRepositoryInterface $tagRepo;
    private ArticleService $service;

    protected function setUp(): void
    {
        parent::setUp();

        // Mock cả 2 dependencies
        $this->articleRepo = $this->createMock(ArticleRepositoryInterface::class);
        $this->tagRepo = $this->createMock(TagRepositoryInterface::class);

        $this->service = new ArticleService($this->articleRepo, $this->tagRepo);
    }

    // =========================================================================
    // PHẦN 1: getAll()
    // =========================================================================

    /**
     * TEST 1: getAll() delegate sang repository với đúng params
     *
     * ArticleService::getAll() chỉ forward sang repository.
     * Test verify: params được truyền đúng, kết quả được trả về đúng.
     */
    public function test_getAll_delegates_to_repository_with_correct_params(): void
    {
        // Arrange
        $filters = ['status' => 'published', 'search' => 'laravel'];
        $perPage = 20;

        $fakePaginator = $this->createMock(LengthAwarePaginator::class);

        // LƯU Ý: Interface có typo "getALl" (L viết hoa)
        // Nếu service gọi "getAll" (l thường) → method không tồn tại → error
        // Test này document vấn đề đó
        $this->articleRepo
            ->expects($this->once())
            ->method('getALl') // Đúng theo interface (typo)
            ->with($filters, $perPage)
            ->willReturn($fakePaginator);

        // Act
        $result = $this->service->getAll($filters, $perPage);

        // Assert
        $this->assertSame($fakePaginator, $result);
    }

    /**
     * TEST 2: getAll() với default params
     */
    public function test_getAll_uses_default_params_when_not_provided(): void
    {
        // Arrange
        $this->articleRepo
            ->expects($this->once())
            ->method('getALl')
            ->with([], 15) // Default: empty filter, 15 per page
            ->willReturn($this->createMock(LengthAwarePaginator::class));

        // Act
        $this->service->getAll(); // Không truyền params
    }

    // =========================================================================
    // PHẦN 2: findBySlug()
    // =========================================================================

    /**
     * TEST 3: findBySlug() trả về Article khi tìm thấy
     */
    public function test_findBySlug_returns_article_when_found(): void
    {
        // Arrange
        $article = new Article(['title' => 'Test Article', 'slug' => 'test-article']);

        $this->articleRepo
            ->expects($this->once())
            ->method('findBySlug')
            ->with('test-article')
            ->willReturn($article);

        // Act
        $result = $this->service->findBySlug('test-article');

        // Assert
        $this->assertSame($article, $result);
        $this->assertEquals('test-article', $result->slug);
    }

    /**
     * TEST 4: findBySlug() trả về null khi không tìm thấy
     */
    public function test_findBySlug_returns_null_when_not_found(): void
    {
        // Arrange
        $this->articleRepo
            ->method('findBySlug')
            ->willReturn(null);

        // Act
        $result = $this->service->findBySlug('non-existent-slug');

        // Assert
        $this->assertNull($result);
    }

    // =========================================================================
    // PHẦN 3: createArticle()
    // =========================================================================

    /**
     * TEST 5: createArticle() tự động set author_id từ authenticated user
     *
     * Đây là business logic quan trọng:
     * Service tự lấy auth()->user()->id và gán vào data
     * → Test verify behavior này
     */
    public function test_createArticle_sets_author_id_from_authenticated_user(): void
    {
        // Arrange: Fake authenticated user
        $user = \App\Models\User::factory()->create(['id' => 42]);
        Auth::login($user);

        $article = new Article(['title' => 'New Article', 'author_id' => 42]);

        // Capture data được truyền vào repository
        $this->articleRepo
            ->expects($this->once())
            ->method('create')
            ->with($this->callback(function (array $data) {
                // Verify author_id được set đúng
                return $data['author_id'] === 42;
            }))
            ->willReturn($article);

        // Act
        $result = $this->service->createArticle([
            'title' => 'New Article',
            'content' => 'Content here',
        ]);

        // Assert
        $this->assertSame($article, $result);
    }

    /**
     * TEST 6: createArticle() upload image khi có file
     *
     * Khi data có 'image' là UploadedFile:
     * - Service phải store file vào storage
     * - Thay thế UploadedFile bằng path string trước khi lưu DB
     *
     * Dùng Storage::fake() để không tạo file thật
     */
    public function test_createArticle_stores_image_when_provided(): void
    {
        // Arrange
        Storage::fake('public');

        $user = \App\Models\User::factory()->create();
        Auth::login($user);

        $fakeImage = UploadedFile::fake()->image('article.jpg');

        $article = new Article(['title' => 'Article with Image']);

        // Capture data để verify image path
        $capturedData = null;
        $this->articleRepo
            ->expects($this->once())
            ->method('create')
            ->with($this->callback(function (array $data) use (&$capturedData) {
                $capturedData = $data;
                // image phải là string path, không phải UploadedFile object
                return is_string($data['image']) && str_starts_with($data['image'], 'article/');
            }))
            ->willReturn($article);

        // Act
        $this->service->createArticle([
            'title' => 'Article with Image',
            'content' => 'Content',
            'image' => $fakeImage,
        ]);

        // Assert: File được lưu vào storage
        Storage::disk('public')->assertExists($capturedData['image']);
    }

    /**
     * TEST 7: createArticle() không upload image khi không có file
     *
     * Khi data không có 'image' → không gọi store(), không thay đổi data
     */
    public function test_createArticle_skips_image_upload_when_not_provided(): void
    {
        // Arrange
        $user = \App\Models\User::factory()->create();
        Auth::login($user);

        $article = new Article(['title' => 'Article without Image']);

        $this->articleRepo
            ->expects($this->once())
            ->method('create')
            ->with($this->callback(function (array $data) {
                // Không có 'image' key trong data
                return ! isset($data['image']);
            }))
            ->willReturn($article);

        // Act
        $this->service->createArticle([
            'title' => 'Article without Image',
            'content' => 'Content',
            // Không có 'image'
        ]);
    }

    /**
     * TEST 8: createArticle() sync tags khi có tags
     *
     * Khi data có 'tags' (comma-separated string):
     * - Service phải tạo/tìm từng tag qua TagRepository
     * - Sync tags với article
     */
    public function test_createArticle_syncs_tags_when_provided(): void
    {
        // Arrange
        $user = \App\Models\User::factory()->create();
        Auth::login($user);

        // Mock tags
        $tag1 = new Tags(['id' => 1, 'name' => 'laravel']);
        $tag2 = new Tags(['id' => 2, 'name' => 'php']);

        // TagRepository::firstOrCreate() được gọi 2 lần (2 tags)
        $this->tagRepo
            ->expects($this->exactly(2))
            ->method('firstOrCreate')
            ->willReturnOnConsecutiveCalls($tag1, $tag2);

        // Mock Article với tags() relationship
        $mockArticle = $this->getMockBuilder(Article::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['tags'])
            ->getMock();

        $mockTagsRelation = $this->createMock(\Illuminate\Database\Eloquent\Relations\BelongsToMany::class);
        $mockTagsRelation
            ->expects($this->once())
            ->method('sync')
            ->with([1, 2]); // IDs của 2 tags

        $mockArticle->method('tags')->willReturn($mockTagsRelation);

        $this->articleRepo
            ->method('create')
            ->willReturn($mockArticle);

        // Act
        $this->service->createArticle([
            'title' => 'Article with Tags',
            'content' => 'Content',
            'tags' => 'laravel,php', // Comma-separated
        ]);
    }

    /**
     * TEST 9: createArticle() không sync tags khi tags rỗng
     */
    public function test_createArticle_skips_tag_sync_when_tags_empty(): void
    {
        // Arrange
        $user = \App\Models\User::factory()->create();
        Auth::login($user);

        // TagRepository KHÔNG được gọi
        $this->tagRepo
            ->expects($this->never())
            ->method('firstOrCreate');

        $article = new Article(['title' => 'Article without Tags']);
        $this->articleRepo->method('create')->willReturn($article);

        // Act
        $this->service->createArticle([
            'title' => 'Article without Tags',
            'content' => 'Content',
            // Không có 'tags'
        ]);
    }

    // =========================================================================
    // PHẦN 4: updateArticle()
    // =========================================================================

    /**
     * TEST 10: updateArticle() trả về null khi article không tồn tại
     *
     * Service gọi findBySlug() trước → nếu null → return sớm
     */
    public function test_updateArticle_returns_null_when_article_not_found(): void
    {
        // Arrange
        $this->articleRepo
            ->method('findBySlug')
            ->willReturn(null);

        // articleRepo->update() KHÔNG được gọi
        $this->articleRepo
            ->expects($this->never())
            ->method('update');

        // Act
        $result = $this->service->updateArticle('non-existent', ['title' => 'New Title']);

        // Assert
        $this->assertNull($result);
    }

    /**
     * TEST 11: updateArticle() xóa ảnh cũ và upload ảnh mới
     *
     * Khi update có image mới:
     * - Xóa ảnh cũ (gọi removeImage helper)
     * - Store ảnh mới
     * - Lưu path mới vào data
     */
    public function test_updateArticle_replaces_old_image_with_new_one(): void
    {
        // Arrange
        Storage::fake('public');

        // Article hiện tại có ảnh cũ
        $existingArticle = $this->getMockBuilder(Article::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['update', 'tags'])
            ->getMock();
        $existingArticle->image = 'article/old-image.jpg';

        $this->articleRepo
            ->method('findBySlug')
            ->willReturn($existingArticle);

        $newImage = UploadedFile::fake()->image('new-article.jpg');

        // Capture data được truyền vào update()
        $capturedData = null;
        $existingArticle
            ->expects($this->once())
            ->method('update')
            ->with($this->callback(function (array $data) use (&$capturedData) {
                $capturedData = $data;
                // image phải là string path mới
                return is_string($data['image']) && str_starts_with($data['image'], 'article/');
            }))
            ->willReturn(true);

        $mockTagsRelation = $this->createMock(\Illuminate\Database\Eloquent\Relations\BelongsToMany::class);
        $existingArticle->method('tags')->willReturn($mockTagsRelation);

        // Act
        $result = $this->service->updateArticle('test-article', [
            'title' => 'Updated Title',
            'image' => $newImage,
        ]);

        // Assert: File mới được lưu
        Storage::disk('public')->assertExists($capturedData['image']);
    }

    /**
     * TEST 12: updateArticle() không thay đổi image khi không có image mới
     */
    public function test_updateArticle_keeps_existing_image_when_no_new_image(): void
    {
        // Arrange
        $existingArticle = $this->getMockBuilder(Article::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['update', 'tags'])
            ->getMock();
        $existingArticle->image = 'article/existing-image.jpg';

        $this->articleRepo
            ->method('findBySlug')
            ->willReturn($existingArticle);

        $existingArticle
            ->expects($this->once())
            ->method('update')
            ->with($this->callback(function (array $data) {
                // Không có 'image' key trong data update
                return ! isset($data['image']);
            }))
            ->willReturn(true);

        $mockTagsRelation = $this->createMock(\Illuminate\Database\Eloquent\Relations\BelongsToMany::class);
        $existingArticle->method('tags')->willReturn($mockTagsRelation);

        // Act
        $this->service->updateArticle('test-article', [
            'title' => 'Updated Title Only',
            // Không có 'image'
        ]);
    }

    /**
     * TEST 13: updateArticle() sync tags khi có tags mới
     */
    public function test_updateArticle_syncs_new_tags(): void
    {
        // Arrange
        $tag1 = new Tags(['id' => 10, 'name' => 'vue']);
        $tag2 = new Tags(['id' => 11, 'name' => 'react']);

        $this->tagRepo
            ->expects($this->exactly(2))
            ->method('firstOrCreate')
            ->willReturnOnConsecutiveCalls($tag1, $tag2);

        $existingArticle = $this->getMockBuilder(Article::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['update', 'tags'])
            ->getMock();

        $this->articleRepo
            ->method('findBySlug')
            ->willReturn($existingArticle);

        $existingArticle->method('update')->willReturn(true);

        $mockTagsRelation = $this->createMock(\Illuminate\Database\Eloquent\Relations\BelongsToMany::class);
        $mockTagsRelation
            ->expects($this->once())
            ->method('sync')
            ->with([10, 11]);

        $existingArticle->method('tags')->willReturn($mockTagsRelation);

        // Act
        $this->service->updateArticle('test-article', [
            'title' => 'Updated',
            'tags' => 'vue,react',
        ]);
    }

    // =========================================================================
    // PHẦN 5: deleteRole() — tên method không khớp domain
    // =========================================================================

    /**
     * TEST 14: deleteRole() delegate sang repository
     *
     * LƯU Ý: Method tên "deleteRole" nhưng thực ra xóa Article
     * → Đây là code smell (naming không nhất quán)
     * → Nên đổi tên thành deleteArticle()
     */
    public function test_deleteRole_delegates_to_repository(): void
    {
        // Arrange
        $this->articleRepo
            ->expects($this->once())
            ->method('delete')
            ->with(123)
            ->willReturn(true);

        // Act
        $result = $this->service->deleteRole(123);

        // Assert
        $this->assertTrue($result);
    }

    // =========================================================================
    // PHẦN 6: getLastestArticles()
    // =========================================================================

    /**
     * TEST 15: getLastestArticles() trả về collection với default limit
     */
    public function test_getLastestArticles_returns_collection_with_default_limit(): void
    {
        // Arrange
        $articles = new Collection([
            new Article(['title' => 'Article 1']),
            new Article(['title' => 'Article 2']),
        ]);

        $this->articleRepo
            ->expects($this->once())
            ->method('getLastestArticles')
            ->with(10) // Default limit
            ->willReturn($articles);

        // Act
        $result = $this->service->getLastestArticles();

        // Assert
        $this->assertInstanceOf(Collection::class, $result);
        $this->assertCount(2, $result);
    }

    /**
     * TEST 16: getLastestArticles() truyền custom limit
     */
    public function test_getLastestArticles_passes_custom_limit_to_repository(): void
    {
        // Arrange
        $this->articleRepo
            ->expects($this->once())
            ->method('getLastestArticles')
            ->with(5) // Custom limit
            ->willReturn(new Collection());

        // Act
        $this->service->getLastestArticles(5);
    }

    // =========================================================================
    // PHẦN 7: Document các vấn đề trong code hiện tại
    // =========================================================================

    /**
     * TEST 17: getAllPermissions() sẽ crash vì $permissionRepo không được inject
     *
     * Đây là test để DOCUMENT vấn đề, không phải test behavior đúng.
     * Khi chạy test này → expect exception → confirm bug tồn tại.
     *
     * FIX: Thêm PermissionRepositoryInterface vào constructor
     * hoặc xóa method này khỏi ArticleService (không thuộc domain)
     */
    public function test_getAllPermissions_throws_error_because_permissionRepo_not_injected(): void
    {
        // Assert: Expect error vì $this->permissionRepo không tồn tại
        $this->expectException(\Error::class);

        // Act: Gọi method → crash
        $this->service->getAllPermissions();
    }

    /**
     * TEST 18: getPermissionByRole() sẽ crash vì $permissionRepo không được inject
     *
     * Tương tự getAllPermissions() — cùng vấn đề
     */
    public function test_getPermissionByRole_throws_error_because_permissionRepo_not_injected(): void
    {
        $this->expectException(\Error::class);

        $this->service->getPermissionByRole([1, 2]);
    }
}
