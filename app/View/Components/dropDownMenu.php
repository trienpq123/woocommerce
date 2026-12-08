<?php

namespace App\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class dropDownMenu extends Component
{
    public $menu;

    public $label;

    public $class;

    public $level;

    /**
     * Create a new component instance.
     */
    public function __construct(
        array $menu,
        string $label = '',
        string $class = '',
        int $level = 0
    ) {
        $this->menu = $menu;
        $this->label = $label;
        $this->class = $class;
        $this->level = $level;
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.drop-down-menu', [
            'menu' => $this->menu,
            'label' => $this->label,
            'class' => $this->class,
            'level' => $this->level,
        ]);
    }
}
