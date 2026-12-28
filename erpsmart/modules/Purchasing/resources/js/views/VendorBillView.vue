<template>
  <SorResourceView
    resource-name="vendor-bills"
    index-route="purchasing-vendor-bill-index"
    title-fallback="صورتحساب تأمین‌کننده"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'supplier_invoice_no', label: 'شماره تأمین‌کننده' },
  { key: 'invoice_date', label: 'تاریخ' },
  { key: 'purchase_order_id', label: 'سفارش' },
  { key: 'total_amount', label: 'مبلغ' },
  { key: 'status', label: 'وضعیت' }
]
</script>
