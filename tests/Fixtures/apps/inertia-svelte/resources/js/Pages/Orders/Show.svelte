<script>
    import { router } from '@inertiajs/svelte'

    let { order } = $props()
</script>

<button onclick={() => router.delete(`/orders/${order.id}`)}>Delete order</button>
<button onclick={() => router.visit('/orders/' + order.id + '/invoice')}>Invoice</button>
