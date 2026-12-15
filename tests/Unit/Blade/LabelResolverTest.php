<?php

use Mapit\Blade\LabelResolver;

it('reads a translation call as the label, whatever the quotes, spaces and extra arguments', function (string $inner, string $text, array $meta) {
    $label = (new LabelResolver)->text($inner);

    expect($label->text)->toBe($text)
        ->and($label->meta)->toEqual($meta);
})->with([
    'plain echo' => ["{{ __('orders.approve') }}", 'orders.approve', ['label_call' => '__']],
    'no spaces' => ["{{__('orders.approve')}}", 'orders.approve', ['label_call' => '__']],
    'spaces and newlines' => ["\n  {{\n __( 'orders.approve' )\n }}\n", 'orders.approve', ['label_call' => '__']],
    'double quotes' => ['{{ __("orders.approve") }}', 'orders.approve', ['label_call' => '__']],
    'escaped single quote' => ["{{ __('It\\'s done') }}", "It's done", ['label_call' => '__']],
    'escaped double quote' => ['{{ __("Say \\"hi\\"") }}', 'Say "hi"', ['label_call' => '__']],
    'the other quote inside' => ['{{ __("It\'s done") }}', "It's done", ['label_call' => '__']],
    'echo end inside the key' => ["{{ __('a }} b') }}", 'a }} b', ['label_call' => '__']],
    'unescaped echo' => ["{!! __('orders.approve') !!}", 'orders.approve', ['label_html' => true, 'label_call' => '__']],
    'trans' => ["{{ trans('orders.approve') }}", 'orders.approve', ['label_call' => 'trans']],
    'a leading backslash' => ["{{ \\trans('orders.approve') }}", 'orders.approve', ['label_call' => 'trans']],
    'Lang::get' => ["{{ Lang::get('orders.approve') }}", 'orders.approve', ['label_call' => 'Lang::get']],
    'Lang::get, fully qualified' => ["{{ \\Illuminate\\Support\\Facades\\Lang::get('orders.approve', [], 'ar') }}", 'orders.approve', ['label_call' => 'Lang::get']],
    'a named key' => ["{{ __(key: 'orders.approve') }}", 'orders.approve', ['label_call' => '__']],
    'lang directive' => ["@lang('orders.approve')", 'orders.approve', ['label_html' => true, 'label_call' => '@lang']],
    'lang directive with parameters' => ["@lang('orders.approve_for', ['name' => \$order->customer])", 'orders.approve_for', ['label_html' => true, 'label_call' => '@lang', 'label_params' => ['name']]],
    'lang directive with a call in its parameters' => ["@lang('k', ['a' => trans('x'), 'b' => (1 + 2)])", 'k', ['label_html' => true, 'label_call' => '@lang', 'label_params' => ['a', 'b']]],
    'lang directive before more markup' => ["<i class=\"x\"></i> @lang('k', ['a' => 1]) ", 'k', ['label_html' => true, 'label_call' => '@lang', 'label_params' => ['a']]],
    'parameters, names only' => ["{{ __('orders.greet', ['name' => \$secret, 'n' => 1, 'name' => 2]) }}", 'orders.greet', ['label_call' => '__', 'label_params' => ['name', 'n']]],
    'parameters that are not a literal' => ["{{ __('orders.greet', \$replace) }}", 'orders.greet', ['label_call' => '__']],
    'choice directive' => ["@choice('orders.items', 3)", 'orders.items', ['label_html' => true, 'label_call' => '@choice', 'label_plural' => true, 'label_count' => 3]],
    'trans_choice with parameters' => ["{{ trans_choice('orders.items', 2, ['x' => 1]) }}", 'orders.items', ['label_call' => 'trans_choice', 'label_plural' => true, 'label_count' => 2, 'label_params' => ['x']]],
    'trans_choice with a variable count' => ["{{ trans_choice('orders.items', \$count) }}", 'orders.items', ['label_call' => 'trans_choice', 'label_plural' => true]],
    'Lang::choice' => ["{{ Lang::choice('orders.items', 5) }}", 'orders.items', ['label_call' => 'Lang::choice', 'label_plural' => true, 'label_count' => 5]],
    'icon, comment and whitespace around it' => ["<i class=\"fa\"></i>\n {{-- note --}} {{ __('Save') }}\n", 'Save', ['label_call' => '__']],
    'unescaped ternary of two calls' => ["{!! \$new ? __('a.b') : __('c.d') !!}", 'a.b / c.d', ['label_call' => '__', 'label_html' => true, 'label_variants' => true, 'label_keys' => ['a.b', 'c.d']]],
    'ternary of two calls' => ["{{ \$new ? __('orders.approve') : trans('orders.add_note') }}", 'orders.approve / orders.add_note', ['label_call' => '__', 'label_variants' => true, 'label_keys' => ['orders.approve', 'orders.add_note']]],
]);

it('keeps anything it cannot read as a call as the code was written', function (string $inner, string $text) {
    $label = (new LabelResolver)->text($inner);

    expect($label->text)->toBe($text)
        ->and($label->meta)->toBe([]);
})->with([
    'a variable' => ['{{ $post->title }}', '{{ $post->title }}'],
    'a variable key' => ['{{ __($key) }}', '{{ __($key) }}'],
    'a built key' => ["{{ __('orders.'.\$status) }}", "{{ __('orders.'.\$status) }}"],
    'another function' => ["{{ translate('orders.approve') }}", "{{ translate('orders.approve') }}"],
    'a ternary with a variable' => ["{{ \$a ? __('orders.approve') : \$b }}", "{{ \$a ? __('orders.approve') : \$b }}"],
    'a ternary of plural calls' => ["{{ \$a ? trans_choice('a', 1) : trans_choice('b', 2) }}", "{{ \$a ? trans_choice('a', 1) : trans_choice('b', 2) }}"],
    'a short ternary' => ["{{ __('a') ?: __('b') }}", "{{ __('a') ?: __('b') }}"],
    'an unclosed echo' => ["{{ __('a') ", "{{ __('a')"],
    'an empty key' => ["{{ __('') }}", "{{ __('') }}"],
    'a named argument that is not the key' => ["{{ __(locale: 'ar') }}", "{{ __(locale: 'ar') }}"],
    'plain text' => ['  Save  the <b>order</b> ', 'Save the order'],
    'entities' => ['Tom &amp; Jerry', 'Tom & Jerry'],
]);

it('shows an escaped directive or echo as Blade prints it, and marks it literal', function (string $inner, string $text) {
    $label = (new LabelResolver)->text($inner);

    expect($label->text)->toBe($text)
        ->and($label->meta)->toBe(['label_literal' => true]);
})->with([
    'an escaped directive' => ["@@lang('orders.approve')", "@lang('orders.approve')"],
    'an escaped directive with parameters' => ["<b>@@lang('k', ['a' => (1 + 2)])</b>", "@lang('k', ['a' => (1 + 2)])"],
    'an escaped choice' => ["@@choice('orders.items', 3)", "@choice('orders.items', 3)"],
    'an escaped directive with a quoted bracket' => ["@@lang('a)b')", "@lang('a)b')"],
    'an escaped directive without arguments' => ['@@csrf', '@csrf'],
    'an escaped directive among text' => ['Use @@lang here', 'Use @lang here'],
    'an escaped echo' => ["@{{ __('a') }}", "{{ __('a') }}"],
    'an escaped echo of a variable' => ['@{{ $name }}', '{{ $name }}'],
    'an escaped unescaped echo' => ["@{!! __('a') !!}", "{!! __('a') !!}"],
    'an escaped echo next to a real one' => ["@{{ x }} {{ __('a') }}", '{{ x }} a'],
    'an escaped directive, a space before its arguments' => ["@@lang ('k')", "@lang('k')"],
    'three at signs' => ["@@@lang('k')", "@@lang('k')"],
    'an escape and a real call' => ["@@lang('a') {{ __('b') }}", "@lang('a') b"],
    'an escaped directive entity' => ["@@lang('a &amp; b')", "@lang('a & b')"],
]);

it('leaves an escape that is not closed as it is, and does not mark an email address', function () {
    $resolver = new LabelResolver;

    expect($resolver->text('@{{ __(\'a\') ')->text)->toBe('@{{ __(\'a\')')
        ->and($resolver->text('@{{ __(\'a\') ')->meta)->toBe([])
        ->and($resolver->text('Mail me@@example.com')->meta)->toBe([])
        ->and($resolver->text('@@lang(\'a\'')->text)->toBe("@lang('a'");
});

it('puts the key of a call in text around it, and does not translate it', function () {
    $resolver = new LabelResolver;

    expect($resolver->text("Delete {{ __('orders.cancel') }}")->text)->toBe('Delete orders.cancel')
        ->and($resolver->text("Delete {{ __('orders.cancel') }}")->meta)->toBe([])
        ->and($resolver->text("{{ __('a') }} {{ __('b') }}")->text)->toBe('a b')
        ->and($resolver->text("{{ __('a') }} {{ __('b') }}")->meta)->toBe([])
        ->and($resolver->text("{{ \$a ? __('x') : __('y') }} now")->text)->toBe("{{ \$a ? __('x') : __('y') }} now");
});

it('does not read the markup of a tag as text, nor an echo inside a tag as the label', function () {
    $resolver = new LabelResolver;

    expect($resolver->text("<span class='spinner-border' title=\"{{ __('x') }}\"></span> Processing...")->text)->toBe('Processing...')
        ->and($resolver->text('<span data-x="<b>">Go</span>')->text)->toBe('Go')
        ->and($resolver->text("<b title='a > b'>{{ __('k') }}</b>")->text)->toBe('k');
});

it('reads a translation call in an attribute, written as text or bound', function () {
    $resolver = new LabelResolver;

    $title = $resolver->attribute(['title' => "{{ __('orders.cancel') }}", 'name' => 'a9']);
    $bound = $resolver->attribute([':aria-label' => "trans_choice('orders.items', 2)", 'name' => 'a9']);
    $name = $resolver->attribute(['name' => 'a9']);

    expect($title->text)->toBe('orders.cancel')
        ->and($title->meta)->toBe(['label_call' => '__'])
        ->and($bound->text)->toBe('orders.items')
        ->and($bound->meta)->toBe(['label_call' => 'trans_choice', 'label_plural' => true, 'label_count' => 2])
        ->and($name->text)->toBe('a9')
        ->and($resolver->attribute([]))->toBeNull();
});

it('is not confused by the marks it uses while it cleans the text', function () {
    expect((new LabelResolver)->text("a\x010\x01 {{ __('k') }}")->text)->toBe('a0 k');
});
