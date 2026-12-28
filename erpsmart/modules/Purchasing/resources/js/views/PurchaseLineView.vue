<template>
  <SorResourceView
    resource-name="purchase-lines"
    index-route="purchasing-purchase-line-index"
    title-fallback="سطر خرید"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'purchase_doc_id', label: 'سند' },
  { key: 'line_no', label: 'ردیف' },
  { key: 'item_id', label: 'کالا' },
  { key: 'description', label: 'شرح' },
  { key: 'quantity', label: 'مقدار' },
  { key: 'line_total', label: 'مبلغ' }
]
</script>
