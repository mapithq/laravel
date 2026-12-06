<?php

namespace Abdullahdheir\Mapit\Commands;

use Illuminate\Console\Command;

class MapitCommand extends Command
{
    public $signature = 'mapit';

    public $description = 'My command';

    public function handle(): int
    {
        $this->comment('All done');

        return self::SUCCESS;
    }
}
