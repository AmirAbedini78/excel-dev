<template>
  <SorResourceView
    resource-name="inventory-receipt-lines"
    index-route="inventory-inventory-receipt-line-index"
    title-fallback="سطر رسید انبار"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'receipt_id', label: 'رسید' },
  { key: 'line_no', label: 'ردیف' },
  { key: 'item_id', label: 'کالا' },
  { key: 'received_qty', label: 'دریافتی' },
  { key: 'accepted_qty', label: 'پذیرفته' }
]
</script>
