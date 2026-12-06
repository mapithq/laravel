<?php

namespace AbdullahDheir\Mapit;

use AbdullahDheir\Mapit\Commands\ScanCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class MapitServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        // Zero-config by design: no config file, migrations or views are published.
        $package
            ->name('mapit')
            ->hasCommand(ScanCommand::class);
    }
}
