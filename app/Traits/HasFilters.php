<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait HasFilters
{
    public function scopeApplyFilters(Builder $query, array $filters)
    {
        foreach ($filters as $filterName => $filterValue) {
            if ($filterValue === null || $filterValue === '') {
                continue;
            }

            $class = $this->resolveFilterClass($filterName);
            if (! class_exists($class)) {
                continue;
            }

            $class::apply($query, $filterValue);
        }

        return $query;
    }

    public function resolveFilterClass(string $filterName)
    {
        $modelName = class_basename($this);
        // if has _ then remove and update text upper first text
        $filterName = mb_convert_case($filterName, MB_CASE_TITLE, 'UTF-8');
        $filterName = str_replace('_', '', $filterName);
        $class = "App\\Filters\\{$modelName}\\".$filterName.'Filter';

        return $class;
    }
}
