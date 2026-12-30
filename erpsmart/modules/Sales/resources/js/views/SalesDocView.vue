<template>
  <SorResourceView
    resource-name="sales-docs"
    index-route="sales-salesdoc-index"
    title-fallback="سند فروش"
    :fields="fields"
    related-name="sales-lines"
    related-title="سطرهای فروش"
    :related-columns="relatedColumns"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'document_no', label: 'شماره' },
  { key: 'doc_type', label: 'نوع' },
  { key: 'document_date', label: 'تاریخ' },
  { key: 'net_total', label: 'مبلغ' },
  { key: 'open_amount', label: 'مانده باز' },
  { key: 'workflow_status', label: 'وضعیت' },
  { key: 'settlement_label', label: 'وضعیت تسویه' },
  { key: 'taxpayer_status', label: 'سامانه مؤدیان' }
]
const relatedColumns = [
  { key: 'line_no', label: 'ردیف' },
  { key: 'item_id', label: 'کالا' },
  { key: 'description', label: 'شرح' },
  { key: 'quantity', label: 'مقدار' },
  { key: 'line_total', label: 'مبلغ' }
]
</script>
