<?php

use AbdullahDheir\Mapit\Blade\BladeSource;
use AbdullahDheir\Mapit\Blade\LabelResolver;
use AbdullahDheir\Mapit\Blade\TargetParser;

it('hides comments and php blocks without moving lines', function () {
    $original = "{{-- a\nb --}}\n@php\n  \$x = '<a>';\n@endphp\n<a>";
    $source = new BladeSource($original);

    expect(strlen($source->code))->toBe(strlen($original))
        ->and(substr_count($source->code, '<a>'))->toBe(1)
        ->and($source->line(strpos($source->code, '<a>')))->toBe(6)
        ->and($source->text(6))->toBe('<a>');
});

it('keeps markup after an inline @php()', function () {
    expect((new BladeSource("@php(\$a = 1)\n<a>\n@php\n@endphp"))->code)->toContain('<a>');
});

it('reads targets', function (string $value, ?string $kind, ?string $target) {
    $parsed = (new TargetParser)->parse($value);

    expect($parsed?->kind)->toBe($kind)->and($parsed?->value)->toBe($target);
})->with([
    ['{{ route("home") }}', 'name', 'home'],
    ["{{ route('home') }}#top", 'name', 'home'],
    ["{{ route('a.'.\$x) }}", 'dynamic', null],
    ['/posts?page=2', 'uri', '/posts'],
    ['about', 'uri', '/about'],
    ["{{ url('/x') }}", 'uri', '/x'],
    ["{{ url('/x/'.\$id) }}", 'dynamic', null],
    ['/posts/{{ $id }}', 'dynamic', null],
    ["{{ action('HelpController@index') }}", 'dynamic', null],
    ["{{ asset('a.pdf') }}", null, null],
    ['mailto:a@b.test', null, null],
    ['//cdn.test/x', null, null],
]);

it('reads the targets written in both branches of a ternary', function (string $value, array $targets) {
    $parsed = (new TargetParser)->parse($value);

    expect($parsed->kind)->toBe('dynamic')
        ->and(array_map(fn ($choice) => $choice->value, $parsed->choices))->toBe($targets);
})->with([
    ["{{ \$a ? route('a.update', \$a) : route('a.store') }}", ['a.update', 'a.store']],
    ["{{ isset(\$a) ? route('a.preview', \$a) : '#' }}", ['a.preview']],
    ["{{ \$a ? '/one' : (\$b ? route('two') : \$c) }}", ['/one', 'two']],
    ["{{ \$a ?: route('home') }}", ['home']],
    ['{{ \$a ? \$a->url : \$b }}', []],
]);

it('reads visible text', function () {
    $labels = new LabelResolver;

    expect($labels->text("<span class=\"a>b\">{{ __('Save') }}</span>\n  @if(\$x) now @endif"))->toBe('Save now')
        ->and($labels->text('{{ $post->title }}'))->toBe('{{ $post->title }}')
        ->and($labels->attribute([':title' => "__('Edit')"]))->toBe('Edit');
});
