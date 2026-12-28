<template>
  <SorResourceView
    resource-name="sales-deliveries"
    index-route="sales-sales-delivery-index"
    title-fallback="حواله فروش"
    :fields="fields"
    related-name="sales-delivery-lines"
    related-title="سطرهای حواله"
    :related-columns="relatedColumns"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'delivery_no', label: 'شماره' },
  { key: 'delivery_date', label: 'تاریخ' },
  { key: 'sales_doc_id', label: 'سند فروش' },
  { key: 'status', label: 'وضعیت' }
]
const relatedColumns = [
  { key: 'item_id', label: 'کالا' },
  { key: 'quantity', label: 'مقدار' }
]
</script>
