<template>
  <SorResourceView
    resource-name="stock-movements"
    index-route="inventory-stock-movement-index"
    title-fallback="حرکت کالا"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'movement_date', label: 'تاریخ' },
  { key: 'movement_type', label: 'نوع' },
  { key: 'direction', label: 'جهت' },
  { key: 'item_id', label: 'کالا' },
  { key: 'warehouse_id', label: 'انبار' },
  { key: 'quantity', label: 'مقدار' },
  { key: 'status', label: 'وضعیت' }
]
</script>
