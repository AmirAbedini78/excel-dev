<template>
  <SorResourceView
    resource-name="mf-qc-events"
    index-route="production-mf-qc-event-index"
    title-fallback="رویداد کیفیت"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'production_order_id', label: 'دستور' },
  { key: 'decision', label: 'تصمیم' },
  { key: 'quantity', label: 'مقدار' }
]
</script>
