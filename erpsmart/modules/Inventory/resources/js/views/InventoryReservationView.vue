<template>
  <SorResourceView
    resource-name="inventory-reservations"
    index-route="inventory-inventory-reservation-index"
    title-fallback="رزرو موجودی"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'item_id', label: 'کالا' },
  { key: 'warehouse_id', label: 'انبار' },
  { key: 'quantity', label: 'مقدار' },
  { key: 'status', label: 'وضعیت' }
]
</script>
