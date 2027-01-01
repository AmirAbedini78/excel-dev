<template>
  <MainLayout>
    <ShellCompanyBar @ready="onScopeReady" />

    <div class="mx-auto max-w-6xl" dir="rtl">
      <ICard class="mb-6">
        <ICardBody>
          <h1 class="mb-2 text-xl font-semibold">{{ title }}</h1>
          <p class="mb-4 text-sm text-neutral-600">{{ description }}</p>
          <p
            v-if="readOnlyCockpit"
            class="mb-4 rounded border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900"
          >
            فقط مشاهده — هیچ عملیات ثبت یا جهش از میز دامنه اجرا نمی‌شود.
          </p>
          <p v-if="error" class="text-sm text-danger-600">{{ error }}</p>
          <p v-else-if="loading">در حال خواندن از هسته اکسل‌دو…</p>
          <p v-else-if="payload?.unavailable" class="text-sm text-danger-600">
            خواندن این سطح ممکن نشد: {{ payload.reason }}
          </p>
          <template v-else-if="payload">
            <dl class="mb-4 grid gap-3 sm:grid-cols-4">
              <div v-for="item in payload.summary" :key="item.label">
                <dt class="text-sm text-neutral-500">{{ item.label }}</dt>
                <dd class="font-medium">{{ display(item.value, item.label) }}</dd>
              </div>
            </dl>
            <p v-if="empty" class="mb-3 text-sm text-neutral-500">برای این شرکت رکوردی در هسته نیست.</p>
            <ul class="list-inside list-disc text-sm text-neutral-500">
              <li v-for="note in payload.notes" :key="note">{{ note }}</li>
            </ul>
          </template>
        </ICardBody>
      </ICard>

      <ICard v-if="kind === 'p2p'" class="mb-6">
        <ICardBody>
          <h2 class="mb-2 text-lg font-semibold">سیاست تطبیق شرکت</h2>
          <p class="mb-4 text-sm text-neutral-600">
            ذخیره سیاست دفتر، موجودی یا صندوق را جابه‌جا نمی‌کند. اجبار تطبیق فقط وقتی ماژول تطبیق فعال باشد مسیر فاکتور کالایی دستی را می‌بندد.
          </p>
          <p v-if="policyError" class="mb-3 text-sm text-danger-600">{{ policyError }}</p>
          <form v-else class="space-y-3" @submit.prevent="savePolicy">
            <label class="flex items-center gap-2 text-sm">
              <input v-model="enforce" type="checkbox" :disabled="!canSave || saving" />
              اجبار تطبیق سه‌طرفه برای فاکتور کالایی
            </label>
            <label class="flex items-center gap-2 text-sm">
              <input v-model="allowService" type="checkbox" :disabled="!canSave || saving" />
              اجازه فاکتور خدمات دستی
            </label>
            <p class="text-sm text-neutral-500">ماژول تطبیق: {{ moduleEnabled ? 'فعال' : 'خاموش' }}</p>
            <IButton v-if="canSave" type="submit" variant="primary" text="ذخیره سیاست" :disabled="saving" />
            <p v-if="notice" class="text-sm">{{ notice }}</p>
          </form>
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
                      {{ display(row[col.key], col.key) }}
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

import { displayDate, looksLikeDateField } from '@/Core/utils/jalali'

import { useShellScope } from '../composables/useShellScope'

import ShellCompanyBar from './ShellCompanyBar.vue'

const props = defineProps({
  title: { type: String, required: true },
  description: { type: String, required: true },
  kind: { type: String, required: true },
})

const loading = ref(false)
const error = ref('')
const { scopeError } = useShellScope()
const payload = ref(null)
const policyError = ref('')
const notice = ref('')
const saving = ref(false)
const canSave = ref(false)
const enforce = ref(true)
const allowService = ref(true)
const moduleEnabled = ref(false)
let requestId = 0

const empty = computed(() => !(payload.value?.sections || []).some(section => section.key !== 'policy' && section.rows.length > 0))

const readOnlyCockpit = computed(() => props.kind.endsWith('_cockpit'))

const errorLabels = {
  permission_denied: 'نقش کاربر نگاشت‌شده در هسته اجازه مشاهده این رکوردها را ندارد.',
  erpsmart_permission_denied: 'مجوز ErpSmart برای مشاهده این بخش را ندارید.',
  scope_unmapped: 'نگاشت فعال کاربر به شرکت اکسل ثبت نشده است.',
  scope_required: 'برای دیدن رکوردها یک شرکت نگاشت‌شده انتخاب کنید.',
  membership_revoked: 'عضویت کاربر نگاشت‌شده در فضای کاری لغو شده است.',
  company_forbidden: 'شرکت نگاشت‌شده در دسترس نیست.',
  actor_inactive: 'بازیگر نگاشت‌شده غیرفعال است.',
  workspace_inactive: 'فضای کاری نگاشت‌شده غیرفعال است.',
}

function display(value, key = '') {
  if (value === null || value === undefined || value === '') return '—'
  if (typeof value === 'boolean') return value ? 'بله' : 'خیر'
  if (looksLikeDateField(key, value) || (typeof value === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(value))) {
    return displayDate(value) || value
  }
  return value
}

async function loadPolicy() {
  if (props.kind !== 'p2p') return
  policyError.value = ''
  try {
    const { data } = await Innoclapps.request('/aibridge/p2p/policy')
    const policy = data.policy || {}
    enforce.value = Number(policy.enforce_goods_match) === 1
    allowService.value = Number(policy.allow_service_manual) === 1
    moduleEnabled.value = Number(policy.module_enabled) === 1
    canSave.value = Boolean(data.can_save)
  } catch (e) {
    policyError.value = e?.response?.data?.message || 'خواندن سیاست تطبیق ممکن نشد.'
  }
}

async function savePolicy() {
  saving.value = true
  notice.value = ''
  policyError.value = ''
  try {
    await Innoclapps.request().post('/aibridge/p2p/policy', {
      enforce_goods_match: enforce.value ? 1 : 0,
      allow_service_manual: allowService.value ? 1 : 0,
    })
    notice.value = 'سیاست تطبیق ذخیره شد.'
    await loadPolicy()
  } catch (e) {
    policyError.value = e?.response?.data?.message || e?.response?.data?.errors?.form?.[0] || 'ذخیره سیاست انجام نشد.'
  } finally {
    saving.value = false
  }
}

async function onScopeReady(ready, scope) {
  const current = ++requestId
  payload.value = null
  error.value = ''
  if (!ready || !scope) {
    loading.value = false
    error.value = scopeError.value || errorLabels.scope_required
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
    await loadPolicy()
  } catch (err) {
    if (current !== requestId) return
    error.value = errorLabels[err?.response?.data?.error] || 'ارتباط با هسته برقرار نشد.'
  } finally {
    if (current === requestId) loading.value = false
  }
}
</script>
