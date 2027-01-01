<template>
  <SorResourceView
    resource-name="trade-shipments"
    index-route="trade-trade-shipment-index"
    title-fallback="محموله"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'shipment_no', label: 'شماره' },
  { key: 'trade_case_id', label: 'پرونده' },
  { key: 'mode', label: 'روش' },
  { key: 'status', label: 'وضعیت' },
  { key: 'eta', label: 'ETA' }
]
</script>
