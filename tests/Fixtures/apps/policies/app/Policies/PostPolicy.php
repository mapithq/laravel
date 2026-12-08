<?php

namespace App\Policies;

class PostPolicy extends BasePolicy
{
    public function __construct() {}

    public function update(): bool
    {
        return $this->owns();
    }

    private function owns(): bool
    {
        return true;
    }

    public static function make(): self
    {
        return new self;
    }
}
