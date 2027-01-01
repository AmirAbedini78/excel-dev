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
          <p class="mb-3 text-sm text-neutral-500">
            {{ data.skills_note || 'فهرست مهارت‌های AiCapabilityRegistry با مجوز کاربر نگاشت‌شده فیلتر می‌شود. دیدن مهارت مجوز اضافه نمی‌دهد. مهارت‌های پیشنهاد فقط در کاتالوگ‌اند و اجرا نمی‌شوند.' }}
          </p>
          <p v-if="!skills.length" class="text-sm text-neutral-500">
            {{ data.skills_empty_message || 'مهارتی با مجوز فعلی شما در کاتالوگ نیست.' }}
          </p>
          <div v-else class="grid gap-3 md:grid-cols-2">
            <div v-for="skill in skills" :key="skill.id" class="rounded-md border border-neutral-200 p-3 dark:border-neutral-700">
              <p class="font-medium">{{ skill.title }}</p>
              <p class="text-xs text-neutral-500">{{ skill.category_title }} — {{ skill.risk_label || (skill.risk === 'proposal' ? 'پیشنهاد؛ اجرا نمی‌شود' : 'خواندنی') }}</p>
              <p class="mt-1 text-sm">{{ skill.description }}</p>
            </div>
          </div>
        </ICardBody>
      </ICard>
      <ICard class="mb-6">
        <ICardHeader>
          <ICardHeading>ابزارهای خواندنی</ICardHeading>
        </ICardHeader>
        <ICardBody>
          <p v-if="!(data.catalog || []).length" class="text-sm text-neutral-500">ابزار خواندنی در کاتالوگ نیست.</p>
          <ul v-else class="space-y-2 text-sm">
            <li v-for="tool in data.catalog || []" :key="tool.name">
              <code dir="ltr">{{ tool.name }}</code> — {{ tool.description }}
            </li>
          </ul>
        </ICardBody>
      </ICard>
      <ICard>
        <ICardHeader>
          <ICardHeading>برش اعلام‌شده ابزار خواندنی</ICardHeading>
        </ICardHeader>
        <ICardBody>
          <p class="mb-3 text-sm">{{ readCut.note || 'برش اعلام‌شده ابزار خواندنی هنوز خوانده نشده است.' }}</p>
          <p v-if="!(readCut.excluded_read_tools || []).length" class="text-sm text-neutral-500">فهرست ابزار خواندنی خارج از allowlist خالی است یا هسته وصل نیست.</p>
          <ul v-else class="space-y-1 text-sm">
            <li v-for="name in readCut.excluded_read_tools" :key="name">
              <code dir="ltr">{{ name }}</code>
            </li>
          </ul>
          <p class="mt-3 text-sm text-neutral-500">ابزار نوشتنی و پیشنهادی روی allowlist خواندن نیست و از این صفحه اجرا نمی‌شود.</p>
        </ICardBody>
      </ICard>
    </template>
  </MainLayout>
</template>

<script setup>
import { computed, ref } from 'vue'

import ShellCompanyBar from '@/AiBridge/components/ShellCompanyBar.vue'
import { shellErrorMessage } from '@/AiBridge/composables/shellPermission'
import { useShellScope } from '@/AiBridge/composables/useShellScope'

defineProps({ mode: { type: String, required: true } })

const { scopeParams } = useShellScope()
const data = ref(null)
const loading = ref(false)
const error = ref('')
const skills = computed(() => data.value?.skills || data.value?.capabilities?.skills || [])
const readCut = computed(() => data.value?.read_cut || { note: '', excluded_read_tools: [] })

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
    error.value = err?.response?.data?.message
      || shellErrorMessage(err?.response?.data?.error, err?.response?.status === 403 ? 'مجوز دیدن قابلیت‌های دستیار را ندارید.' : 'خواندن اطلاعات ناموفق بود.')
  } finally {
    loading.value = false
  }
}
</script>
