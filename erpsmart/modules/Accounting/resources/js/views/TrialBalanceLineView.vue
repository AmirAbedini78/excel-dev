<template>
  <SorResourceView
    resource-name="trial-balance-lines"
    index-route="accounting-trialbalanceline-index"
    title-fallback="سطر تراز"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'code', label: 'کد' },
  { key: 'name', label: 'نام' },
  { key: 'account_type', label: 'نوع' },
  { key: 'debit', label: 'بدهکار' },
  { key: 'credit', label: 'بستانکار' },
  { key: 'balance', label: 'مانده' },
  { key: 'as_of_date', label: 'تا تاریخ' }
]
</script>
