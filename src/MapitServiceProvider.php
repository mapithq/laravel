<?php

namespace Mapit;

use Illuminate\Contracts\Foundation\Application;
use Mapit\Commands\DoctorCommand;
use Mapit\Commands\ImpactCommand;
use Mapit\Commands\ScanCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class MapitServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        // Zero-config by design: no config file, migrations or views are published.
        $package
            ->name('mapit')
            ->hasCommands([ScanCommand::class, DoctorCommand::class, ImpactCommand::class]);
    }

    public function packageRegistered(): void
    {
        $this->app->bind(Scanner::class, static fn (Application $app): Scanner => Scanner::forApplication($app));
    }
}
