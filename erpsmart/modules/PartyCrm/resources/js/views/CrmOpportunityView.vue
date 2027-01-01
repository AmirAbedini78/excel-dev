<template>
  <SorResourceView
    resource-name="crm-opportunities"
    index-route="partycrm-crm-opportunity-index"
    title-fallback="فرصت طرف‌حساب"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'opportunity_no', label: 'شماره' },
  { key: 'title', label: 'عنوان' },
  { key: 'party_id', label: 'طرف‌حساب' },
  { key: 'stage', label: 'مرحله' },
  { key: 'status', label: 'وضعیت' },
  { key: 'amount_irr', label: 'مبلغ' }
]
</script>
