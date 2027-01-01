<template>
  <SorResourceView
    resource-name="fiscal-years"
    index-route="masterdata-fiscal-year-index"
    title-fallback="سال مالی"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'title', label: 'عنوان' },
  { key: 'start_date', label: 'شروع' },
  { key: 'end_date', label: 'پایان' },
  { key: 'status', label: 'وضعیت' },
  { key: 'is_active', label: 'فعال' }
]
</script>
