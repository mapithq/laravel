<?php

use AbdullahDheir\Mapit\Inertia\Scan\SvelteReader;

function svelteElements(string $source): array
{
    return array_map(fn ($e) => "{$e->kind} {$e->method} {$e->targetKind} {$e->target} | {$e->label} | L{$e->line}", SvelteReader::read($source));
}

it('reads Svelte 4 events with modifiers and the $form store', function () {
    $source = <<<'SVELTE'
    <script>
        import { useForm } from '@inertiajs/svelte'
        const form = useForm({})
        function save() { $form.put('/account') }
    </script>

    <form on:submit|preventDefault={save}>
        <button>Save</button>
    </form>
    <button on:click|once={() => $form.delete('/account')}>Remove</button>
    SVELTE;

    expect(svelteElements($source))->toBe([
        'form PUT literal /account | Save | L7',
        'button DELETE literal /account | Remove | L10',
    ]);
});

it('reads use:inertia with a plain href and with options', function () {
    $source = <<<'SVELTE'
    <a href="/orders" use:inertia>Orders</a>
    <a use:inertia={{ href: '/orders', method: 'post' }}>Order</a>
    <a href="/plain">Not Inertia</a>
    SVELTE;

    expect(svelteElements($source))->toBe([
        'link GET literal /orders | Orders | L1',
        'link POST literal /orders | Order | L2',
    ]);
});

it('takes conditions from if, else if and else blocks and closes them', function () {
    $source = <<<'SVELTE'
    {#if a}
        <Link href="/a">A</Link>
    {:else if b}
        <Link href="/b">B</Link>
    {:else}
        <Link href="/c">C</Link>
    {/if}
    <Link href="/d">D</Link>
    SVELTE;

    $elements = SvelteReader::read($source);

    expect(array_map(fn ($e) => array_column($e->conditions, 'expr'), $elements))->toBe([['a'], ['b'], ['!(b)'], []])
        ->and($elements[0]->conditions[0]['line'])->toBe(1);
});

it('treats href with a mustache inside a string as a pattern and href={x} as an expression', function () {
    $source = <<<'SVELTE'
    <Link href="/orders/{id}/edit">Edit</Link>
    <Link href={url}>Go</Link>
    <Link href={'/fixed'}>Fixed</Link>
    SVELTE;

    expect(svelteElements($source))->toBe([
        'link GET pattern /orders/{}/edit | Edit | L1',
        'link GET dynamic {url} | Go | L2',
        'link GET literal /fixed | Fixed | L3',
    ]);
});
