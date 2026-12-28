<template>
  <SorResourceView
    resource-name="chart-accounts"
    index-route="accounting-chart-account-index"
    title-fallback="سرفصل حساب"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'code', label: 'کد' },
  { key: 'name', label: 'نام' },
  { key: 'account_type', label: 'نوع' },
  { key: 'nature', label: 'ماهیت' },
  { key: 'allow_posting', label: 'قابل ثبت' },
  { key: 'active', label: 'فعال' }
]
</script>
