<template>
  <SorResourceView
    resource-name="sales-delivery-lines"
    index-route="sales-sales-delivery-line-index"
    title-fallback="سطر حواله فروش"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'delivery_id', label: 'حواله' },
  { key: 'item_id', label: 'کالا' },
  { key: 'quantity', label: 'مقدار' }
]
</script>
