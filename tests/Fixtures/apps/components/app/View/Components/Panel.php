<?php

namespace App\View\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\View\Component;

class Panel extends Component
{
    public function render()
    {
        if ($this->compact) {
            return view('widgets.compact');
        }

        return view('widgets.full');
    }
}
