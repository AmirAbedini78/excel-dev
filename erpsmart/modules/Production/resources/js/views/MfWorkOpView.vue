<template>
  <SorResourceView
    resource-name="mf-work-ops"
    index-route="production-mf-work-op-index"
    title-fallback="عملیات کارگاهی"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'production_order_id', label: 'دستور' },
  { key: 'op_type', label: 'نوع' },
  { key: 'minutes', label: 'دقیقه' },
  { key: 'output_qty', label: 'خروجی' }
]
</script>
