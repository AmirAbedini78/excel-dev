<template>
  <SorResourceView
    resource-name="mf-material-issue-lines"
    index-route="production-mf-material-issue-line-index"
    title-fallback="سطر حواله مواد"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'issue_id', label: 'حواله' },
  { key: 'component_item_id', label: 'جزء' },
  { key: 'quantity', label: 'مقدار' }
]
</script>
