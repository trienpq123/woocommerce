<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $table = 'setting';

    protected $fillable = ['key', 'value'];

    // Có thể thêm các hàm tiện ích để lấy setting theo key, ví dụ:
    public static function getValue($key, $default = null)
    {
        $setting = static::where('key', $key)->first();

        return $setting ? $setting->value : $default;
    }

    public static function getImageAttribute($value)
    {
        return asset('storage/'.$value) ?? null;
    }
}
