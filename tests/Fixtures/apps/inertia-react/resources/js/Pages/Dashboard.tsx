import { Form, Link, useForm } from '@inertiajs/react'
import AppLayout from '@/Layouts/AppLayout'
import OrderRow from '@/Components/OrderRow'
import { store } from '@/actions/App/Http/Controllers/OrderController'
import { edit } from '@/routes/account'

export default function Dashboard({ name }: { name: string }) {
    const { post } = useForm({})

    return (
        <div>
            <h1>Dashboard</h1>
            <OrderRow order={{ id: 1, name: 'First' }} />
            <Link href={route('orders.index')}>All orders</Link>
            <Link href={edit.url()}>My account</Link>
            <button onClick={() => post(store.url())}>New order</button>
            <Form {...store.form()}>
                <button type="submit">Place order</button>
            </Form>
            <Link href={route(name)}>Dynamic route</Link>
        </div>
    )
}

Dashboard.layout = (page: React.ReactNode) => <AppLayout>{page}</AppLayout>
