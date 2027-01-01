<template>
  <SorResourceView
    resource-name="production-bom-lines"
    index-route="production-production-bom-line-index"
    title-fallback="سطر فرمول ساخت"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'bom_id', label: 'فرمول' },
  { key: 'line_no', label: 'ردیف' },
  { key: 'component_item_id', label: 'جزء' },
  { key: 'quantity_per', label: 'مقدار' },
  { key: 'scrap_percent', label: 'ضایعات' }
]
</script>
