<template>
  <SorResourceView
    resource-name="vouchers"
    index-route="accounting-voucher-index"
    title-fallback="سند حسابداری"
    :fields="fields"
    related-name="voucher-lines"
    related-title="سطرهای دفتر"
    :related-columns="relatedColumns"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'voucher_no', label: 'شماره' },
  { key: 'voucher_date', label: 'تاریخ' },
  { key: 'voucher_type', label: 'نوع' },
  { key: 'status', label: 'وضعیت' },
  { key: 'total_debit', label: 'بدهکار' },
  { key: 'total_credit', label: 'بستانکار' }
]
const relatedColumns = [
  { key: 'line_no', label: 'ردیف' },
  { key: 'account_id', label: 'حساب' },
  { key: 'debit', label: 'بدهکار' },
  { key: 'credit', label: 'بستانکار' }
]
</script>
