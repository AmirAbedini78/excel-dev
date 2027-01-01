<template>
  <SorResourceView
    resource-name="asset-events"
    index-route="accounting-asset-event-index"
    title-fallback="رویداد دارایی"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'asset_id', label: 'دارایی' },
  { key: 'event_type', label: 'نوع' },
  { key: 'event_date', label: 'تاریخ' },
  { key: 'amount', label: 'مبلغ' }
]
</script>
