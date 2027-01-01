<template>
  <SorResourceView
    resource-name="voucher-lines"
    index-route="accounting-voucher-line-index"
    title-fallback="سطر دفتر"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'voucher_id', label: 'سند' },
  { key: 'line_no', label: 'ردیف' },
  { key: 'account_id', label: 'حساب' },
  { key: 'description', label: 'شرح' },
  { key: 'debit', label: 'بدهکار' },
  { key: 'credit', label: 'بستانکار' }
]
</script>
