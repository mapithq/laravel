<?php

namespace App\Http\Livewire;

use Livewire\Component;

class OrderSearch extends Component
{
    public string $term = '';

    public function search(): void {}

    public function render()
    {
        return view('livewire.order-search');
    }
}
