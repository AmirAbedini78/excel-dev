<template>
  <SorResourceView
    resource-name="workflow-events"
    index-route="workflow-workflow-event-index"
    title-fallback="رویداد فرآیند"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'case_id', label: 'پرونده' },
  { key: 'step_no', label: 'گام' },
  { key: 'action', label: 'اقدام' },
  { key: 'previous_status', label: 'وضعیت قبل' },
  { key: 'next_status', label: 'وضعیت بعد' }
]
</script>
