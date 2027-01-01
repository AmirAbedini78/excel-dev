<template>
  <SorResourceView
    resource-name="acc-warehouses"
    index-route="inventory-accwarehouse-index"
    title-fallback="انبار عملیاتی"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'code', label: 'کد' },
  { key: 'name', label: 'نام' },
  { key: 'warehouse_type', label: 'نوع' },
  { key: 'active', label: 'فعال' }
]
</script>
