<?php

namespace App\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\Component;

class table extends Component
{
    protected $columns;

    protected $rows;

    /**
     * Create a new component instance.
     */
    public function __construct(LengthAwarePaginator $rows, array $columns)
    {
        $this->rows = $rows;
        $this->columns = $columns;
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.table', [
            'rows' => $this->rows,
            'columns' => $this->columns,
        ]);
    }
}
