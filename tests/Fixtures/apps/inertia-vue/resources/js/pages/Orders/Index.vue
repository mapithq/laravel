<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3'

defineProps<{ orders: { id: number; name: string }[] }>()

const form = useForm({ q: '' })

function search() {
    form.get('/orders', { only: ['orders'] })
}

function reload() {
    router.reload({ only: ['stats'] })
}
</script>

<template>
  <form @submit.prevent="search">
    <input v-model="form.q" />
    <button type="submit">Search</button>
  </form>
  <Link href="/orders/archive" class="archive">Archive</Link>
  <Link v-for="order in orders" :key="order.id" :href="`/orders/${order.id}`">{{ order.name }}</Link>
  <Link href="/orders" method="post" as="button" :data="{ draft: true }">New order</Link>
  <div v-if="$page.props.auth.can.update_orders">
    <Link href="/account">Account</Link>
  </div>
</template>
