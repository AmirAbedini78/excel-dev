<template>
  <SorResourceView
    resource-name="cash-transactions"
    index-route="treasury-cash-transaction-index"
    title-fallback="گردش خزانه"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'transaction_no', label: 'شماره' },
  { key: 'transaction_date', label: 'تاریخ' },
  { key: 'direction', label: 'جهت' },
  { key: 'amount', label: 'مبلغ' },
  { key: 'method', label: 'روش' },
  { key: 'status', label: 'وضعیت' }
]
</script>
