<template>
  <div dir="rtl" class="p-6">
    <p>این مسیر سازگاری است. صفحه بومی جایگزین شده و در حال انتقال است.</p>
  </div>
</template>

<script setup>
import { onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'

const route = useRoute()
const router = useRouter()

const nativeBySection = {
  master: '/parties',
  accounting: '/trial-balance-lines',
  inventory: '/inventory-positions',
  sales: '/sales-docs',
  treasury: '/cash-accounts',
  purchasing: '/purchase-docs',
  production: '/manufacturing',
  manufacturing: '/manufacturing',
  trade: '/trading',
  trading: '/trading',
  workflows: '/workflow-studio',
  p2p: '/p2p-match',
  industrial: '/employees',
  crm: '/crm-opportunities',
  costing: '/costing-reports',
  bi: '/bi-reports',
  ai: '/assistant',
  proposals: '/ai-proposals',
  agent: '/assistant',
}

onMounted(() => {
  const section = String(route.params.section || 'agent')
  router.replace(nativeBySection[section] || '/assistant')
})
</script>
