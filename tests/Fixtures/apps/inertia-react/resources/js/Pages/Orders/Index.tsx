import { Link, useForm } from '@inertiajs/react'
import { FormEvent } from 'react'

type Order = { id: number; name: string }

export default function Index({ orders, auth }: { orders: Order[]; auth: any }) {
    const { data, setData, post, processing } = useForm({ name: '' })

    function submit(e: FormEvent) {
        e.preventDefault()
        post('/orders', { only: ['orders'] })
    }

    return (
        <div>
            {orders.map((order) => (
                <Link key={order.id} href={`/orders/${order.id}`}>{order.name}</Link>
            ))}
            <form onSubmit={submit}>
                <input value={data.name} onChange={(e) => setData('name', e.target.value)} />
                <button type="submit" disabled={processing}>Create order</button>
            </form>
            <Link href="/orders" method="post" as="button" data={{ draft: true }}>Draft order</Link>
            {auth.can.update_orders && (
                <Link href="/account">Account settings</Link>
            )}
        </div>
    )
}
