<?php

namespace App\Services;

use App\Contracts\RefundingGateway;

class CardGateway implements RefundingGateway
{
    public function charge(): void
    {
        \Illuminate\Support\Facades\Http::post('https://pay.example.com/charge');
    }

    public function refund(): void
    {
    }
}
