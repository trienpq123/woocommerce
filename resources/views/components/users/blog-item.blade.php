@foreach ($articles as $article)
    <article data-category="{{ $article?->topic?->slug ?? 'all' }}" class="brand-blog-card blog-item">
        <a href="{{ route('blog.detail', [$article->topic->slug, $article->slug]) }}">
            <img src="{{ asset($article->image) }}" alt="{{ $article->title }}" class="brand-blog-card__image w-full"
                onerror="this.onerror=null;this.src='data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 640 400%22><rect width=%22640%22 height=%22400%22 rx=%2232%22 fill=%22%23ecfeff%22/><text x=%22320%22 y=%22220%22 text-anchor=%22middle%22 font-size=%2264%22 font-family=%22Arial%22 fill=%22%230f766e%22>NEWS</text></svg>';">
            <div class="brand-blog-card__body">
                <span class="brand-blog-card__tag">{{ $article?->topic?->title ?? 'Tin cong nghe' }}</span>
                <h3 class="brand-blog-card__title">{{ $article->title }}</h3>
                <p class="brand-blog-card__excerpt">{{ Str::limit(strip_tags($article->content), 120) }}</p>
                <span class="brand-blog-card__link">Đọc thêm <i class="fas fa-arrow-right ml-1"></i></span>
            </div>
        </a>
    </article>
@endforeach
