<?php

namespace App\View\Components;

use Closure;
use Illuminate\View\Component;
use Illuminate\Contracts\View\View;

class Breadcrumb extends Component
{
    public $title;
    public $links;

    public function __construct($title = null, $links = [])
    {
        $this->title = $title;
        $this->links = $links;
    }

    public function render()
    {
        return view('components.breadcrumb');
    }
}