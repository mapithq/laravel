import { Link } from '@inertiajs/react'
import StatusBadge from '@/Components/StatusBadge'

export default function OrderRow({ order }: { order: { id: number; name: string } }) {
    return (
        <div>
            <Link href={route('orders.show', order.id)}>{order.name}</Link>
            <StatusBadge />
        </div>
    )
}
