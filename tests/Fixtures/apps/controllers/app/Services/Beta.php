<?php

namespace App\Services;

class Beta
{
    public function run(): void
    {
        (new Alpha)->run();
        (new Gamma)->run();
    }
}
