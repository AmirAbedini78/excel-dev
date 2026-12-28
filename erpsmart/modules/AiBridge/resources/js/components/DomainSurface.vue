<template>
  <MainLayout>
    <ShellCompanyBar @ready="onScopeReady" />

    <div class="mx-auto max-w-6xl" dir="rtl">
      <ICard class="mb-6">
        <ICardBody>
          <h1 class="mb-2 text-xl font-semibold">{{ title }}</h1>
          <p class="mb-4 text-sm text-neutral-600">{{ description }}</p>
          <p v-if="error" class="text-sm text-danger-600">{{ error }}</p>
          <p v-else-if="loading">در حال خواندن از هسته اکسل‌دو…</p>
          <p v-else-if="payload?.unavailable" class="text-sm text-danger-600">
            خواندن این سطح ممکن نشد: {{ payload.reason }}
          </p>
          <template v-else-if="payload">
            <dl class="mb-4 grid gap-3 sm:grid-cols-4">
              <div v-for="item in payload.summary" :key="item.label">
                <dt class="text-sm text-neutral-500">{{ item.label }}</dt>
                <dd class="font-medium">{{ display(item.value) }}</dd>
              </div>
            </dl>
            <p v-if="empty" class="mb-3 text-sm text-neutral-500">برای این شرکت رکوردی در هسته نیست.</p>
            <ul class="list-inside list-disc text-sm text-neutral-500">
              <li v-for="note in payload.notes" :key="note">{{ note }}</li>
            </ul>
          </template>
        </ICardBody>
      </ICard>

      <template v-if="payload && !payload.unavailable && !empty">
        <ICard v-for="section in payload.sections" :key="section.key" class="mb-6">
          <ICardBody>
            <h2 class="mb-3 text-lg font-semibold">{{ section.title }}</h2>
            <p v-if="!section.rows.length" class="text-sm text-neutral-500">ردیفی وجود ندارد.</p>
            <div v-else class="overflow-x-auto">
              <table class="w-full text-sm">
                <thead>
                  <tr>
                    <th
                      v-for="col in section.columns"
                      :key="col.key"
                      class="border-b border-neutral-200 px-2 py-2 text-start font-medium"
                    >
                      {{ col.label }}
                    </th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(row, index) in section.rows" :key="index">
                    <td v-for="col in section.columns" :key="col.key" class="border-b border-neutral-100 px-2 py-2">
                      {{ display(row[col.key]) }}
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </ICardBody>
        </ICard>
      </template>
    </div>
  </MainLayout>
</template>

<script setup>
import { computed, ref } from 'vue'

import ShellCompanyBar from './ShellCompanyBar.vue'

const props = defineProps({
  title: { type: String, required: true },
  description: { type: String, required: true },
  kind: { type: String, required: true },
})

const loading = ref(false)
const error = ref('')
const payload = ref(null)
let requestId = 0

const empty = computed(() => !(payload.value?.sections || []).some(section => section.rows.length > 0))

const errorLabels = {
  permission_denied: 'نقش کاربر نگاشت‌شده در هسته اجازه مشاهده این گزارش را ندارد.',
  erpsmart_permission_denied: 'اجازه مشاهده این گزارش را ندارید.',
  scope_unmapped: 'نگاشت فعال کاربر به شرکت اکسل ثبت نشده است.',
}

function display(value) {
  if (value === null || value === undefined || value === '') return '—'
  if (typeof value === 'boolean') return value ? 'بله' : 'خیر'
  return value
}

async function onScopeReady(ready, scope) {
  const current = ++requestId
  payload.value = null
  error.value = ''
  if (!ready || !scope) {
    loading.value = false
    error.value = 'شرکت نگاشت‌شده انتخاب نشده است.'
    return
  }

  loading.value = true
  try {
    const { data } = await Innoclapps.request('/aibridge/surfaces/' + props.kind, { params: scope })
    if (current !== requestId) return
    if (!data?.ok) {
      error.value = errorLabels[data?.error] || 'خواندن سطح دامنه ناموفق بود.'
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
</script>
