<template>
  <SorResourceView
    resource-name="crm-party-contacts"
    index-route="partycrm-crm-party-contact-index"
    title-fallback="مخاطب طرف‌حساب"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'full_name', label: 'نام' },
  { key: 'party_id', label: 'طرف‌حساب' },
  { key: 'job_title', label: 'سمت' },
  { key: 'mobile', label: 'موبایل' },
  { key: 'is_primary', label: 'اصلی' }
]
</script>
