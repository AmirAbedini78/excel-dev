<template>
  <SorResourceView
    resource-name="inventory-lines"
    index-route="inventory-inventory-line-index"
    title-fallback="سطر سند انبار"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'inventory_doc_id', label: 'سند' },
  { key: 'line_no', label: 'ردیف' },
  { key: 'item_id', label: 'کالا' },
  { key: 'quantity', label: 'مقدار' }
]
</script>
