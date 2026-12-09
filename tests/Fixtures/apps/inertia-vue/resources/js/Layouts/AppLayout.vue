<script setup>
import { Link } from '@inertiajs/vue3'
</script>

<template>
  <nav>
    <Link :href="route('home')">Home</Link>
    <Link :href="route('orders.index')">Orders</Link>
  </nav>
  <main><slot /></main>
</template>
