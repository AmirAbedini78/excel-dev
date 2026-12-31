<template>
  <SorResourceView
    resource-name="sales-docs"
    index-route="sales-salesdoc-index"
    title-fallback="سند فروش"
    :fields="fields"
    related-name="sales-lines"
    related-title="سطرهای فروش"
    :related-columns="relatedColumns"
  >
    <template #default="{ resource }">
      <SalesO2cPanel v-if="resource?.id" :sales-doc-id="resource.id" />
    </template>
  </SorResourceView>
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

import SalesO2cPanel from './SalesO2cPanel.vue'

const fields = [
  { key: 'document_no', label: 'شماره' },
  { key: 'doc_type', label: 'نوع' },
  { key: 'document_date', label: 'تاریخ' },
  { key: 'total_before_discount', label: 'جمع قبل از تخفیف' },
  { key: 'discount_total', label: 'تخفیف' },
  { key: 'tax_total', label: 'مالیات' },
  { key: 'net_total', label: 'مبلغ خالص' },
  { key: 'open_amount', label: 'مانده باز' },
  { key: 'workflow_status', label: 'وضعیت' },
  { key: 'settlement_label', label: 'وضعیت تسویه' },
  { key: 'taxpayer_status', label: 'سامانه مؤدیان' },
]
const relatedColumns = [
  { key: 'line_no', label: 'ردیف' },
  { key: 'item_id', label: 'کالا' },
  { key: 'description', label: 'شرح' },
  { key: 'quantity', label: 'مقدار' },
  { key: 'line_total', label: 'مبلغ' },
]
</script>