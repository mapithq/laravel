<script setup>
import { Link, useForm, Form } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import OrderRow from '@/Components/OrderRow.vue'
import { store } from '@/actions/App/Http/Controllers/OrderController'
import { edit } from '@/routes/account'

defineOptions({ layout: AppLayout })

const form = useForm({})
</script>

<template>
  <h1>Dashboard</h1>
  <OrderRow :order="{ id: 1, name: 'First' }" />
  <Link :href="route('orders.index')">All orders</Link>
  <Link :href="edit.url()">My account</Link>
  <button @click="form.post(store.url())">New order</button>
  <Form v-bind="store.form()">
    <button type="submit">Place order</button>
  </Form>
  <Link :href="route(name)">Dynamic route</Link>
</template>
