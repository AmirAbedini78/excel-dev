<template>
  <SorResourceView
    resource-name="ar-receipts"
    index-route="sales-ar-receipt-index"
    title-fallback="دریافت مطالبات"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'receipt_no', label: 'شماره' },
  { key: 'receipt_date', label: 'تاریخ' },
  { key: 'amount', label: 'مبلغ' },
  { key: 'unallocated_amount', label: 'مانده تخصیص‌نیافته' },
  { key: 'status', label: 'وضعیت' },
  { key: 'settlement_label', label: 'وضعیت تسویه' },
  { key: 'payment_method', label: 'روش' }
]
</script>
