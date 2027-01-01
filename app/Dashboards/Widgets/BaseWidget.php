<?php

namespace App\Dashboards\Widgets;

use Illuminate\Contracts\Auth\Authenticatable;

abstract class BaseWidget implements WidgetInterface
{
    /**
     * Authorize user can view the widget or not
     *
     * If $roles is empty, all authenticated user can view the widget
     * Otherwise, only users have one of given roles can view the widget
     *
     * @param  Authenticatable  $user
     * @param  string[]  $roles
     * @return bool
     */
    // public function authorize(Authenticatable $user, array $roles = []): bool
    // {
    //     // nếu roles rỗng tức mọi authenticated user đều được xem
    //     if (empty($roles)) return true;

    //     foreach ($roles as $role) {
    //         if ($user->hasRole($role)) {
    //             return true;
    //         }
    //     }
    //     return false;
    // }
}
