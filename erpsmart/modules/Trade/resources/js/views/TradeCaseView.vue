<template>
  <SorResourceView
    resource-name="trade-cases"
    index-route="trade-trade-case-index"
    title-fallback="پرونده بازرگانی"
    :fields="fields"
    :related-groups="relatedGroups"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'case_no', label: 'شماره' },
  { key: 'purchase_doc_id', label: 'سند خرید' },
  { key: 'incoterm', label: 'اینکوترمز' },
  { key: 'currency_code', label: 'ارز' },
  { key: 'status', label: 'وضعیت' },
  { key: 'clearance_status', label: 'ترخیص' },
  { key: 'customs_declaration_no', label: 'شماره اظهارنامه' },
  { key: 'customs_office', label: 'گمرک' }
]
const relatedGroups = [
  {
    name: 'trade-shipments',
    title: 'محموله‌ها',
    columns: [
      { key: 'shipment_no', label: 'شماره' },
      { key: 'mode', label: 'روش' },
      { key: 'status', label: 'وضعیت' },
      { key: 'eta', label: 'ETA' }
    ]
  },
  {
    name: 'trade-costs',
    title: 'هزینه‌ها',
    columns: [
      { key: 'cost_type', label: 'نوع' },
      { key: 'basis', label: 'مبنا' },
      { key: 'amount_irr', label: 'مبلغ ریال' },
      { key: 'status', label: 'وضعیت' }
    ]
  },
  {
    name: 'trade-milestones',
    title: 'نقاط عطف',
    columns: [
      { key: 'milestone_type', label: 'نوع' },
      { key: 'planned_date', label: 'برنامه' },
      { key: 'actual_date', label: 'واقعی' },
      { key: 'status', label: 'وضعیت' }
    ]
  }
]
</script>
