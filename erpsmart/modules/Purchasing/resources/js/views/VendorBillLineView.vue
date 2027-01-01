<template>
  <SorResourceView
    resource-name="vendor-bill-lines"
    index-route="purchasing-vendor-bill-line-index"
    title-fallback="سطر صورتحساب تأمین‌کننده"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'bill_id', label: 'صورتحساب' },
  { key: 'item_id', label: 'کالا' },
  { key: 'quantity', label: 'مقدار' },
  { key: 'line_total', label: 'مبلغ' }
]
</script>
