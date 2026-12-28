<template>
  <SorResourceView
    resource-name="mf-scrap-events"
    index-route="production-mf-scrap-event-index"
    title-fallback="ضایعات ساخت"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'production_order_id', label: 'دستور' },
  { key: 'quantity', label: 'مقدار' },
  { key: 'reason', label: 'دلیل' }
]
</script>
