<?php

namespace App\Services;

use App\Contracts\Searcher;

class FakeSearcher implements Searcher
{
    public function find(): void
    {
    }
}
