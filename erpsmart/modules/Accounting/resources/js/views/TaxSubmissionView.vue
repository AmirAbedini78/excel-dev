<template>
  <SorResourceView
    resource-name="tax-submissions"
    index-route="accounting-tax-submission-index"
    title-fallback="ارسال مالیاتی"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'submission_type', label: 'نوع' },
  { key: 'period_key', label: 'دوره' },
  { key: 'status', label: 'وضعیت' },
  { key: 'external_reference', label: 'مرجع' }
]
</script>
