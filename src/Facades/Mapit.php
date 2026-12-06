<?php

namespace Abdullahdheir\Mapit\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \Abdullahdheir\Mapit\Mapit
 */
class Mapit extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Abdullahdheir\Mapit\Mapit::class;
    }
}
