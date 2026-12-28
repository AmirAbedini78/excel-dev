<template>
  <SorResourceView
    resource-name="acc-checks"
    index-route="treasury-acccheck-index"
    title-fallback="چک"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'check_no', label: 'شماره چک' },
  { key: 'direction', label: 'جهت' },
  { key: 'amount', label: 'مبلغ' },
  { key: 'due_date', label: 'سررسید' },
  { key: 'status', label: 'وضعیت' }
]
</script>
