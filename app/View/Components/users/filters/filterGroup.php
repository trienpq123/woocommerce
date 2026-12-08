<?php

namespace App\View\Components\users\filters;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class FilterGroup extends Component
{
    protected $filters;

    /**
     * Create a new component instance.
     */
    public function __construct(array $filters)
    {
        $this->filters = $filters;
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.users.filters.filter-group', [
            'filters' => $this->filters,
        ]);
    }
}
