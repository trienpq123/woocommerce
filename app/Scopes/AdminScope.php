<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;

trait AdminScope
{
    /**
     * Apply the admin scope to a given Eloquent query builder.
     *
     * @return void
     */
    public function scopeAdmin(Builder $builder)
    {
        $builder->where('role', 'admin');
    }

    /**
     * Boot the admin scope trait for a model.
     *
     * @return void
     */
    protected static function bootAdminScope()
    {
        static::addGlobalScope('admin', function (Builder $builder) {
            $builder->where('role', 'admin');
        });
    }
}
