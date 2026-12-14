<script setup>
import { Link } from '@inertiajs/vue3'

defineProps({ locale: String })
</script>

<template>
  <h1>Home</h1>
  <Link href="/fr/offers">Offers in French</Link>
  <Link :href="`/${locale}/offers`">Offers</Link>
</template>
