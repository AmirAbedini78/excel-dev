<template>
  <SorResourceView
    resource-name="acc-units"
    index-route="masterdata-acc-unit-index"
    title-fallback="واحد"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'code', label: 'کد' },
  { key: 'name', label: 'نام' },
  { key: 'decimal_places', label: 'اعشار' },
  { key: 'active', label: 'فعال' }
]
</script>
