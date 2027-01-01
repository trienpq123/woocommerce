<a href="{{ route('category', $category->slug) }}"
    class="brand-category-card">
    <span class="brand-category-card__media">
        <img src="{{ getImageUrl($category->image) }}" alt="{{ $category->name }}"
            onerror="this.onerror=null;this.src='data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 120 120%22><rect width=%22120%22 height=%22120%22 rx=%2228%22 fill=%22%23f0fdfa%22/><text x=%2260%22 y=%2268%22 text-anchor=%22middle%22 font-size=%2232%22 font-family=%22Arial%22 fill=%22%230f766e%22>HHM</text></svg>';">
    </span>
    <span class="brand-category-card__title">{{ $category->name }}</span>
    <span class="brand-category-card__meta">Xem danh mục</span>
    <span class="brand-category-card__arrow"><i class="fas fa-arrow-up-right-from-square"></i></span>
</a>
