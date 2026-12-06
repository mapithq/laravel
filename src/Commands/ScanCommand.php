<?php

namespace AbdullahDheir\Mapit\Commands;

use Illuminate\Console\Command;

class ScanCommand extends Command
{
    /** @var string */
    protected $signature = 'mapit:scan
        {--json : Write only the graph JSON}
        {--open : Open the HTML viewer after scanning}';

    /** @var string */
    protected $description = 'Statically analyze this Laravel app and build its living map';

    public function handle(): int
    {
        $this->components->warn('mapit:scan is not implemented yet.');

        return self::SUCCESS;
    }
}
