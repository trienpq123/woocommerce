<?php

namespace App\View\Components\users;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class BlogItem extends Component
{
    /**
     * Create a new component instance.
     */
    public function __construct(public $topic, public $articles)
    {
        $this->topic = $topic;
        $this->articles = $articles;
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.users.blog-item', compact('topic', 'articles'));
    }
}
