import { router, useForm } from '@inertiajs/react'

export default function Edit() {
    const form = useForm({ email: '' })

    const save = (e: React.FormEvent) => {
        e.preventDefault()
        form.put('/account')
    }

    return (
        <>
            <form onSubmit={save}>
                <input value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />
                <button type="submit">Save changes</button>
            </form>
            <button onClick={() => router.visit('/orders', { method: 'post' })}>Reorder</button>
            <p>Don't leave: it's unsaved.</p>
        </>
    )
}
