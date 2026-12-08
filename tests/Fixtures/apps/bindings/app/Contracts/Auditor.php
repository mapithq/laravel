<?php

namespace App\Contracts;

interface Auditor
{
    public function record(): void;
}
