<?php

use Mapit\Extractors\BladeExtractor;
use Mapit\Graph\Graph;
use Mapit\Graph\Node;
use Mapit\Resolve\LabelTranslator;
use Mapit\Support\ProjectFiles;
use Mapit\Support\Translations;

const LABEL_CALLS_FIXTURE = __DIR__.'/../../Fixtures/apps/label-calls';

/** @return array<int, Node> the buttons of `orders/show.blade.php` by line, after a label pass */
function labelledButtons(): array
{
    $files = ProjectFiles::for(LABEL_CALLS_FIXTURE);
    $graph = new Graph;
    (new BladeExtractor)->extract($files, $graph);
    $graph = (new LabelTranslator)->apply($graph, Translations::for($files));

    $byLine = [];
    foreach ($graph->nodes() as $node) {
        if ($node->type->value === 'ui_element') {
            $byLine[$node->line] = $node;
        }
    }

    return $byLine;
}

it('gives each button and link the label of its translation call', function (int $line, string $label, array $meta) {
    $node = labelledButtons()[$line] ?? null;

    expect($node)->not->toBeNull("no button on line {$line}")
        ->and($node->label)->toBe($label)
        ->and(array_intersect_key($node->meta, $meta))->toEqual($meta);
})->with([
    'lang with parameters, not the name attribute' => [3, 'Approve for :name', ['label_call' => '@lang', 'label_params' => ['name'], 'label_key' => 'orders.approve_for']],
    'escaped single quote' => [4, 'Done!', ['label_call' => '__', 'label_key' => "It's done"]],
    'escaped double quote' => [5, 'Say hello', ['label_call' => '__', 'label_key' => 'Say "hi"']],
    'unescaped echo' => [6, 'Approve order', ['label_call' => '__', 'label_key' => 'orders.approve']],
    'Lang::get' => [7, 'Approve order', ['label_call' => 'Lang::get', 'label_key' => 'orders.approve']],
    'choice directive' => [8, '3 items', ['label_call' => '@choice', 'label_plural' => true, 'label_count' => 3, 'label_key' => 'orders.items']],
    'trans_choice with one' => [9, '1 item', ['label_call' => 'trans_choice', 'label_plural' => true, 'label_count' => 1]],
    'trans_choice with a variable count' => [10, ':count items', ['label_call' => 'trans_choice', 'label_plural' => true]],
    'json key' => [11, 'Save changes', ['label_call' => '__', 'label_key' => 'Save']],
    'a missing dotted key' => [12, 'orders.nothing', ['label_call' => '__', 'label_key_missing' => true]],
    'a sentence with no json entry' => [13, 'Plain words', ['label_call' => '__']],
    'ternary of two calls' => [14, 'Approve order / Add note', ['label_call' => '__', 'label_variants' => true, 'label_key' => 'orders.approve / orders.add_note', 'label_keys' => ['orders.approve', 'orders.add_note']]],
    'html in data-loading-text' => [16, 'Approve order', ['label_call' => '__', 'label_key' => 'orders.approve']],
    'icon, html in other attributes and a call' => [17, 'Add note', ['label_call' => '__', 'label_key' => 'orders.add_note']],
    'a call in the title of an icon button' => [21, 'Cancel', ['label_call' => '__', 'label_key' => 'orders.cancel']],
    'all parameter names, never values' => [23, 'Hello, :name', ['label_call' => '__', 'label_params' => ['name', 'other']]],
    'a link with html in its attributes' => [30, 'Approve order', ['label_call' => '__', 'label_key' => 'orders.approve']],
    'a link with an icon and a lang directive' => [31, 'Add note', ['label_call' => '@lang', 'label_params' => ['id'], 'label_key' => 'orders.add_note']],
    'a client json key is not a laravel key' => [32, 'Close', ['label_call' => '__']],
    'a group key without its group' => [33, 'approve', ['label_call' => '__']],
    'html of an unescaped echo is text' => [34, 'Save & close', ['label_call' => '__', 'label_html' => true, 'label_key' => 'orders.html']],
    'an escaped echo prints the translation as it is' => [35, 'Save <b>&amp;</b> close', ['label_call' => '__', 'label_key' => 'orders.html']],
    'html of a lang directive is text' => [36, 'Save & close', ['label_call' => '@lang', 'label_html' => true, 'label_key' => 'orders.html']],
    'an escaped directive is printed, not translated' => [37, "@lang('orders.approve')", ['label_literal' => true]],
    'an escaped raw echo is printed, not translated' => [38, "{!! __('orders.approve') !!}", ['label_literal' => true]],
    'a blade comment next to the call' => [24, 'Cancel', ['label_call' => 'trans', 'label_key' => 'orders.cancel']],
]);

it('does not give an escaped directive a call, a key or a translation', function () {
    foreach ([37, 38] as $line) {
        expect(labelledButtons()[$line]->meta)->not->toHaveKey('label_call')->not->toHaveKey('label_key')->not->toHaveKey('label_expr');
    }
});

it('leaves a ternary of anything else, and text around a call, as code or text', function () {
    $buttons = labelledButtons();

    expect($buttons[15]->label)->toBe('element (text built in code) · show.blade.php:15')
        ->and($buttons[15]->meta)->toHaveKey('label_expr')->not->toHaveKey('label_call')
        ->and($buttons[22]->label)->toBe('Delete orders.cancel')
        ->and($buttons[22]->meta)->not->toHaveKey('label_call');
});

it('does not put a client key, or a key Laravel does not have, in a label_key', function () {
    $buttons = labelledButtons();

    expect($buttons[32]->meta)->not->toHaveKey('label_key')->not->toHaveKey('label_key_missing')
        ->and($buttons[33]->meta)->not->toHaveKey('label_key');
});

it('never puts the attribute html of a button, or its name, in a label', function () {
    foreach (labelledButtons() as $line => $node) {
        expect($node->label)->not->toContain('spinner')->not->toContain('<span')->not->toContain('Processing')->not->toContain('Wait')
            ->and($node->label)->not->toMatch('/^[a-c]\d$/', "line {$line} took the name attribute")
            ->and($node->label)->not->toContain('{{');
    }
});
