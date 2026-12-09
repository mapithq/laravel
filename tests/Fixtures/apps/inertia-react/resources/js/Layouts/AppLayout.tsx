import { Link } from '@inertiajs/react'

export default function AppLayout({ children }: { children: React.ReactNode }) {
    return (
        <>
            <nav>
                <Link href={route('home')}>Home</Link>
                <Link href={route('orders.index')}>Orders</Link>
            </nav>
            <main>{children}</main>
        </>
    )
}
