<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Các locale được hỗ trợ từ config
     */
    protected array $supportedLocales;

    /**
     * Locale mặc định từ config
     */
    protected string $defaultLocale;

    /**
     * Khởi tạo middleware
     */
    public function __construct()
    {
        $this->defaultLocale = Config::get('app.locale');
        $this->supportedLocales = Config::get('app.supported_locales', [$this->defaultLocale]);
    }

    /**
     * Xử lý request đến
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Thử lấy locale từ các nguồn theo thứ tự ưu tiên
        $locale = $this->getLocaleFromSources($request);

        // Kiểm tra và set locale hợp lệ
        $locale = $this->setValidLocale($locale);

        // Lưu locale vào session để dùng cho các request sau
        if ($locale !== Session::get('locale')) {
            Session::put('locale', $locale);
        }

        return $next($request);
    }

    /**
     * Lấy locale từ các nguồn theo thứ tự ưu tiên:
     * 1. URL parameter
     * 2. Session
     * 3. Browser preference
     * 4. Default locale
     */
    protected function getLocaleFromSources(Request $request): string
    {
        // 1. Thử lấy từ URL parameter
        $locale = $request->segment(2);
        if ($this->isValidLocale($locale)) {
            return $locale;
        }

        // 2. Thử lấy từ session
        $locale = Session::get('locale');
        if ($this->isValidLocale($locale)) {
            return $locale;
        }

        // 4. Fallback về locale mặc định
        return $this->defaultLocale;
    }

    /**
     * Kiểm tra locale có được hỗ trợ không
     */
    protected function isValidLocale(?string $locale): bool
    {
        return $locale && array_key_exists($locale, $this->supportedLocales);
    }

    /**
     * Set locale hợp lệ cho ứng dụng
     */
    protected function setValidLocale(string $locale): string
    {
        // Nếu locale không hợp lệ thì dùng locale mặc định
        if (! $this->isValidLocale($locale)) {
            $locale = $this->defaultLocale;
        }

        // Set locale cho ứng dụng
        App::setLocale($locale);

        return $locale;
    }
}
