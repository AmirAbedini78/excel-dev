<template>
  <SorResourceView
    resource-name="workflow-cases"
    index-route="workflow-workflow-case-index"
    title-fallback="پرونده فرآیند"
    :fields="fields"
    related-name="workflow-events"
    related-title="رویدادها"
    :related-columns="relatedColumns"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'code', label: 'کد' },
  { key: 'title', label: 'عنوان' },
  { key: 'status', label: 'وضعیت' },
  { key: 'current_step', label: 'گام جاری' },
  { key: 'amount', label: 'مبلغ' }
]
const relatedColumns = [
  { key: 'step_no', label: 'گام' }, { key: 'action', label: 'اقدام' }, { key: 'next_status', label: 'وضعیت بعد' }
]

</script>
