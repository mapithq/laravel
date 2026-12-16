<?php

use Mapit\Blade\BladeSource;
use Mapit\Blade\ViewElement;
use Mapit\Blade\ViewScanner;

/** @return list<ViewElement> */
function elementsOf(string $blade): array
{
    return (new ViewScanner(new BladeSource($blade)))->elements;
}

/** @return list<string> `kind:METHOD:target` of each element, in document order */
function keysOf(string $blade): array
{
    return array_map(
        static fn (ViewElement $e): string => "{$e->kind}:{$e->method}:".($e->method === 'JS' ? $e->hint ?? '?' : $e->target?->value),
        elementsOf($blade),
    );
}

const ORDER_FORM = '<form id="f" method="POST" action="/orders"></form>';

it('names a script button by the modal it opens, else its literal id', function (string $button, string $key) {
    $scripted = array_values(array_filter(keysOf($button), static fn (string $k): bool => str_contains($k, ':JS:')));

    expect($scripted)->toBe([$key]);
})->with([
    'bootstrap 5 modal' => ['<button id="a" data-bs-toggle="modal" data-bs-target="#m">Go</button>', 'button:JS:#m'],
    'bootstrap 4 modal' => ['<button data-toggle="modal" data-target="#m">Go</button>', 'button:JS:#m'],
    'collapse is not a modal' => ['<button id="a" data-bs-toggle="collapse" data-bs-target="#m">Go</button>', 'button:JS:#a'],
    'mixed bootstrap attributes' => ['<button data-bs-toggle="modal" data-target="#m">Go</button>', 'button:JS:?'],
    'built modal target' => ['<button id="a" data-bs-toggle="modal" data-bs-target="#m-{{ $i }}">Go</button>', 'button:JS:#a'],
    'built id' => ['<button id="row-{{ $i }}">Go</button>', 'button:JS:?'],
    'bound id' => ['<button :id="\'row\' + i">Go</button>', 'button:JS:?'],
    'no attributes' => ['<button>Go</button>', 'button:JS:?'],
    'explicit submit with no form' => ['<button type="submit">Go</button>', 'button:JS:?'],
    'aria-label only' => ['<button aria-label="Go"><i class="x"></i></button>', 'button:JS:?'],
    'translated title only' => ['<button title="{{ __(\'orders.go\') }}"><i></i></button>', 'button:JS:?'],
    'link that goes nowhere' => ['<a href="#"><button type="button">Go</button></a>', 'button:JS:?'],
    'script link' => ['<a href="javascript:void(0)"><button type="button">Go</button></a>', 'button:JS:?'],
    'after a self-closing link' => ['<a href="/x" /><button>Go</button>', 'button:JS:?'],
    'a variable that only starts like $attributes' => ['<button type="button" class="{{ $attributesClass }}">Go</button>', 'button:JS:?'],
    'type=button in a form component' => ['<x-form action="/x"><button type="button">Go</button></x-form>', 'button:JS:?'],
    'after a form component' => ['<x-form></x-form><button>Go</button>', 'button:JS:?'],
    'a component whose name only ends in the letters' => ['<x-platform><button>Go</button></x-platform>', 'button:JS:?'],
    'after a link opened in both @if branches' => ['@if($a)<a href="/a">@else<a href="/b">@endif Text</a><button>Go</button>', 'button:JS:?'],
    'after a link closed in another case' => ['<a href="/a">x</A><button>Go</button>', 'button:JS:?'],
    'after a link that the next one ended' => ['<a href="/a">x<a href="#">y</a><button>Go</button>', 'button:JS:?'],
    'after a link' => ['<a href="/x">x</a><button>Go</button>', 'button:JS:?'],
    'type=button naming a form' => [ORDER_FORM.'<button type="button" form="f">Go</button>', 'button:JS:?'],
]);

it('gives no script element', function (string $blade) {
    expect(array_filter(elementsOf($blade), static fn (ViewElement $e): bool => $e->method === 'JS'))->toBe([]);
})->with([
    'reset' => ['<button type="reset">Go</button>'],
    'built type' => ['<button type="{{ $type }}">Go</button>'],
    'bootstrap 5 close' => ['<button data-bs-dismiss="modal">Close</button>'],
    'bootstrap 4 close' => ['<button data-dismiss="alert">Close</button>'],
    'icon only' => ['<button><i class="x"></i></button>'],
    'name only' => ['<button name="go"></button>'],
    'wire handler' => ['<button wire:click="go">Go</button>'],
    'other wire attribute' => ['<button wire:loading.attr="disabled">Go</button>'],
    'formaction' => ['<button type="button" formaction="/x">Go</button>'],
    'component button' => ['<button {{ $attributes->merge([\'class\' => \'b\']) }}>Go</button>'],
    'inside a link' => ['<a href="/x"><span><button>Go</button></span></a>'],
    'inside an external link' => ['<a href="https://example.test"><button>Go</button></a>'],
    'inside a component link' => ['<x-nav-link :href="route(\'home\')"><button>Go</button></x-nav-link>'],
    'Collective form' => ['{!! Form::open([\'url\' => \'/x\']) !!}<button type="submit">Go</button>{!! Form::close() !!}'],
    'html() form' => ['{{ html()->form(\'POST\', \'/x\')->open() }}<button>Go</button>'],
    'submit button of a form' => ['<form action="/x"><button>Go</button></form>'],
    'submit button naming a form' => [ORDER_FORM.'<button form="f">Go</button>'],
    'submit button naming no form' => ['<button form="elsewhere">Go</button>'],
    'form component' => ['<x-form action="/x"><button>Go</button></x-form>'],
    'namespaced form component' => ['<x-filament-panels::form wire:submit="save"><button type="submit">Go</button></x-filament-panels::form>'],
    'component with wire:submit' => ['<x-card wire:submit.prevent="save"><button>Go</button></x-card>'],
    'nested form component' => ['<x-form><x-form></x-form><button>Go</button></x-form>'],
    'commented out' => ['<!-- <button>Go</button> -->'],
    'inside a script' => ['<script>var b = "<button>Go</button>";</script>'],
]);

it('keeps a type=button in a view with a Collective form', function () {
    expect(keysOf('{!! Form::open() !!}<button type="button">Add row</button>'))->toBe(['button:JS:?']);
});

it('joins a button outside a form to the form its form attribute names', function (string $blade, array $keys) {
    expect(keysOf($blade))->toBe($keys);
})->with([
    'before the form' => ['<button form="f">Go</button>'.ORDER_FORM, ['form:POST:/orders']],
    'after the form' => [ORDER_FORM.'<button form="f">Go</button>', ['form:POST:/orders']],
    'a submit input' => [ORDER_FORM.'<input type="submit" form="f" value="Go">', ['form:POST:/orders']],
    'the same built id' => ['<form id="f-{{ $i }}" action="/a"></form><button form="f-{{ $i }}">Go</button>', ['form:GET:/a']],
    'its own formaction' => [ORDER_FORM.'<button form="f" formaction="/other">Go</button>', ['form:POST:/orders', 'button:POST:/other']],
    'a form with a button inside' => ['<form id="f" action="/a"><button>In</button></form><button form="f">Go</button>', ['button:GET:/a', 'button:GET:/a']],
    'an empty form= and id' => ['<form id="" action="/a"></form><button form="">Go</button>', ['form:GET:/a']],
    'inside another form it stays there' => ['<form id="a" action="/a"><button form="f">Go</button></form>'.ORDER_FORM, ['button:GET:/a', 'form:POST:/orders']],
    'inside a form, naming none' => ['<form action="/a"><button form="x">Go</button></form>', ['button:GET:/a']],
]);

it('labels and guards a form element by the button that joined it', function () {
    $element = elementsOf(ORDER_FORM."\n@auth <button form=\"f\">Send</button> @endauth")[0];

    expect($element->kind)->toBe('form')
        ->and($element->label->text)->toBe('Send')
        ->and($element->lines)->toBe([1, 2])
        ->and($element->guards[0]['directive'])->toBe('auth');
});

it('lists the data attribute names and what guards the button', function () {
    $element = elementsOf('@auth <button data-row="1" data-id="{{ $id }}" data-row="2">Go</button> @endauth')[0];

    expect($element->meta['data'])->toBe(['data-id', 'data-row'])
        ->and($element->guards[0]['directive'])->toBe('auth')
        ->and($element->label->text)->toBe('Go')
        ->and($element->lines)->toBe([1]);
});

it('labels a Livewire form by the button inside it, else by the one that joined it', function (string $blade, string $label) {
    expect(elementsOf($blade)[0]->label->text)->toBe($label);
})->with([
    'inside wins' => ['<button form="f">Outside</button><form id="f" wire:submit="save"><button>Inside</button></form>', 'Inside'],
    'only outside' => ['<button form="f">Outside</button><form id="f" wire:submit="save"></form>', 'Outside'],
]);
