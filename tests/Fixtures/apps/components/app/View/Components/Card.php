<?php

namespace App\View\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\View\Component;

class Card extends Component
{
    public function render()
    {
        return <<<'BLADE'
            <a href="{{ route('cards') }}">All cards</a>
            BLADE;
    }
}
