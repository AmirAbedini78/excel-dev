<template>
  <SorResourceView
    resource-name="workflow-steps"
    index-route="workflow-workflow-step-index"
    title-fallback="گام فرآیند"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'definition_id', label: 'تعریف' },
  { key: 'step_no', label: 'گام' },
  { key: 'title', label: 'عنوان' },
  { key: 'due_hours', label: 'مهلت ساعت' }
]
</script>
