<template>
  <SorResourceView
    resource-name="purchase-docs"
    index-route="purchasing-purchase-doc-index"
    title-fallback="سند خرید"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'document_no', label: 'شماره' },
  { key: 'doc_type', label: 'نوع' },
  { key: 'document_date', label: 'تاریخ' },
  { key: 'net_total', label: 'مبلغ' },
  { key: 'workflow_status', label: 'وضعیت' }
]
</script>
