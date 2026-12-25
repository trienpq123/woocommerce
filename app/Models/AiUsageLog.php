<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Nhật ký chi phí. Cố ý KHÔNG lưu nội dung câu hỏi/trả lời hay thông tin người dùng. */
class AiUsageLog extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['created_at' => 'datetime'];
}
