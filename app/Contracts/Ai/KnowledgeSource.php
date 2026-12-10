<?php

namespace App\Contracts\Ai;

use App\Services\Ai\Data\Document;

/** Nguồn dữ liệu có thể đưa vào chỉ mục. Mỗi tính năng RAG chỉ cần một class như vậy. */
interface KnowledgeSource
{
    public function collection(): string;

    /** @return iterable<Document> toàn bộ tài liệu hiện có (dùng khi lập chỉ mục lại) */
    public function documents(): iterable;

    /** @return iterable<Document> tài liệu của một bản ghi; rỗng nếu bản ghi đã bị xóa hoặc không còn công khai */
    public function documentsFor(string $sourceId): iterable;
}
