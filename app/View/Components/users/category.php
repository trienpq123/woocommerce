<?php

namespace App\View\Components\users\components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class category extends Component
{
    protected $category;

    /**
     * Create a new component instance.
     */
    public function __construct(Category $category)
    {
        $this->category = $category;
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        dd($this->category);

        return view('components.users.category-item', [
            'category' => $this->category,
        ]);
    }
}
