<template>
  <SorResourceView
    resource-name="acc-production-orders"
    index-route="production-acc-production-order-index"
    title-fallback="دستور تولید صنعتی"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'order_no', label: 'شماره' },
  { key: 'product_item_id', label: 'محصول' },
  { key: 'planned_qty', label: 'برنامه' },
  { key: 'actual_qty', label: 'واقعی' },
  { key: 'status', label: 'وضعیت' },
  { key: 'actual_total_cost', label: 'بهای تمام‌شده' }
]
</script>
