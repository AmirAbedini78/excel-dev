<template>
  <MainLayout>
    <ShellCompanyBar @ready="load" />
    <IAlert v-if="error" variant="danger" class="mb-4">
      <IAlertBody>{{ error }}</IAlertBody>
    </IAlert>
    <p v-else-if="loading" class="text-sm">در حال خواندن…</p>

    <template v-else-if="data && mode === 'snapshot'">
      <h2 class="mb-4 text-lg font-semibold">{{ data.snapshot?.company?.name || 'شرکت' }}</h2>
      <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <RouterLink v-for="(value, key) in data.snapshot?.counts || {}" :key="key" :to="targets[key] || '/assistant'">
          <ICard>
            <ICardBody>
              <p class="text-sm text-neutral-500">{{ labels[key] || key }}</p>
              <p class="mt-1 text-2xl font-semibold">{{ format(value) }}</p>
            </ICardBody>
          </ICard>
        </RouterLink>
        <ICard>
          <ICardBody>
            <p class="text-sm text-neutral-500">جمع فروش ثبت‌شده</p>
            <p class="mt-1 text-2xl font-semibold">{{ format(data.snapshot?.totals?.sales) }}</p>
          </ICardBody>
        </ICard>
        <ICard>
          <ICardBody>
            <p class="text-sm text-neutral-500">جمع خرید ثبت‌شده</p>
            <p class="mt-1 text-2xl font-semibold">{{ format(data.snapshot?.totals?.purchases) }}</p>
          </ICardBody>
        </ICard>
      </div>
    </template>

    <template v-else-if="data">
      <ICard class="mb-6">
        <ICardHeader>
          <ICardHeading>مهارت‌های دستیار ({{ format(skills.length) }})</ICardHeading>
        </ICardHeader>
        <ICardBody>
          <div class="grid gap-3 md:grid-cols-2">
            <div v-for="skill in skills" :key="skill.id" class="rounded-md border border-neutral-200 p-3 dark:border-neutral-700">
              <p class="font-medium">{{ skill.title }}</p>
              <p class="text-xs text-neutral-500">{{ skill.category_title }}</p>
              <p class="mt-1 text-sm">{{ skill.description }}</p>
            </div>
          </div>
        </ICardBody>
      </ICard>
      <ICard>
        <ICardHeader>
          <ICardHeading>ابزارهای خواندنی</ICardHeading>
        </ICardHeader>
        <ICardBody>
          <ul class="space-y-2 text-sm">
            <li v-for="tool in data.catalog || []" :key="tool.name">
              <code dir="ltr">{{ tool.name }}</code> — {{ tool.description }}
            </li>
          </ul>
        </ICardBody>
      </ICard>
    </template>
  </MainLayout>
</template>

<script setup>
import { computed, ref } from 'vue'

import ShellCompanyBar from '@/AiBridge/components/ShellCompanyBar.vue'
import { useShellScope } from '@/AiBridge/composables/useShellScope'

defineProps({ mode: { type: String, required: true } })

const { scopeParams } = useShellScope()
const data = ref(null)
const loading = ref(false)
const error = ref('')
const skills = computed(() => data.value?.capabilities?.skills || [])

const labels = { parties: 'طرف‌حساب', items: 'کالا', vouchers: 'سند', purchases: 'خرید', sales: 'فروش', checks: 'چک' }
const targets = {
  parties: '/parties',
  items: '/items',
  vouchers: '/vouchers',
  purchases: '/purchase-docs',
  sales: '/sales-docs',
  checks: '/acc-checks',
}

function format(value) {
  return Number(value || 0).toLocaleString('fa-IR')
}

async function load(ready) {
  data.value = null
  error.value = ''
  if (!ready) return
  loading.value = true
  try {
    const response = await Innoclapps.request('/aibridge/operations', { params: scopeParams() })
    data.value = response.data
  } catch (err) {
    error.value = err?.response?.data?.message || err?.response?.data?.error || 'خواندن اطلاعات ناموفق بود.'
  } finally {
    loading.value = false
  }
}
</script>
