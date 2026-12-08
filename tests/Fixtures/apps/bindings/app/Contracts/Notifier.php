<?php

namespace App\Contracts;

interface Notifier
{
    public function ping(): void;
}
