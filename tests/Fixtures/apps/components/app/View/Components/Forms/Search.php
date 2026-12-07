<?php

namespace App\View\Components\Forms;

use Illuminate\Support\Facades\Blade;
use Illuminate\View\Component;

class Search extends Component
{
    public function render()
    {
        return Blade::render(<<<'BLADE'
            <form action="{{ route('search') }}">
                <button>Find</button>
            </form>
            BLADE);
    }
}
