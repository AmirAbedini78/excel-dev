<template>
  <SorResourceView
    resource-name="fixed-assets"
    index-route="accounting-fixed-asset-index"
    title-fallback="دارایی ثابت"
    :fields="fields"
    related-name="asset-events"
    related-title="رویدادهای دارایی"
    :related-columns="relatedColumns"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'asset_no', label: 'شماره' },
  { key: 'title', label: 'عنوان' },
  { key: 'asset_group', label: 'گروه' },
  { key: 'acquisition_cost', label: 'بهای تمام‌شده' },
  { key: 'status', label: 'وضعیت' }
]
const relatedColumns = [
  { key: 'event_type', label: 'نوع' }, { key: 'event_date', label: 'تاریخ' }, { key: 'amount', label: 'مبلغ' }
]

</script>
