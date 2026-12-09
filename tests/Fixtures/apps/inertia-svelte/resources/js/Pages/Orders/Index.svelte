<script>
    import { Link, useForm } from '@inertiajs/svelte'

    export let orders = []
    export let auth

    const form = useForm({ name: '' })

    function submit() {
        $form.post('/orders', { only: ['orders'] })
    }
</script>

{#each orders as order}
    <Link href="/orders/{order.id}">{order.name}</Link>
{/each}
<form on:submit|preventDefault={submit}>
    <input bind:value={$form.name} />
    <button type="submit" disabled={$form.processing}>Create order</button>
</form>
<Link href="/orders" method="post" as="button" data={{ draft: true }}>Draft order</Link>
{#if auth.can.update_orders}
    <Link href="/account">Account settings</Link>
{/if}
