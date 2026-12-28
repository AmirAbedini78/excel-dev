<template>
  <SorResourceView
    resource-name="mf-material-issues"
    index-route="production-mf-material-issue-index"
    title-fallback="حواله مواد"
    :fields="fields"
    related-name="mf-material-issue-lines"
    related-title="سطرهای حواله مواد"
    :related-columns="relatedColumns"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'issue_no', label: 'شماره' },
  { key: 'production_order_id', label: 'دستور' },
  { key: 'warehouse_id', label: 'انبار' }
]
const relatedColumns = [
  { key: 'component_item_id', label: 'جزء' }, { key: 'quantity', label: 'مقدار' }
]

</script>
