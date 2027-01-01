<template>
  <MainLayout>
    <ShellCompanyBar @ready="onScopeReady" />

    <div class="mx-auto max-w-6xl" dir="rtl">
      <CrmDeskNav />
      <ICard class="mb-6">
        <ICardBody>
          <h1 class="mb-2 text-xl font-semibold">صف پیگیری</h1>
          <p class="mb-4 text-sm text-neutral-600">پیگیری‌های باز طرف‌حساب دفتر تا هفت روز آینده، شامل عقب‌افتاده‌ها.</p>
          <p v-if="error" class="text-sm text-danger-600">{{ error }}</p>
          <p v-else-if="loading">در حال خواندن از هسته اکسل‌دو…</p>
          <template v-else-if="payload">
            <dl class="mb-4 grid gap-3 sm:grid-cols-3">
              <div>
                <dt class="text-sm text-neutral-500">عقب‌افتاده</dt>
                <dd class="font-medium">{{ payload.overdue_count }}</dd>
              </div>
              <div>
                <dt class="text-sm text-neutral-500">امروز</dt>
                <dd class="font-medium">{{ payload.today_count }}</dd>
              </div>
              <div>
                <dt class="text-sm text-neutral-500">آینده</dt>
                <dd class="font-medium">{{ payload.upcoming_count }}</dd>
              </div>
            </dl>
            <p v-if="payload.empty" class="text-sm text-neutral-500">{{ payload.empty_message }}</p>
            <div v-else class="overflow-x-auto">
              <table class="w-full text-sm">
                <thead>
                  <tr>
                    <th class="border-b border-neutral-200 px-2 py-2 text-start font-medium">سررسید</th>
                    <th class="border-b border-neutral-200 px-2 py-2 text-start font-medium">مشتری</th>
                    <th class="border-b border-neutral-200 px-2 py-2 text-start font-medium">موضوع</th>
                    <th class="border-b border-neutral-200 px-2 py-2 text-start font-medium">وضعیت</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="row in payload.rows" :key="row.id">
                    <td class="border-b border-neutral-100 px-2 py-2">{{ dateLabel(row.due_date) }}</td>
                    <td class="border-b border-neutral-100 px-2 py-2">
                      <RouterLink class="underline" :to="`/crm-customers/${row.party_id}`">{{ row.party_name }}</RouterLink>
                    </td>
                    <td class="border-b border-neutral-100 px-2 py-2">{{ row.subject }}</td>
                    <td class="border-b border-neutral-100 px-2 py-2">{{ bucketLabel(row.bucket) }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </template>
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
import { bucketLabel, dateLabel, errorLabels } from '../crmFormat'

const loading = ref(false)
const error = ref('')
const payload = ref(null)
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
    const { data } = await Innoclapps.request('/crm/followups', { params: scope.value })
    if (current !== requestId) return
    if (!data?.ok) {
      error.value = errorLabels[data?.error] || 'خواندن صف پیگیری ناموفق بود.'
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

function onScopeReady(ready, nextScope) {
  scope.value = ready && nextScope ? nextScope : null
  load()
}
</script>
