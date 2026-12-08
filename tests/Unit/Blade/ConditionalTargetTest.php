<?php

use AbdullahDheir\Mapit\Scanner;

it('links a conditional form action to every route it names, as inferred', function () {
    $root = sys_get_temp_dir().'/mapit-ternary-'.bin2hex(random_bytes(6));
    mkdir($root.'/routes', 0755, true);
    mkdir($root.'/resources/views', 0755, true);
    file_put_contents($root.'/routes/web.php', <<<'PHP'
    <?php

    use Illuminate\Support\Facades\Route;

    Route::post('posts', fn () => 1)->name('posts.store');
    Route::put('posts/{post}', fn () => 1)->name('posts.update');
    Route::patch('posts/{post}', fn () => 1)->name('posts.update');
    PHP);
    file_put_contents($root.'/resources/views/editor.blade.php', <<<'BLADE'
    <form method="POST" action="{{ isset($post) ? route('posts.update', $post) : route('posts.store') }}">
        @isset($post) @method('PUT') @endisset
        <button type="submit">Save</button>
    </form>
    BLADE);

    $graph = Scanner::staticOnly()->scan($root, 'ternary')->graph;
    $edges = [];
    foreach ($graph->edges() as $edge) {
        if ($edge->type->value === 'submits_to') {
            $edges[$edge->to] = $edge->confidence->value;
        }
    }
    ksort($edges);

    expect($edges)->toBe(['route:POST:/posts' => 'inferred', 'route:PUT:/posts/{post}' => 'inferred']);
});
