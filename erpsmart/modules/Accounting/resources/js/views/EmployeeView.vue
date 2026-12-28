<template>
  <SorResourceView
    resource-name="employees"
    index-route="accounting-employee-index"
    title-fallback="کارمند"
    :fields="fields"
  />
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'personnel_no', label: 'شماره پرسنلی' },
  { key: 'first_name', label: 'نام' },
  { key: 'last_name', label: 'نام خانوادگی' },
  { key: 'employment_type', label: 'نوع استخدام' },
  { key: 'active', label: 'فعال' }
]
</script>
