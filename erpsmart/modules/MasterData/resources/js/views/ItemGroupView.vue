<template>
  <SorResourceView
    resource-name="item-groups"
    index-route="masterdata-item-group-index"
    title-fallback="گروه کالا"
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
