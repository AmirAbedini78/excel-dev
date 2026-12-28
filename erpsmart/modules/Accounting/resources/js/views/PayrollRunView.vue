<template>
  <SorResourceView
    resource-name="payroll-runs"
    index-route="accounting-payroll-run-index"
    title-fallback="دوره حقوق"
    :fields="fields"
    related-name="payroll-lines"
    related-title="سطرهای حقوق"
    :related-columns="relatedColumns"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'period_key', label: 'دوره' },
  { key: 'title', label: 'عنوان' },
  { key: 'status', label: 'وضعیت' },
  { key: 'gross_total', label: 'ناخالص' },
  { key: 'net_total', label: 'خالص' }
]
const relatedColumns = [
  { key: 'employee_id', label: 'کارمند' }, { key: 'work_days', label: 'روز کارکرد' }, { key: 'net_amount', label: 'خالص' }
]

</script>
