<template>
  <SorResourceView
    resource-name="production-plans"
    index-route="production-production-plan-index"
    title-fallback="برنامه تولید"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'bom_id', label: 'فرمول' },
  { key: 'warehouse_id', label: 'انبار' },
  { key: 'planned_qty', label: 'مقدار' },
  { key: 'target_date', label: 'موعد' },
  { key: 'status', label: 'وضعیت' }
]
</script>
