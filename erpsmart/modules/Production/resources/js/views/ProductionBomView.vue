<template>
  <SorResourceView
    resource-name="production-boms"
    index-route="production-production-bom-index"
    title-fallback="فرمول ساخت"
    :fields="fields"
    related-name="production-bom-lines"
    related-title="اجزای فرمول"
    :related-columns="relatedColumns"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'code', label: 'کد' },
  { key: 'revision', label: 'نسخه' },
  { key: 'output_item_id', label: 'محصول' },
  { key: 'output_qty', label: 'مقدار خروجی' },
  { key: 'status', label: 'وضعیت' }
]
const relatedColumns = [
  { key: 'line_no', label: 'ردیف' }, { key: 'component_item_id', label: 'جزء' }, { key: 'quantity_per', label: 'مقدار' }, { key: 'scrap_percent', label: 'ضایعات' }
]

</script>
