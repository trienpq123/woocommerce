<?php

namespace App\Contracts\Ai;

interface Embedder
{
    /** Tên mô hình; lưu cùng vector để đổi mô hình thì tự lập chỉ mục lại. */
    public function model(): string;

    /**
     * @param  list<string>  $texts
     * @return list<list<float>> mỗi văn bản một vector, cùng thứ tự đầu vào
     */
    public function embed(array $texts): array;
}
