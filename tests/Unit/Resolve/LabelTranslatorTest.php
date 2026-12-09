<?php

use AbdullahDheir\Mapit\Graph\Confidence;
use AbdullahDheir\Mapit\Graph\Graph;
use AbdullahDheir\Mapit\Graph\Node;
use AbdullahDheir\Mapit\Graph\NodeType;
use AbdullahDheir\Mapit\Resolve\LabelTranslator;
use AbdullahDheir\Mapit\Support\ProjectFiles;
use AbdullahDheir\Mapit\Support\Translations;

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
