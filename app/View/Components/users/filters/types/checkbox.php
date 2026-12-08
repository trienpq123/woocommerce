<?php

namespace App\View\Components\users\filters\types;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class checkbox extends Component
{
    protected array $data;

    protected string $name;

    protected string $value;

    protected string $label;

    /**
     * Create a new component instance.
     */
    public function __construct(string $name, string $value, string $label)
    {
        $this->name = $name;
        $this->value = $value;
        $this->label = $label;
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.users.filters.types.checkbox', [
            'name' => $this->name,
            'value' => $this->value,
            'label' => $this->label,
        ]);
    }
}
