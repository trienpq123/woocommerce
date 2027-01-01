<?php

namespace App\Helpers {

    class BreadcrumbHelper
    {
        const SESSION_KEY = 'breadcrumbs';

        public static function add($title, $url, $icon = '')
        {
            if (is_array($title)) {
                foreach ($title as $key => $value) {
                    self::add($value, $url[$key], $icon[$key] ?? '');
                }
            } else {
                $breadcrumbs = session(self::SESSION_KEY, []);
                $breadcrumbs[] = [
                    'title' => $title,
                    'url' => $url,
                    'icon' => $icon,
                ];
                session([self::SESSION_KEY => $breadcrumbs]);
            }
        }

        public static function render()
        {
            $breadcrumbs = session(self::SESSION_KEY, []);
            $output = '<ol class="breadcrumb">';

            $output .= '<li class="breadcrumb-item active" aria-current="page">Dashboard</li>';
            if (! empty($breadcrumbs)) {
                foreach ($breadcrumbs as $key => $breadcrumb) {
                    $output .= '<li class="breadcrumb-item'.($key == 0 ? ' active' : '').'"';
                    if ($key == 0) {
                        $output .= ' aria-current="page">'.$breadcrumb['title'].'</li>';
                    } else {
                        $output .= '><a href="'.$breadcrumb['url'].'">'.$breadcrumb['title'].'</a></li>';
                    }
                }
            }
            $output .= '</ol>';

            return $output;
        }

        public static function reset()
        {
            session()->forget(self::SESSION_KEY);
        }
    }
}

namespace {
    use App\Helpers\BreadcrumbHelper;

    if (! function_exists('breadcrumb_add')) {
        /**
         * Thêm breadcrumb.
         *
         * @param  string  $title
         * @param  string|null  $url
         * @param  string  $icon
         * @return void
         */
        function breadcrumb_add($title, $url = null, $icon = '')
        {
            BreadcrumbHelper::add($title, $url, $icon);
        }
    }

    if (! function_exists('breadcrumb_render')) {
        /**
         * Render danh sách breadcrumb thành HTML.
         *
         * @return string
         */
        function breadcrumb_render()
        {
            return BreadcrumbHelper::render();
        }
    }

    if (! function_exists('breadcrumb_clear')) {
        /**
         * Xoá toàn bộ breadcrumb.
         *
         * @return void
         */
        function breadcrumb_clear()
        {
            BreadcrumbHelper::reset();
        }
    }
}
