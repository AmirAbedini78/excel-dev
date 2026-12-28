<template>
  <SorResourceView
    resource-name="inventory-receipts"
    index-route="inventory-inventory-receipt-index"
    title-fallback="رسید انبار"
    :fields="fields"
    related-name="inventory-receipt-lines"
    related-title="سطرهای رسید"
    :related-columns="relatedColumns"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'receipt_no', label: 'شماره' },
  { key: 'receipt_date', label: 'تاریخ' },
  { key: 'warehouse_id', label: 'انبار' },
  { key: 'source_type', label: 'منبع' },
  { key: 'status', label: 'وضعیت' }
]
const relatedColumns = [
  { key: 'line_no', label: 'ردیف' },
  { key: 'item_id', label: 'کالا' },
  { key: 'received_qty', label: 'دریافتی' },
  { key: 'accepted_qty', label: 'پذیرفته' }
]
</script>
