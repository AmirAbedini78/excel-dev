<template>
  <SorResourceView
    resource-name="company-profiles"
    index-route="masterdata-company-profile-index"
    title-fallback="پروفایل شرکت"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'trade_name', label: 'نام تجاری' },
  { key: 'activity_type', label: 'نوع فعالیت' },
  { key: 'tax_office_name', label: 'اداره مالیات' },
  { key: 'taxpayer_connection_status', label: 'وضعیت سامانه مؤدیان' }
]
</script>
