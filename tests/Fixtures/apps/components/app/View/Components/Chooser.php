<?php

namespace App\View\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\View\Component;

class Chooser extends Component
{
    public function render()
    {
        return view($this->template);
    }
}
