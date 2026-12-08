<?php

namespace App\Services\Users;

use App\Enums\MenuItemLayout;
use App\Enums\MenuItemTypes;
use App\Enums\MenuLocation;
use App\Models\Article;
use App\Models\Category;
use App\Models\Product;
use App\Models\MenuItem;
use App\Repositories\Contracts\MenusRepositoryInterface;
use Illuminate\Support\Collection;

class MenuService
{
    public function __construct(
        private readonly MenusRepositoryInterface $menusRepository,
    ) {}

    public function getMenusByLocation(int|MenuLocation $location): array
    {
        $locationValue = $location instanceof MenuLocation ? $location->value : $location;
        $menu = $this->menusRepository->getMenusByLocation($locationValue);

        if (! $menu) {
            return [];
        }

        $items = $menu->menuItems
            ->where('status', true)
            ->values();

        return $this->buildTree($items);
    }

    private function buildTree(Collection $items, int $parentId = 0): array
    {
        return $items
            ->filter(function (MenuItem $item) use ($parentId) {
                return (int) ($item->parent_id ?? 0) === $parentId;
            })
            ->sortBy(['order', 'id'])
            ->values()
            ->map(function (MenuItem $item) use ($items) {
                $children = $this->buildTree($items, (int) $item->id);
                $layout = $item->layout instanceof MenuItemLayout
                    ? $item->layout
                    : MenuItemLayout::tryFrom((int) $item->layout) ?? MenuItemLayout::DEFAULT;
                $type = $item->type instanceof MenuItemTypes
                    ? $item->type
                    : MenuItemTypes::tryFrom((string) $item->type) ?? MenuItemTypes::CUSTOM;

                return [
                    'id' => (int) $item->id,
                    'label' => $item->label,
                    'url' => $this->resolveUrl($item),
                    'target' => $item->target ?: '_self',
                    'icon' => $item->icon,
                    'layout' => $layout->label(),
                    'layout_value' => $layout->value,
                    'type' => $type->value,
                    'children' => $children,
                    'has_children' => ! empty($children),
                    'is_megamenu' => $layout === MenuItemLayout::MEGAMENU,
                    'is_dropdown' => $layout === MenuItemLayout::DROPDOWN,
                ];
            })
            ->all();
    }

    private function resolveUrl(MenuItem $item): string
    {
        $type = $item->type instanceof MenuItemTypes
            ? $item->type
            : MenuItemTypes::tryFrom((string) $item->type) ?? MenuItemTypes::CUSTOM;
        $hasReference = (int) $item->referenced_id > 0 && $type !== MenuItemTypes::CUSTOM;

        if ($hasReference) {
            return match ($type) {
                MenuItemTypes::CATEGORY => $this->resolveCategoryUrl((int) $item->referenced_id),
                MenuItemTypes::PRODUCT => $this->resolveProductUrl((int) $item->referenced_id),
                MenuItemTypes::POST => $this->resolvePostUrl((int) $item->referenced_id),
                default => ! empty($item->link) ? $item->link : '#',
            };
        }

        if (! empty($item->link)) {
            return $item->link;
        }

        return match ($type) {
            MenuItemTypes::CATEGORY => $this->resolveCategoryUrl($item->referenced_id),
            MenuItemTypes::PRODUCT => $this->resolveProductUrl($item->referenced_id),
            MenuItemTypes::POST => $this->resolvePostUrl($item->referenced_id),
            default => '#',
        };
    }

    private function resolveCategoryUrl(int $categoryId): string
    {
        $category = Category::find($categoryId);

        return $category ? route('category', $category->slug) : '#';
    }

    private function resolveProductUrl(int $productId): string
    {
        $product = Product::find($productId);

        return $product ? route('product.detail', $product->slug) : '#';
    }

    private function resolvePostUrl(int $postId): string
    {
        $article = Article::with('topic')->find($postId);

        if (! $article || ! $article->topic) {
            return '#';
        }

        return route('blog.detail', [
            'topic' => $article->topic->slug,
            'slug' => $article->slug,
        ]);
    }
}
