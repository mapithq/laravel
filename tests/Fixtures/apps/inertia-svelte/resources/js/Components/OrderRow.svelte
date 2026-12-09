<script>
    import { Link } from '@inertiajs/svelte'
    import StatusBadge from '@/Components/StatusBadge.svelte'

    let { order } = $props()
</script>

<div>
    <Link href={route('orders.show', order.id)}>{order.name}</Link>
    <StatusBadge />
</div>
