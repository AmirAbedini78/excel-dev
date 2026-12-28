<template>
  <SorResourceView
    resource-name="payroll-lines"
    index-route="accounting-payroll-line-index"
    title-fallback="سطر حقوق"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'payroll_run_id', label: 'دوره' },
  { key: 'employee_id', label: 'کارمند' },
  { key: 'work_days', label: 'روز کارکرد' },
  { key: 'net_amount', label: 'خالص' }
]
</script>
