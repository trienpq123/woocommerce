<?php

namespace App\Models;

// use App\Scopes\AdminScope;
use App\Models\Traits\TwoFactorAuthenticatable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Hash;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Models\Role;

class Admin extends Authenticatable
{
    use HasFactory, TwoFactorAuthenticatable;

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
    ];

    public function getNameAttribute()
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function scopeAdmin($scope)
    {
        $scope->where('role', 'admin');
    }

    public function passwordAttribute(): Attribute
    {
        return Attribute::make([
            'get' => fn ($value) => $value,
            'set' => fn ($value) => Hash::make($value),
        ]);
    }

    public function roles()
    {
        return $this->belongsTo(Role::class);
    }
}
