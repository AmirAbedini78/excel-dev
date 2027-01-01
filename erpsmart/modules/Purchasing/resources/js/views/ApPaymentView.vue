<template>
  <SorResourceView
    resource-name="ap-payments"
    index-route="purchasing-ap-payment-index"
    title-fallback="پرداخت بدهی"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'payment_no', label: 'شماره' },
  { key: 'payment_date', label: 'تاریخ' },
  { key: 'amount', label: 'مبلغ' },
  { key: 'unallocated_amount', label: 'مانده تخصیص‌نیافته' },
  { key: 'status', label: 'وضعیت' },
  { key: 'settlement_label', label: 'وضعیت تسویه' },
  { key: 'payment_method', label: 'روش' }
]
</script>
