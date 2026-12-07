<?php

namespace App\Services;

class Alpha
{
    public function run(): void
    {
        (new Beta)->run();
    }
}
