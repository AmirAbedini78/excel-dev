<template>
  <SorResourceView
    resource-name="mf-production-orders"
    index-route="production-mf-production-order-index"
    title-fallback="دستور ساخت"
    :fields="fields"
    related-name="mf-order-bom-snapshots"
    related-title="عکس فرمول دستور"
    :related-columns="relatedColumns"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'order_no', label: 'شماره' },
  { key: 'bom_code', label: 'فرمول' },
  { key: 'planned_qty', label: 'برنامه' },
  { key: 'received_fg_qty', label: 'رسید محصول' },
  { key: 'status', label: 'وضعیت' }
]
const relatedColumns = [
  { key: 'line_no', label: 'ردیف' }, { key: 'component_item_id', label: 'جزء' }, { key: 'required_qty', label: 'نیاز' }, { key: 'issued_qty', label: 'صادره' }
]

</script>
