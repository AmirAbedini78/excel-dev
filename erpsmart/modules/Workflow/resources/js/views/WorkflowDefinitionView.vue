<template>
  <SorResourceView
    resource-name="workflow-definitions"
    index-route="workflow-workflow-definition-index"
    title-fallback="تعریف فرآیند"
    :fields="fields"
    related-name="workflow-steps"
    related-title="گام‌ها"
    :related-columns="relatedColumns"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'code', label: 'کد' },
  { key: 'title', label: 'عنوان' },
  { key: 'category', label: 'دسته' },
  { key: 'status', label: 'وضعیت' }
]
const relatedColumns = [
  { key: 'step_no', label: 'گام' }, { key: 'title', label: 'عنوان' }, { key: 'due_hours', label: 'مهلت ساعت' }
]

</script>
