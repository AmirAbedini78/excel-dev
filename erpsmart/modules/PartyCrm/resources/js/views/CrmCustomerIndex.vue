<template>
  <MainLayout>
    <ShellCompanyBar @ready="onScopeReady" />

    <div class="mx-auto max-w-6xl" dir="rtl">
      <CrmDeskNav />
      <ICard class="mb-6">
        <ICardBody>
          <h1 class="mb-2 text-xl font-semibold">مشتری ۳۶۰</h1>
          <p class="mb-4 text-sm text-neutral-600">
            جستجو روی طرف‌حساب دفتر. این صفحه از مخاطبین ErpSmart در مسیر contacts جدا است.
          </p>
          <form class="mb-4 flex flex-col gap-2 sm:flex-row" @submit.prevent="search">
            <input
              v-model="query"
              class="w-full rounded-md border border-neutral-300 px-3 py-2"
              placeholder="نام، کد، موبایل..."
            />
            <IButton type="submit" variant="primary" text="جستجو" />
          </form>
          <p v-if="error" class="text-sm text-danger-600">{{ error }}</p>
          <p v-else-if="loading">در حال خواندن از هسته اکسل‌دو…</p>
          <p v-else-if="payload?.empty" class="text-sm text-neutral-500">{{ payload.empty_message }}</p>
          <div v-else-if="payload" class="overflow-x-auto">
            <table class="w-full text-sm">
              <thead>
                <tr>
                  <th class="border-b border-neutral-200 px-2 py-2 text-start font-medium">کد</th>
                  <th class="border-b border-neutral-200 px-2 py-2 text-start font-medium">مشتری</th>
                  <th class="border-b border-neutral-200 px-2 py-2 text-start font-medium">موبایل</th>
                  <th class="border-b border-neutral-200 px-2 py-2 text-start font-medium">سقف اعتبار</th>
                  <th class="border-b border-neutral-200 px-2 py-2 text-start font-medium"></th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="row in payload.rows" :key="row.id">
                  <td class="border-b border-neutral-100 px-2 py-2">{{ row.code || '—' }}</td>
                  <td class="border-b border-neutral-100 px-2 py-2">{{ row.name }}</td>
                  <td class="border-b border-neutral-100 px-2 py-2">{{ row.mobile || '—' }}</td>
                  <td class="border-b border-neutral-100 px-2 py-2">{{ money(row.credit_limit) }}</td>
                  <td class="border-b border-neutral-100 px-2 py-2">
                    <RouterLink class="underline" :to="`/crm-customers/${row.id}`">مشتری ۳۶۰</RouterLink>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </ICardBody>
      </ICard>
    </div>
  </MainLayout>
</template>

<script setup>
import { ref } from 'vue'

import ShellCompanyBar from '@/AiBridge/components/ShellCompanyBar.vue'
import { useShellScope } from '@/AiBridge/composables/useShellScope'

import CrmDeskNav from '../components/CrmDeskNav.vue'
import { errorLabels, money } from '../crmFormat'

const loading = ref(false)
const error = ref('')
const payload = ref(null)
const query = ref('')
const scope = ref(null)
const { scopeError } = useShellScope()
let requestId = 0

async function load() {
  const current = ++requestId
  payload.value = null
  error.value = ''
  if (!scope.value) {
    loading.value = false
    error.value = scopeError.value || errorLabels.scope_required
    return
  }

  loading.value = true
  try {
    const { data } = await Innoclapps.request('/crm/customers', {
      params: { ...scope.value, q: query.value },
    })
    if (current !== requestId) return
    if (!data?.ok) {
      error.value = errorLabels[data?.error] || 'خواندن فهرست مشتری ناموفق بود.'
      return
    }
    payload.value = data.result
  } catch (err) {
    if (current !== requestId) return
    error.value = errorLabels[err?.response?.data?.error] || 'ارتباط با هسته برقرار نشد.'
  } finally {
    if (current === requestId) loading.value = false
  }
}

function search() {
  load()
}

function onScopeReady(ready, nextScope) {
  scope.value = ready && nextScope ? nextScope : null
  load()
}
</script>
