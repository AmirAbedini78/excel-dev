<template>
  <SorResourceView
    resource-name="parties"
    index-route="masterdata-party-index"
    title-fallback="طرف‌حساب"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'code', label: 'کد' },
  { key: 'name', label: 'نام' },
  { key: 'party_type', label: 'نوع' },
  { key: 'national_id', label: 'شناسه ملی' },
  { key: 'economic_code', label: 'کد اقتصادی' },
  { key: 'mobile', label: 'موبایل' },
  { key: 'phone', label: 'تلفن' },
  { key: 'credit_limit', label: 'سقف اعتبار' },
  { key: 'active', label: 'فعال' }
]
</script>
