<?php

namespace App\Providers;

use App\Contracts\Auditor;
use App\Contracts\Clock;
use App\Contracts\Exporter;
use App\Contracts\Mailer;
use App\Contracts\Notifier;
use App\Contracts\Searcher;
use App\Http\Controllers\OrderController;
use App\Services\CsvExporter;
use App\Services\DbSearcher;
use App\Services\FakeSearcher;
use App\Services\FileAuditor;
use App\Services\SmtpMailer;
use App\Services\SystemClock;
use Illuminate\Support\ServiceProvider;
use Vendor\Package\Push;

class AppServiceProvider extends ServiceProvider
{
    public array $singletons = [
        Clock::class => SystemClock::class,
    ];

    public function register(): void
    {
        $this->app->bind(Mailer::class, SmtpMailer::class);

        $this->app->bind(Searcher::class, DbSearcher::class);
        if ($this->app->runningUnitTests()) {
            $this->app->bind(Searcher::class, FakeSearcher::class);
        }

        $this->app->singleton(Auditor::class, fn ($app) => new FileAuditor);

        $this->app->bind(Exporter::class, config('export.driver'));
        $this->app->when(OrderController::class)->needs(Exporter::class)->give(CsvExporter::class);

        $this->app->bind(Notifier::class, Push::class);
    }
}
