<?php

namespace App\Services;

class Gamma
{
    public function run(): void
    {
        (new Delta)->run();
    }
}
