<?php

namespace App\Models;

use App\Models\Traits\TwoFactorAuthenticatable;
use App\Scopes\AdminScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;

class Admin extends Authenticatable
{
    use AdminScope, HasFactory, HasRoles, TwoFactorAuthenticatable;

    /**
     * Spatie roles/permissions for back-office accounts live on the `admin` guard.
     */
    protected $guard_name = 'admin';

    protected $table = 'users';

    protected $primaryKey = 'id';

    protected $fillable = [
        'email',
        'password',
        'role',
        'first_name',
        'last_name',
        'phone',
        'address',
        'status',
        'slug',
        'failed_attempts',
        'last_login_at',
        'last_login_ip',
        'session_token',
    ];

    protected $hidden = [
        'uuid',
        'password',
        'remember_token',
        'session_token',
        'google2fa_secret',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'failed_attempts',
        'last_login_ip',
    ];

    public function getNameAttribute()
    {
        return "{$this->first_name} {$this->last_name}";
    }

    /**
     * Admin and User share the `users` table. Store polymorphic keys (Spatie
     * model_has_roles / model_has_permissions) under the User class so roles
     * assigned from the user management screen (App\Models\User) are the same
     * rows the admin guard reads, and vice versa.
     */
    public function getMorphClass()
    {
        return (new User)->getMorphClass();
    }
}
