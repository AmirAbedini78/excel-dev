<template>
  <MainLayout>
    <ShellCompanyBar @ready="onScopeReady" />

    <div class="mx-auto max-w-6xl" dir="rtl">
      <ICard class="mb-6">
        <ICardBody>
          <h1 class="mb-2 text-xl font-semibold">تنظیمات ماژول حسابداری</h1>
          <p class="mb-4 text-sm text-neutral-600">
            مقادیر از جدول acc_module_settings شرکت فعال خوانده و با نویسنده دامنه ذخیره می‌شوند.
            تغییر کنترل بالانس سند روی ثبت سند نامتراز اثر می‌گذارد. نرخ قانونی یا مالیاتی ساخته نمی‌شود.
          </p>
          <p v-if="error" class="text-sm text-danger-600">{{ error }}</p>
          <p v-else-if="loading">در حال خواندن تنظیمات از هسته اکسل‌دو…</p>
          <template v-else-if="payload">
            <div class="mb-4 flex flex-wrap gap-2">
              <button
                v-for="section in payload.sections"
                :key="section.key"
                type="button"
                class="rounded-md border px-3 py-1 text-sm"
                :class="section.key === currentSection ? 'border-primary-500 bg-primary-50' : 'border-neutral-300'"
                @click="currentSection = section.key"
              >
                {{ section.label }}
              </button>
            </div>
            <p v-if="payload.empty" class="text-sm text-neutral-500">{{ payload.empty_message }}</p>
            <form v-else class="grid gap-3 sm:grid-cols-2" @submit.prevent="save">
              <label v-for="row in visibleSettings" :key="row.setting_key" class="flex flex-col gap-1 text-sm">
                <span>{{ row.label }}</span>
                <select
                  v-if="row.control_type === 'bool'"
                  v-model="form[row.setting_key]"
                  class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-600 dark:bg-neutral-900"
                  :disabled="!canSave || saving"
                >
                  <option value="1">بله</option>
                  <option value="0">خیر</option>
                </select>
                <select
                  v-else-if="row.control_type === 'select'"
                  v-model="form[row.setting_key]"
                  class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-600 dark:bg-neutral-900"
                  :disabled="!canSave || saving"
                >
                  <option v-for="(label, value) in row.options" :key="value" :value="String(value)">{{ label }}</option>
                </select>
                <input
                  v-else
                  v-model="form[row.setting_key]"
                  :type="row.control_type === 'number' ? 'number' : 'text'"
                  class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-600 dark:bg-neutral-900"
                  :disabled="!canSave || saving"
                />
                <small v-if="row.updated_at" class="text-neutral-500">آخرین ذخیره: {{ dateLabel(row.updated_at) }}</small>
              </label>
              <p v-if="!visibleSettings.length" class="text-sm text-neutral-500 sm:col-span-2">در این بخش تنظیمی ثبت نشده است.</p>
              <div class="sm:col-span-2">
                <IButton v-if="canSave" type="submit" variant="primary" text="ذخیره تنظیمات" :disabled="saving" />
                <p v-if="notice" class="mt-2 text-sm">{{ notice }}</p>
              </div>
            </form>
          </template>
        </ICardBody>
      </ICard>
    </div>
  </MainLayout>
</template>

<script setup>
import { computed, reactive, ref } from 'vue'

import ShellCompanyBar from '@/AiBridge/components/ShellCompanyBar.vue'
import { shellErrorMessage } from '@/AiBridge/composables/shellPermission'
import { useShellScope } from '@/AiBridge/composables/useShellScope'
import { displayDate } from '@/Core/utils/jalali'

const loading = ref(false)
const saving = ref(false)
const error = ref('')
const notice = ref('')
const payload = ref(null)
const currentSection = ref('accounting')
const form = reactive({})
const scope = ref(null)
const { scopeError } = useShellScope()
let requestId = 0

const canSave = computed(() => Boolean(payload.value?.can_save) && !payload.value?.empty)
const visibleSettings = computed(() =>
  (payload.value?.settings || []).filter(row => row.section_key === currentSection.value)
)

function dateLabel(value) {
  const raw = String(value || '')
  const day = raw.slice(0, 10)
  return displayDate(day) || raw
}

function fillForm(settings) {
  Object.keys(form).forEach(key => delete form[key])
  for (const row of settings || []) {
    form[row.setting_key] = String(row.value_text ?? '')
  }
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
  notice.value = ''
  if (!scope.value) {
    loading.value = false
    error.value = scopeError.value || 'برای دیدن تنظیمات و گزارش‌ها یک شرکت نگاشت‌شده انتخاب کنید.'
    return
  }

  loading.value = true
  try {
    const { data } = await Innoclapps.request('/accounting/settings', { params: scope.value })
    if (current !== requestId) return
    if (!data?.ok) {
      error.value = data?.message || shellErrorMessage(data?.error, 'خواندن تنظیمات حسابداری ناموفق بود.')
      return
    }
    payload.value = data
    fillForm(data.settings)
  } catch (err) {
    if (current !== requestId) return
    error.value = errorText(err, 'خواندن تنظیمات حسابداری ناموفق بود.')
  } finally {
    if (current === requestId) loading.value = false
  }
}

async function save() {
  if (!scope.value || !canSave.value) return
  saving.value = true
  notice.value = ''
  error.value = ''
  try {
    const { data } = await Innoclapps.request().put('/accounting/settings', {
      ...scope.value,
      settings: { ...form },
    })
    if (!data?.ok) {
      error.value = data?.message || 'ذخیره تنظیمات انجام نشد.'
      return
    }
    notice.value = 'تنظیمات حسابداری ذخیره شد.'
    payload.value = { ...payload.value, settings: data.settings, voucher_balance_control: data.voucher_balance_control }
    fillForm(data.settings)
  } catch (err) {
    error.value = errorText(err, 'ذخیره تنظیمات انجام نشد.')
  } finally {
    saving.value = false
  }
}

function onScopeReady(ready, nextScope) {
  scope.value = ready && nextScope ? nextScope : null
  load()
}
</script>
