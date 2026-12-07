<?php

namespace App\Services;

interface Gateway
{
    public function push(object $post): void;
}
