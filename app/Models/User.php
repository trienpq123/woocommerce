<?php

namespace App\Models;

use App\Enums\AdminStatus;
use App\Notifications\VerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected $fillable = [
        'email',
        'password',
        'role',
        'first_name',
        'last_name',
        'email',
        'phone',
        'address',
        'status',
        'slug',
        'failed_attempts',
        'last_login_at',
        'last_login_ip',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'deleted_at',
        'session_token',
        'google2fa_secret',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed',
        'two_factor_enabled',
        'failed_attempts',
        'last_login_ip',
        'google_id',
        'facebook_id',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'session_token' => 'string',
            'deleted_at' => 'datetime',
            'status' => AdminStatus::class,
        ];
    }

    public function getKeyPlainText(): string
    {
        // create key verify api scrum
        return $this->createToken('auth-token-'.$this->id, ['access:api'])->plainTextToken;
    }

    // attribute name
    public function getNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function articles()
    {
        return $this->hasMany(Article::class, 'author_id');
    }

    public function addresses()
    {
        return $this->hasMany(\App\Models\UserAddress::class)->orderByDesc('is_default');
    }

    // Custom Verify Email
    public function sendEmailVerificationNotification()
    {
        $this->notify(new VerifyEmail($this));
    }
}
