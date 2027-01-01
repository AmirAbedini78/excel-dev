<template>
  <SorResourceView
    resource-name="mf-fg-receipts"
    index-route="production-mf-fg-receipt-index"
    title-fallback="رسید محصول"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'receipt_no', label: 'شماره' },
  { key: 'production_order_id', label: 'دستور' },
  { key: 'warehouse_id', label: 'انبار' },
  { key: 'quantity', label: 'مقدار' }
]
</script>
