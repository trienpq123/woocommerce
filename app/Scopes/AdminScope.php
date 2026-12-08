<?php

namespace App\Scopes;

use App\Enums\RoleStatus;
use Illuminate\Database\Eloquent\Builder;

/**
 * Restrict a model on the shared `users` table to back-office accounts
 * (role admin or staff). Used by the `admin` auth guard provider so that
 * customers can never be resolved as an admin, neither on login nor when
 * the session is restored.
 */
trait AdminScope
{
    /**
     * Roles allowed to authenticate through the admin guard.
     *
     * @return list<string>
     */
    public static function backOfficeRoles(): array
    {
        return [RoleStatus::ADMIN->value, RoleStatus::STAFF->value];
    }

    /**
     * Local scope: only back-office accounts.
     */
    public function scopeAdmin(Builder $builder): void
    {
        $builder->whereIn($builder->getModel()->qualifyColumn('role'), static::backOfficeRoles());
    }

    /**
     * Register the global scope.
     */
    protected static function bootAdminScope(): void
    {
        static::addGlobalScope('admin', function (Builder $builder) {
            $builder->whereIn($builder->getModel()->qualifyColumn('role'), static::backOfficeRoles());
        });
    }

    /**
     * Whether this account has a back-office role.
     */
    public function isBackOffice(): bool
    {
        $role = $this->role instanceof RoleStatus ? $this->role->value : $this->role;

        return in_array($role, static::backOfficeRoles(), true);
    }
}
