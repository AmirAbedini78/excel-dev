<template>
  <SorResourceView
    resource-name="vendor-bills"
    index-route="purchasing-vendor-bill-index"
    title-fallback="صورتحساب تأمین‌کننده"
    :fields="fields"
    related-name="vendor-bill-lines"
    related-title="سطرهای صورتحساب"
    :related-columns="relatedColumns"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'supplier_invoice_no', label: 'شماره تأمین‌کننده' },
  { key: 'invoice_date', label: 'تاریخ' },
  { key: 'purchase_order_id', label: 'سفارش' },
  { key: 'total_amount', label: 'مبلغ' },
  { key: 'status', label: 'وضعیت' },
  { key: 'canonical_doc_id', label: 'فاکتور خرید پیش‌نویس' },
  { key: 'review_note', label: 'یادداشت بررسی' }
]
const relatedColumns = [
  { key: 'item_id', label: 'کالا' },
  { key: 'quantity', label: 'مقدار' },
  { key: 'line_total', label: 'مبلغ' }
]
</script>
