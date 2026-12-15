<?php

use Illuminate\Filesystem\Filesystem;
use Mapit\Graph\Confidence;
use Mapit\Graph\Edge;
use Mapit\Scanner;

function isolatedShop(string $dir): void
{
    foreach (['resources/views/partials', 'routes'] as $d) {
        mkdir("{$dir}/{$d}", 0777, true);
    }
    file_put_contents("{$dir}/composer.json", '{"require":{"laravel/framework":"^12.0"}}');
    file_put_contents("{$dir}/routes/web.php", "<?php\n");
    file_put_contents("{$dir}/resources/views/partials/badge.blade.php", '<span>Paid</span>');
    file_put_contents("{$dir}/resources/views/orders.blade.php",
        "@includeIsolated('partials.badge', ['status' => \$status])\n@includeIsolated('partials.gone')\n@includeIsolated(\$dynamic)\n");
}

it('reads @includeIsolated as an include and reports a missing view', function () {
    $dir = sys_get_temp_dir().'/mapit-isolated-'.bin2hex(random_bytes(6));
    isolatedShop($dir);

    try {
        $result = Scanner::staticOnly()->scan($dir);
        $edges = collect($result->graph->edges())->keyBy(fn (Edge $e) => $e->id());
        $present = $edges['page:orders|includes|page:partials.badge'];
        $missing = collect($result->metadata['unresolved'] ?? [])->map(fn ($u) => (array) $u)->firstWhere('id', 'page:partials.gone');
    } finally {
        (new Filesystem)->deleteDirectory($dir);
    }

    expect($present->meta['directive'])->toBe('includeIsolated')
        ->and($present->confidence)->toBe(Confidence::Certain)
        ->and($present->meta['conditional'] ?? false)->toBeFalse()
        ->and($present->evidence[0]->file)->toBe('resources/views/orders.blade.php')
        ->and($present->evidence[0]->line)->toBe(1)
        ->and($edges->has('page:orders|includes|page:partials.gone'))->toBeTrue()
        ->and($edges->filter(fn (Edge $e) => ($e->meta['directive'] ?? null) === 'includeIsolated'))->toHaveCount(2)
        ->and($missing['kind'] ?? null)->toBe('missing_view');
});
