<?php

namespace App\Widgets;

use Livewire\Component;

class OrderHistory extends Component
{
    public function reload(): void {}

    public function render()
    {
        return view('livewire.order-history');
    }
}
