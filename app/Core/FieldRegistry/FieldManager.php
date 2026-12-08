<?php

namespace App\Core\FieldRegistry;

/**
 * FieldManager — registry cho product spec fields.
 *
 * Mỗi field định nghĩa:
 *   key        => tên kỹ thuật (dùng làm spec_key trong DB)
 *   label      => nhãn hiển thị tiếng Việt
 *   type       => text | textarea | number
 *   crawler_selector => CSS selector trên trang CellphoneS (null = không crawl)
 *   sort_order => thứ tự hiển thị
 */
class FieldManager
{
    private static ?array $fields = null;

    public static function all(): array
    {
        if (self::$fields === null) {
            self::$fields = require __DIR__ . '/Config/fields.php';
        }

        return self::$fields;
    }

    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    /** Trả về chỉ các fields có crawler_selector (dùng cho parser) */
    public static function crawlable(): array
    {
        return array_filter(self::all(), fn ($f) => ! empty($f['crawler_selector']));
    }

    /** Map từ spec_key → label */
    public static function labelFor(string $key): string
    {
        return self::all()[$key]['label'] ?? $key;
    }
}
