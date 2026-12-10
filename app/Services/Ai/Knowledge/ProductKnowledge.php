<?php

namespace App\Services\Ai\Knowledge;

use App\Contracts\Ai\KnowledgeSource;
use App\Enums\ProductStatus;
use App\Models\Product;
use App\Services\Ai\Data\Document;

/** Nguồn tri thức mẫu: sản phẩm đã đăng bán. Các nguồn khác (bài viết, chính sách) viết tương tự. */
class ProductKnowledge implements KnowledgeSource
{
    public function collection(): string
    {
        return 'products';
    }

    public function documents(): iterable
    {
        $query = Product::query()
            ->where('status', ProductStatus::PUBLISHED->value)
            ->with(['category', 'attributeValues.attribute']);

        foreach ($query->lazyById(200) as $product) {
            yield $this->toDocument($product);
        }
    }

    public function documentsFor(string $sourceId): iterable
    {
        $product = Product::with(['category', 'attributeValues.attribute'])->find($sourceId);

        if ($product && $product->status === ProductStatus::PUBLISHED) {
            yield $this->toDocument($product);
        }
    }

    private function toDocument(Product $product): Document
    {
        $specs = $product->attributeValues
            ->groupBy(fn ($v) => $v->attribute?->name ?? 'Khác')
            ->map(fn ($values, $name) => $name.': '.$values->pluck('name')->implode(', '))
            ->implode("\n");

        $price = (float) $product->price;
        $sale = (float) ($product->sale_price ?? 0);
        $current = ($sale > 0 && $sale < $price) ? $sale : $price;

        $description = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $product->description), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');

        $content = implode("\n", array_filter([
            'Sản phẩm: '.$product->title,
            $product->category ? 'Danh mục: '.$product->category->name : null,
            'Giá hiện tại: '.number_format($current, 0, ',', '.').'đ',
            $specs !== '' ? "Thông số:\n".$specs : null,
            $description !== '' ? 'Mô tả: '.mb_substr($description, 0, 1500) : null,
        ]));

        return new Document($this->collection(), (string) $product->id, $content, [
            'title' => $product->title,
            'slug' => $product->slug,
            'price' => $current,
            'category_id' => $product->category_id,
        ]);
    }
}
