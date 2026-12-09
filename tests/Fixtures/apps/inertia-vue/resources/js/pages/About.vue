<template>
  <div>
    <inertia-link href="/" class="logo">Home</inertia-link>
    <button @click="$inertia.post('/orders')">Order now</button>
    <button @click="order">Order by method</button>
  </div>
</template>

<script>
export default {
  methods: {
    order() {
      this.$inertia.post('/orders', {}, { only: ['orders'] })
    },
  },
}
</script>
