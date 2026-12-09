<script>
import { Link, router } from '@inertiajs/vue3'

export default {
    components: { Link },
    props: { order: Object },
    methods: {
        remove() {
            router.delete(`/orders/${this.order.id}`)
        },
        invoice() {
            router.get('/orders/' + this.order.id + '/invoice')
        },
    },
}
</script>

<template>
  <div>
    <button @click="remove">Delete order</button>
    <button @click="invoice">Invoice</button>
  </div>
</template>
