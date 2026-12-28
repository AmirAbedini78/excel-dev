<template>
  <SorResourceView
    resource-name="trade-milestones"
    index-route="trade-trade-milestone-index"
    title-fallback="نقطه عطف"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'trade_case_id', label: 'پرونده' },
  { key: 'milestone_type', label: 'نوع' },
  { key: 'planned_date', label: 'برنامه' },
  { key: 'actual_date', label: 'واقعی' },
  { key: 'status', label: 'وضعیت' }
]
</script>
