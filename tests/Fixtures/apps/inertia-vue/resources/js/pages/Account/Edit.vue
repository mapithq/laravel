<script setup>
import { useForm, router } from '@inertiajs/vue3'

const form = useForm({ email: '' })

function save() {
    form.put('/account')
}

const reorder = () => router.visit('/orders', { method: 'post' })
</script>

<template>
  <form @submit.prevent="save">
    <input v-model="form.email" />
    <button type="submit">Save changes</button>
  </form>
  <button @click="reorder">Reorder</button>
  <button @click="router.get('/about')">About</button>
</template>
