<script>
    import { Link } from '@inertiajs/svelte'

    let { children } = $props()
</script>

<nav>
    <Link href={route('home')}>Home</Link>
    <Link href={route('orders.index')}>Orders</Link>
</nav>
<main>{@render children()}</main>
