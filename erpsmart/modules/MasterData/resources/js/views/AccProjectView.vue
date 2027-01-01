<template>
  <SorResourceView
    resource-name="acc-projects"
    index-route="masterdata-acc-project-index"
    title-fallback="پروژه"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'code', label: 'کد' },
  { key: 'name', label: 'نام' },
  { key: 'status', label: 'وضعیت' },
  { key: 'active', label: 'فعال' }
]
</script>
