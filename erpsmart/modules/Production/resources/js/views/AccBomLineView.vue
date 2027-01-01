<template>
  <SorResourceView
    resource-name="acc-bom-lines"
    index-route="production-acc-bom-line-index"
    title-fallback="سطر فرمول"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'bom_id', label: 'فرمول' },
  { key: 'material_item_id', label: 'ماده' },
  { key: 'quantity', label: 'مقدار' },
  { key: 'waste_percent', label: 'ضایعات' },
  { key: 'stage_no', label: 'مرحله' }
]
</script>
