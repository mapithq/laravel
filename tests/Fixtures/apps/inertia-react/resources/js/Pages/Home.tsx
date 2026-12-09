import { Link, router } from '@inertiajs/react'

export default function Home() {
    const next = '/orders'

    function goOrders() {
        router.visit('/orders')
    }

    return (
        <div>
            <h1>Home</h1>
            <Link href="/orders">Orders</Link>
            <Link href={next}>Next</Link>
            <button onClick={goOrders}>See orders</button>
            <button onClick={() => router.get('/account')}>Account</button>
            <a href="https://example.com/docs">Docs</a>
        </div>
    )
}
