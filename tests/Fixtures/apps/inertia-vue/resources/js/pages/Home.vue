<script setup>
import { computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'

const next = computed(() => '/orders')

function goAbout() {
    router.visit('/about')
}
</script>

<template>
  <h1>Home</h1>
  <Link href="/orders">Orders</Link>
  <Link :href="next">Next</Link>
  <button @click="goAbout">About us</button>
</template>
