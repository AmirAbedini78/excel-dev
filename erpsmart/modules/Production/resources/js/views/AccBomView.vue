<template>
  <SorResourceView
    resource-name="acc-boms"
    index-route="production-acc-bom-index"
    title-fallback="فرمول صنعتی"
    :fields="fields"
    related-name="acc-bom-lines"
    related-title="سطرهای فرمول"
    :related-columns="relatedColumns"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'code', label: 'کد' },
  { key: 'name', label: 'نام' },
  { key: 'version_no', label: 'نسخه' },
  { key: 'product_item_id', label: 'محصول' },
  { key: 'output_qty', label: 'مقدار خروجی' },
  { key: 'active', label: 'فعال' }
]
const relatedColumns = [
  { key: 'stage_no', label: 'مرحله' }, { key: 'material_item_id', label: 'ماده' }, { key: 'quantity', label: 'مقدار' }, { key: 'waste_percent', label: 'ضایعات' }
]

</script>
