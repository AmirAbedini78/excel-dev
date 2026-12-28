<template>
  <SorResourceView
    resource-name="trade-costs"
    index-route="trade-trade-cost-index"
    title-fallback="هزینه بازرگانی"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'trade_case_id', label: 'پرونده' },
  { key: 'cost_type', label: 'نوع' },
  { key: 'basis', label: 'مبنا' },
  { key: 'amount_irr', label: 'مبلغ ریال' },
  { key: 'status', label: 'وضعیت' }
]
</script>
