import { router } from '@inertiajs/react'

export default function Show({ order }: { order: { id: number } }) {
    return (
        <div>
            <button onClick={() => router.delete(`/orders/${order.id}`)}>Delete order</button>
            <button onClick={() => router.visit('/orders/' + order.id + '/invoice')}>Invoice</button>
        </div>
    )
}
