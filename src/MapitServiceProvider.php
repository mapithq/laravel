<?php

namespace Abdullahdheir\Mapit;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Abdullahdheir\Mapit\Commands\MapitCommand;

class MapitServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        /*
         * This class is a Package Service Provider
         *
         * More info: https://github.com/spatie/laravel-package-tools
         */
        $package
            ->name('mapit')
            ->hasConfigFile()
            ->hasViews()
            ->hasMigration('create_mapit_table')
            ->hasCommand(MapitCommand::class);
    }
}
