<template>
  <MainLayout>
    <ShellCompanyBar @ready="onScopeReady" />

    <div class="mx-auto max-w-6xl" dir="rtl">
      <ICard class="mb-6">
        <ICardBody>
          <h1 class="mb-2 text-xl font-semibold">خرید به تفکیک طرف حساب</h1>
          <p class="mb-4 text-sm text-neutral-600">
            جمع خرید اسناد شرکت فعال. این گزارش دفتر، موجودی یا صندوق را نمی‌نویسد و نرخ قانونی اختراع نمی‌کند.
          </p>
          <p v-if="error" class="text-sm text-danger-600">{{ error }}</p>
          <p v-else-if="loading">در حال خواندن گزارش از هسته اکسل‌دو…</p>
          <template v-else-if="payload">
            <p v-if="payload.empty" class="text-sm text-neutral-500">{{ payload.empty_message }}</p>
            <div v-else class="overflow-x-auto">
              <table class="w-full text-sm">
                <thead>
                  <tr>
                    <th class="border-b border-neutral-200 px-2 py-2 text-start font-medium">طرف حساب</th>
                    <th class="border-b border-neutral-200 px-2 py-2 text-start font-medium">تعداد سند</th>
                    <th class="border-b border-neutral-200 px-2 py-2 text-start font-medium">جمع خرید</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="row in payload.rows" :key="row.party_id + '-' + row.name">
                    <td class="border-b border-neutral-100 px-2 py-2">{{ row.name }}</td>
                    <td class="border-b border-neutral-100 px-2 py-2">{{ row.doc_count }}</td>
                    <td class="border-b border-neutral-100 px-2 py-2">{{ money(row.total) }}</td>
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
import { shellErrorMessage } from '@/AiBridge/composables/shellPermission'
import { useShellScope } from '@/AiBridge/composables/useShellScope'
import { faDigits } from '@/Core/utils/jalali'

const loading = ref(false)
const error = ref('')
const payload = ref(null)
const scope = ref(null)
const { scopeError } = useShellScope()
let requestId = 0

function money(value) {
  const amount = Number(value || 0)
  return `${faDigits(amount.toLocaleString('en-US'))} ریال`
}

function errorText(err, fallback) {
  return err?.response?.data?.message
    || shellErrorMessage(err?.response?.data?.error, '')
    || fallback
}

async function load() {
  const current = ++requestId
  payload.value = null
  error.value = ''
  if (!scope.value) {
    loading.value = false
    error.value = scopeError.value || 'برای دیدن تنظیمات و گزارش‌ها یک شرکت نگاشت‌شده انتخاب کنید.'
    return
  }

  loading.value = true
  try {
    const { data } = await Innoclapps.request('/accounting/purchase-by-party', { params: scope.value })
    if (current !== requestId) return
    if (!data?.ok) {
      error.value = data?.message || shellErrorMessage(data?.error, 'خواندن گزارش خرید طرف حساب ناموفق بود.')
      return
    }
    payload.value = data
  } catch (err) {
    if (current !== requestId) return
    error.value = errorText(err, 'خواندن گزارش خرید طرف حساب ناموفق بود.')
  } finally {
    if (current === requestId) loading.value = false
  }
}

function onScopeReady(ready, nextScope) {
  scope.value = ready && nextScope ? nextScope : null
  load()
}
</script>
