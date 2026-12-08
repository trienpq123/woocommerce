<?php

namespace App\Models;

use App\Models\Traits\TwoFactorAuthenticatable;
use App\Scopes\AdminScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Models\Role;

class Admin extends Authenticatable
{
    use AdminScope, HasFactory, TwoFactorAuthenticatable;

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

    public function roles()
    {
        return $this->belongsTo(Role::class);
    }
}
