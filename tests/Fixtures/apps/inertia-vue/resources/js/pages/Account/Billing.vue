<script setup>
import { Form } from '@inertiajs/vue3'
</script>

<template>
  <Form action="/orders" method="post">
    <button type="submit">Pay</button>
  </Form>
</template>
