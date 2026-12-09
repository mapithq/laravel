<script>
    import { router, useForm } from '@inertiajs/svelte'

    const form = useForm({ email: '' })

    function save(event) {
        event.preventDefault()
        form.put('/account')
    }
</script>

<form onsubmit={save}>
    <input bind:value={form.email} />
    <button type="submit">Save changes</button>
</form>
<button onclick={() => router.visit('/orders', { method: 'post' })}>Reorder</button>
<p>Don't leave: it's unsaved.</p>
