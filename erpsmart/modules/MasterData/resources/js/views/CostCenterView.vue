<template>
  <SorResourceView
    resource-name="cost-centers"
    index-route="masterdata-cost-center-index"
    title-fallback="مرکز هزینه"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'code', label: 'کد' },
  { key: 'name', label: 'نام' },
  { key: 'active', label: 'فعال' }
]
</script>
