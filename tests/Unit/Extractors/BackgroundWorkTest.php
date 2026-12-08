<?php

use AbdullahDheir\Mapit\Extractors\EventExtractor;
use AbdullahDheir\Mapit\Extractors\JobExtractor;
use AbdullahDheir\Mapit\Extractors\NotificationExtractor;
use AbdullahDheir\Mapit\Extractors\ScheduleExtractor;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use AbdullahDheir\Mapit\Tests\Support\ExpectedGraph;

const EVENTS_FIXTURE = __DIR__.'/../../Fixtures/apps/events';

function scanBackground(): Graph
{
    $graph = new Graph;
    $files = ProjectFiles::for(EVENTS_FIXTURE);
    foreach ([new EventExtractor, new JobExtractor, new NotificationExtractor, new ScheduleExtractor] as $extractor) {
        $extractor->extract($files, $graph);
    }

    return $graph;
}

/** @return array<string, mixed> */
function backgroundMeta(string $id): array
{
    return scanBackground()->node($id)->meta;
}

it('matches the expected nodes', function (string $type) {
    $expected = ExpectedGraph::fromFile(EVENTS_FIXTURE.'/EXPECTED.md');
    $graph = scanBackground();
    $report = ExpectedGraph::diff($type, $expected->nodeIds($type), ExpectedGraph::actualNodeIds($graph, $type))
        .$expected->locationReport($graph, $type);

    expect($report)->toBe('', "\n".$report);
})->with(['event', 'listener', 'job', 'notification', 'mailable', 'command', 'scheduler']);

it('matches the expected edges', function (string $type) {
    $expected = ExpectedGraph::fromFile(EVENTS_FIXTURE.'/EXPECTED.md');
    $report = ExpectedGraph::diff($type, $expected->edgeIds($type), ExpectedGraph::actualEdgeIds(scanBackground(), $type));

    expect($report)->toBe('', "\n".$report);
})->with(['listens', 'dispatches', 'calls', 'writes', 'reads', 'schedules']);

it('says how each listener was found and which method handles', function () {
    $found = [];
    foreach (scanBackground()->edges() as $edge) {
        if ($edge->type->value === 'listens') {
            $found[class_basename($edge->from).'>'.class_basename($edge->to)] = [$edge->meta['via'], $edge->meta['method'] ?? null];
        }
    }

    expect($found['SendInvoice>OrderPlaced'])->toBe(['registered', 'handle'])
        ->and($found['AuditLog>OrderPlaced'])->toBe(['registered', 'record'])
        ->and($found['Stats>OrderPlaced'])->toBe(['registered', 'count'])
        ->and($found['Welcomer>UserRegistered'])->toBe(['Event::listen', 'handle'])
        ->and($found['ShippingHandlers>OrderShipped'])->toBe(['type-hint', 'handleShipped'])
        ->and($found['GreetUser>UserRegistered'])->toBe(['type-hint', '__invoke']);
});

it('records queueing, broadcasting and channels', function () {
    expect(backgroundMeta('listener:App\Listeners\SendInvoice'))->toEqual(['queued' => true, 'queue' => 'mail'])
        ->and(backgroundMeta('listener:App\Listeners\Stats'))->toBe([])
        ->and(backgroundMeta('job:App\Jobs\ProcessOrder'))->toEqual(['queued' => true, 'queue' => 'orders'])
        ->and(backgroundMeta('job:App\Jobs\SyncUsers'))->toBe([])
        ->and(backgroundMeta('event:App\Events\OrderShipped'))->toBe(['broadcasts' => true])
        ->and(backgroundMeta('notification:App\Notifications\InvoicePaid'))->toEqual(['queued' => true, 'queue' => 'notifications', 'channels' => ['App\Notifications\Channels\SmsChannel', 'database', 'mail']])
        ->and(backgroundMeta('notification:App\Notifications\SystemAlert'))->toBe(['channels' => [], 'channels_partial' => true])
        ->and(backgroundMeta('mailable:App\Mail\WelcomeMail'))->toEqual(['queued' => true]);
});

it('lists every scheduled task with its frequency', function () {
    $tasks = array_map(
        fn (array $t): string => "{$t['target']} {$t['frequency']}",
        backgroundMeta('scheduler:schedule')['tasks'],
    );

    expect($tasks)->toBe([
        'command:reports:send weeklyOn',
        'job:App\Jobs\SyncUsers dailyAt',
        'exec ?',
        'command:queue:prune-batches daily',
        'command:orders:prune daily',
        'job:App\Jobs\ProcessOrder everyFiveMinutes',
        'closure hourly',
        'command:horizon:snapshot cron:*/5 * * * *',
    ]);
});
