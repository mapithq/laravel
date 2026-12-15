<?php

use Mapit\Graph\Confidence;
use Mapit\Graph\Graph;
use Mapit\Graph\Node;
use Mapit\Graph\NodeType;
use Mapit\Resolve\LabelTranslator;
use Mapit\Support\ProjectFiles;
use Mapit\Support\Translations;

function translatedLabels(array $labels): array
{
    $graph = new Graph;
    foreach ($labels as $i => $label) {
        $graph->addNode(new Node("ui_element:t:{$i}", NodeType::UiElement, $label, 'resources/js/pages/Foo.vue', 30 + $i, ['kind' => 'button'], Confidence::Certain, [ev('resources/js/pages/Foo.vue', 30 + $i)]));
    }
    $graph = (new LabelTranslator)->apply($graph, Translations::for(ProjectFiles::for(__DIR__.'/../../Fixtures/apps/translations')));

    return array_map(fn ($n) => [$n->label, $n->meta['label_key'] ?? null, $n->meta['label_expr'] ?? null], $graph->nodes());
}

it('shows the translated text for a translation call and keeps the key', function () {
    $out = translatedLabels(["\$t('account.invoice')", "{{ __('admin.queue.approve') }}", 'trans("admin.users.back")', 'admin.queue.approve']);

    expect($out[0])->toBe(['Invoice', 'account.invoice', null])
        ->and($out[1])->toBe(['Approve', 'admin.queue.approve', null])
        ->and($out[2])->toBe(['Back to accounts', 'admin.users.back', null])
        ->and($out[3])->toBe(['Approve', 'admin.queue.approve', null]);
});

it('joins the text of several translation calls in one label', function () {
    $out = translatedLabels(["\$t('account.invoice') \$t('admin.queue.approve')", "\$t('account.invoice') \$t('missing.key')"]);

    expect($out[0][0])->toBe('Invoice Approve')
        ->and($out[1][0])->toBe("\$t('account.invoice') \$t('missing.key')");
});

it('names a translation call whose key is built in code', function () {
    $out = translatedLabels(['$t(`statuses.application.${status}`)']);

    expect($out[0][0])->toBe('button (text built in code) · Foo.vue:30');
});

it('leaves a key it cannot find, and plain text, alone', function () {
    $out = translatedLabels(["\$t('missing.key')", 'Save', 'form route:orders.store']);

    expect($out[0])->toBe(["\$t('missing.key')", null, null])
        ->and($out[1])->toBe(['Save', null, null])
        ->and($out[2])->toBe(['form route:orders.store', null, null]);
});

it('names an element whose text is built in code by its kind and place', function () {
    $out = translatedLabels(['{{ $label }} {{ $key === 1 ? $a : $b }}', 'contract.job?.title formatMoney(contract.amount)']);

    expect($out[0][0])->toBe('button (text built in code) · Foo.vue:30')
        ->and($out[0][2])->toBe('{{ $label }} {{ $key === 1 ? $a : $b }}')
        ->and($out[1][0])->toBe('button (text built in code) · Foo.vue:31');
});

/** @param  list<array{0: string, 1: array<string, mixed>}>  $labels  label and meta of Blade buttons */
function calledLabels(array $labels): array
{
    $graph = new Graph;
    foreach ($labels as $i => [$label, $meta]) {
        $graph->addNode(new Node("ui_element:t:{$i}", NodeType::UiElement, $label, 'resources/views/a.blade.php', 3 + $i, $meta, Confidence::Certain, [ev('resources/views/a.blade.php', 3 + $i)]));
    }
    $graph = (new LabelTranslator)->apply($graph, Translations::for(ProjectFiles::for(__DIR__.'/../../Fixtures/apps/label-calls')));

    return array_map(fn ($n) => [$n->label, array_diff_key($n->meta, ['label_call' => 1])], $graph->nodes());
}

it('looks up any key of a call, a JSON one and a dotted one', function () {
    $out = calledLabels([['Save', ['label_call' => '__']], ['orders.approve', ['label_call' => 'trans']], ["It's done", ['label_call' => '__']]]);

    expect($out[0])->toBe(['Save changes', ['label_key' => 'Save']])
        ->and($out[1])->toBe(['Approve order', ['label_key' => 'orders.approve']])
        ->and($out[2])->toBe(['Done!', ['label_key' => "It's done"]]);
});

it('flags a dotted key with no text and leaves a sentence with no entry alone', function () {
    $out = calledLabels([['orders.nothing', ['label_call' => '__']], ['Plain words', ['label_call' => '__']], ['Not saved. Retry', ['label_call' => '__']]]);

    expect($out[0])->toBe(['orders.nothing', ['label_key_missing' => true]])
        ->and($out[1])->toBe(['Plain words', []])
        ->and($out[2])->toBe(['Not saved. Retry', []]);
});

it('picks the plural form and puts a literal count in', function () {
    $plural = ['label_call' => 'trans_choice', 'label_plural' => true];
    $out = calledLabels([
        ['orders.items', [...$plural, 'label_count' => 1]],
        ['orders.items', [...$plural, 'label_count' => 12]],
        ['orders.items', $plural],
    ]);

    expect($out[0][0])->toBe('1 item')
        ->and($out[1][0])->toBe('12 items')
        ->and($out[2][0])->toBe(':count items')
        ->and($out[2][1])->toBe(['label_plural' => true, 'label_key' => 'orders.items']);
});

it('joins the texts of a ternary of two calls and keeps both keys', function () {
    $variants = ['label_call' => '__', 'label_variants' => true];
    $out = calledLabels([
        ['orders.approve / orders.add_note', [...$variants, 'label_keys' => ['orders.approve', 'orders.add_note']]],
        ['orders.approve / orders.nothing', [...$variants, 'label_keys' => ['orders.approve', 'orders.nothing']]],
        ['orders.nothing / Plain', [...$variants, 'label_keys' => ['orders.nothing', 'Plain']]],
    ]);

    expect($out[0][0])->toBe('Approve order / Add note')
        ->and($out[0][1])->toMatchArray(['label_key' => 'orders.approve / orders.add_note', 'label_variants' => true])
        ->and($out[1][0])->toBe('Approve order / orders.nothing')
        ->and($out[1][1])->toHaveKey('label_key_missing')
        ->and($out[2][0])->toBe('orders.nothing / Plain')
        ->and($out[2][1])->toHaveKey('label_key_missing')->not->toHaveKey('label_key');
});

it('picks the plural rule of the locale the text came from', function () {
    // The app's locale is `ar` (six forms), but this line exists only in `en`: two forms, count 2 is `items`
    $graph = new Graph;
    $graph->addNode(new Node('ui_element:t:0', NodeType::UiElement, 'admin.queue.items', 'resources/views/a.blade.php', 3, ['label_call' => 'trans_choice', 'label_plural' => true, 'label_count' => 2], Confidence::Certain, [ev('resources/views/a.blade.php', 3)]));
    $out = (new LabelTranslator)->apply($graph, Translations::for(ProjectFiles::for(__DIR__.'/../../Fixtures/apps/translations')));

    expect($out->node('ui_element:t:0')->label)->toBe('items')
        ->and($out->node('ui_element:t:0')->meta['label_key'])->toBe('admin.queue.items');
});

it('does not flag a key the framework ships, and shows the text of an unescaped one', function () {
    $root = sys_get_temp_dir().'/mapit-fw-'.bin2hex(random_bytes(4));
    mkdir($root.'/vendor/laravel/framework/src/Illuminate/Translation/lang/en', 0777, true);
    file_put_contents($root.'/vendor/laravel/framework/src/Illuminate/Translation/lang/en/pagination.php', "<?php\nreturn ['next' => 'Next &raquo;'];");
    $graph = new Graph;
    foreach ([['pagination.next', ['label_call' => '__']], ['pagination.next', ['label_call' => '__', 'label_html' => true]], ['pagination.nothing', ['label_call' => '__']]] as $i => [$label, $meta]) {
        $graph->addNode(new Node("ui_element:t:{$i}", NodeType::UiElement, $label, 'resources/views/a.blade.php', 3 + $i, $meta, Confidence::Certain, [ev('resources/views/a.blade.php', 3 + $i)]));
    }
    $out = (new LabelTranslator)->apply($graph, Translations::for(ProjectFiles::for($root)));

    expect($out->node('ui_element:t:0')->label)->toBe('Next &raquo;') // `{{ }}` prints it as written
        ->and($out->node('ui_element:t:0')->meta)->not->toHaveKey('label_key_missing')
        ->and($out->node('ui_element:t:1')->label)->toBe('Next »')
        ->and($out->node('ui_element:t:2')->meta['label_key_missing'])->toBeTrue();
});

it('does not translate or rename a label Blade prints as written', function () {
    $graph = new Graph;
    foreach (["@lang('admin.queue.approve')", '{{ $name }}'] as $i => $label) {
        $graph->addNode(new Node("ui_element:t:{$i}", NodeType::UiElement, $label, 'resources/views/x.blade.php', 30 + $i, ['kind' => 'button', 'label_literal' => true], Confidence::Certain, [ev('resources/views/x.blade.php', 30 + $i)]));
    }
    $graph = (new LabelTranslator)->apply($graph, Translations::for(ProjectFiles::for(__DIR__.'/../../Fixtures/apps/translations')));

    expect(array_map(fn ($n) => [$n->label, $n->meta['label_key'] ?? null, $n->meta['label_expr'] ?? null], $graph->nodes()))
        ->toBe([["@lang('admin.queue.approve')", null, null], ['{{ $name }}', null, null]]);
});
