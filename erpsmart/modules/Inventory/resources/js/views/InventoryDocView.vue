<template>
  <SorResourceView
    resource-name="inventory-docs"
    index-route="inventory-inventory-doc-index"
    title-fallback="سند انبار"
    :fields="fields"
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
</script>
