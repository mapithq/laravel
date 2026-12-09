<script setup>
import { Link } from '@inertiajs/vue3'
import StatusBadge from '@/Components/StatusBadge.vue'

defineProps({ order: Object })
</script>

<template>
  <div>
    <Link :href="route('orders.show', order.id)">{{ order.name }}</Link>
    <StatusBadge />
  </div>
</template>
