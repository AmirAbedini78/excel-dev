<template>
  <SorResourceView
    resource-name="mf-order-bom-snapshots"
    index-route="production-mf-order-bom-snapshot-index"
    title-fallback="سطر عکس فرمول"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'production_order_id', label: 'دستور' },
  { key: 'line_no', label: 'ردیف' },
  { key: 'component_item_id', label: 'جزء' },
  { key: 'required_qty', label: 'نیاز' },
  { key: 'issued_qty', label: 'صادره' }
]
</script>
