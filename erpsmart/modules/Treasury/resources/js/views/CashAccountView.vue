<template>
  <SorResourceView
    resource-name="cash-accounts"
    index-route="treasury-cashaccount-index"
    title-fallback="حساب خزانه"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'code', label: 'کد' },
  { key: 'name', label: 'نام' },
  { key: 'account_kind', label: 'نوع' },
  { key: 'bank_name', label: 'بانک' },
  { key: 'account_no', label: 'شماره حساب' },
  { key: 'iban', label: 'شبا' },
  { key: 'opening_balance', label: 'مانده افتتاحیه' },
  { key: 'active', label: 'فعال' }
]
</script>
