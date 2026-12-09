<script>
    import { Link, useForm, Form } from '@inertiajs/svelte'
    import AppLayout from '@/Layouts/AppLayout.svelte'
    import OrderRow from '@/Components/OrderRow.svelte'
    import { store } from '@/actions/App/Http/Controllers/OrderController'
    import { edit } from '@/routes/account'

    export const layout = AppLayout

    let { name } = $props()
    const form = useForm({})
</script>

<h1>Dashboard</h1>
<OrderRow order={{ id: 1, name: 'First' }} />
<Link href={route('orders.index')}>All orders</Link>
<Link href={edit.url()}>My account</Link>
<button onclick={() => form.post(store.url())}>New order</button>
<Form {...store.form()}>
    <button type="submit">Place order</button>
</Form>
<Link href={route(name)}>Dynamic route</Link>
