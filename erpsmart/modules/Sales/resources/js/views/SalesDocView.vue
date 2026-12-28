<template>
  <SorResourceView
    resource-name="sales-docs"
    index-route="sales-salesdoc-index"
    title-fallback="سند فروش"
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
  { key: 'workflow_status', label: 'وضعیت' },
  { key: 'taxpayer_status', label: 'سامانه مؤدیان' }
]
</script>
