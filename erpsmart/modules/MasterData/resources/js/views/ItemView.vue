<template>
  <SorResourceView
    resource-name="items"
    index-route="masterdata-item-index"
    title-fallback="کالا"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'code', label: 'کد' },
  { key: 'name', label: 'نام' },
  { key: 'item_type', label: 'نوع' },
  { key: 'barcode', label: 'بارکد' },
  { key: 'purchase_price_1', label: 'قیمت خرید' },
  { key: 'min_stock', label: 'حداقل موجودی' },
  { key: 'max_stock', label: 'حداکثر موجودی' },
  { key: 'active', label: 'فعال' }
]
</script>
