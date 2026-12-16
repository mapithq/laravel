<?php

namespace App\Livewire;

use App\Models\OrderNote;
use Livewire\Component;

class OrderNotes extends Component
{
    public string $body = '';

    public function addNote(): void
    {
        OrderNote::create(['body' => $this->body]);
    }

    public function save(): void
    {
        OrderNote::query()->update(['body' => $this->body]);
    }

    public function render()
    {
        return view('livewire.order-notes');
    }
}
