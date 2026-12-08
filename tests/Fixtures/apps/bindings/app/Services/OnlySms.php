<?php

namespace App\Services;

use App\Contracts\Sms;

class OnlySms implements Sms
{
    public function text(): void
    {
    }
}
