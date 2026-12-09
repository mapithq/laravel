<script>
    import { Link, router, inertia } from '@inertiajs/svelte'

    let next = '/orders'

    function goOrders() {
        router.visit('/orders')
    }
</script>

<h1>Home</h1>
<Link href="/orders">Orders</Link>
<Link href={next}>Next</Link>
<button onclick={goOrders}>See orders</button>
<button onclick={() => router.get('/account')}>Account</button>
<a href="/account/billing" use:inertia>Billing</a>
<a href="https://example.com/docs">Docs</a>
