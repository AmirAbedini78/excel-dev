<template>
  <SorResourceView
    resource-name="crm-activities"
    index-route="partycrm-crm-activity-index"
    title-fallback="فعالیت طرف‌حساب"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'activity_no', label: 'شماره' },
  { key: 'subject', label: 'موضوع' },
  { key: 'party_id', label: 'طرف‌حساب' },
  { key: 'activity_type', label: 'نوع' },
  { key: 'status', label: 'وضعیت' },
  { key: 'activity_date', label: 'تاریخ' }
]
</script>
