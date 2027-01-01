<?php

// function remove image

use Illuminate\Support\Facades\Storage as FacadesStorage;

if (! function_exists('uploadFiles')) {
    function uploadFiles(array $files, string $folder)
    {
        $paths = [];
        foreach ($files as $file) {
            // save in storage
            $path = $file->store($folder, 'public');
            $paths[] = $path;
        }

        return $paths;
    }
}

if (! function_exists('removeImage')) {
    function removeImage($image)
    {
        if (file_exists($image)) {
            unlink($image);
        }
    }
}

if (! function_exists('getImageUrl')) {
    function getImageUrl($image = '')
    {
        // Kiểm tra nếu hình ảnh là URL bên ngoài (bắt đầu với http hoặc https)
        if (filter_var($image, FILTER_VALIDATE_URL)) {
            return $image;
        }

        if ($image === null || $image === '' || (config('filesystems.disks.public.driver') !== 's3' && ! FacadesStorage::disk('public')->exists($image))) {
            return asset('images/no-image.png');
        }

        return FacadesStorage::disk('public')->url($image);
    }
}

if (! function_exists('formatPrice')) {
    function formatPrice($price): string
    {
        return number_format($price, 0, '.', '');
    }
}

// API
if (! function_exists('apiResponse')) {
    function apiResponse($data, $message = 'success', $status = 200)
    {
        return response()->json([
            'status' => $status,
            'message' => $message,
            'data' => $data,
        ], $status);
    }
}
