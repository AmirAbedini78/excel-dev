<template>
  <SorResourceView
    resource-name="period-closes"
    index-route="accounting-period-close-index"
    title-fallback="بستن دوره"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'period_key', label: 'دوره' },
  { key: 'close_type', label: 'نوع' },
  { key: 'status', label: 'وضعیت' }
]
</script>
