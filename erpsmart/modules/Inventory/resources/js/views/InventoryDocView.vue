<template>
  <SorResourceView
    resource-name="inventory-docs"
    index-route="inventory-inventory-doc-index"
    title-fallback="سند انبار"
    :fields="fields"
    related-name="inventory-lines"
    related-title="سطرهای سند انبار"
    :related-columns="relatedColumns"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'document_no', label: 'شماره' },
  { key: 'doc_type', label: 'نوع' },
  { key: 'document_date', label: 'تاریخ' },
  { key: 'status', label: 'وضعیت' }
]
const relatedColumns = [
  { key: 'line_no', label: 'ردیف' },
  { key: 'item_id', label: 'کالا' },
  { key: 'quantity', label: 'مقدار' }
]
</script>
