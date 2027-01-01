<template>
  <SorResourceView
    resource-name="inventory-positions"
    index-route="inventory-inventoryposition-index"
    title-fallback="موجودی کالا"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'code', label: 'کد' },
  { key: 'name', label: 'نام' },
  { key: 'on_hand', label: 'موجودی' },
  { key: 'reserved', label: 'رزرو' },
  { key: 'available', label: 'قابل دسترس' },
  { key: 'min_stock', label: 'حداقل' }
]
</script>
