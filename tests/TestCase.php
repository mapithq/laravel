<?php

namespace AbdullahDheir\Mapit\Tests;

use AbdullahDheir\Mapit\MapitServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function getPackageProviders($app)
    {
        return [
            MapitServiceProvider::class,
        ];
    }
}
