<?php

use Mapit\Scanner;

beforeEach(function () {
    $this->root = sys_get_temp_dir().'/mapit-files-'.bin2hex(random_bytes(6));
    mkdir("{$this->root}/routes", 0777, true);
    mkdir("{$this->root}/resources/views", 0777, true);
    mkdir("{$this->root}/public/downloads", 0777, true);
    file_put_contents("{$this->root}/public/downloads/price-list", 'x');
    file_put_contents("{$this->root}/routes/web.php", <<<'PHP'
        <?php

        use Illuminate\Support\Facades\Route;

        Route::get('/sitemap.xml', fn () => 'x');
        Route::get('/orders/{order}/invoice.pdf', fn () => 'x');
        PHP);
    file_put_contents("{$this->root}/resources/views/a.blade.php", implode("\n", [
        '<a href="/images/logo.png">Logo</a>',
        "<a href=\"{{ url('files/terms.pdf') }}\">Terms</a>",
        '<a href="/sitemap.xml">Sitemap</a>',
        '<form method="POST" action="/uploads/a.zip"><button>Go</button></form>',
        '<a href="/feed.json">Feed</a>',
        '<a href="/downloads/price-list">Price list</a>',
        '<a href="/orders/1/invoice.pdf">Invoice</a>',
        "<a href=\"{{ asset('x.png') }}\">Picture</a>",
    ]));
});

afterEach(function () {
    foreach (['routes/web.php', 'resources/views/a.blade.php', 'public/downloads/price-list'] as $file) {
        @unlink("{$this->root}/{$file}");
    }
    foreach (['routes', 'resources/views', 'resources', 'public/downloads', 'public', ''] as $dir) {
        @rmdir("{$this->root}/{$dir}");
    }
});

it('keeps every file link as an element and draws an edge only to a route that has the URI', function () {
    $graph = Scanner::staticOnly()->scan($this->root)->graph;

    $links = collect($graph->nodes())->filter(fn ($n) => str_starts_with($n->id, 'ui_element:'))->keyBy('id');
    $edges = collect($graph->edges())->filter(fn ($e) => $e->type->value === 'navigates_to')->mapWithKeys(fn ($e) => [$e->from => $e->to]);

    expect($links->keys()->all())->toEqualCanonicalizing([
        'ui_element:a:link:GET:/images/logo.png',
        'ui_element:a:link:GET:/files/terms.pdf',
        'ui_element:a:link:GET:/sitemap.xml',
        'ui_element:a:link:GET:/feed.json',
        'ui_element:a:link:GET:/downloads/price-list',
        'ui_element:a:link:GET:/orders/1/invoice.pdf',
        'ui_element:a:button:POST:/uploads/a.zip',
    ])
        ->and($links['ui_element:a:link:GET:/images/logo.png']->meta)->toMatchArray(['target_kind' => 'asset'])
        ->and($links['ui_element:a:link:GET:/downloads/price-list']->meta)->toMatchArray(['target_kind' => 'asset', 'file' => 'public/downloads/price-list'])
        ->and($links['ui_element:a:link:GET:/images/logo.png']->meta)->not->toHaveKey('file')
        ->and($links['ui_element:a:link:GET:/images/logo.png']->meta['path'])->toBe('/images/logo.png')
        ->and($links['ui_element:a:button:POST:/uploads/a.zip']->meta)->toMatchArray(['target_kind' => 'asset', 'path' => '/uploads/a.zip'])
        ->and($links['ui_element:a:link:GET:/feed.json']->meta)->toMatchArray(['target_kind' => 'uri'])
        ->and($edges->all())->toEqual([
            'ui_element:a:link:GET:/sitemap.xml' => 'route:GET:/sitemap.xml',
            'ui_element:a:link:GET:/feed.json' => 'route:?:/feed.json',
        ]);
});

it('raises an unresolved entry only for the link that may be a route', function () {
    $unresolved = Scanner::staticOnly()->scan($this->root)->metadata['unresolved'];

    expect(array_column($unresolved, 'id'))->toBe(['route:?:/feed.json']);
});
