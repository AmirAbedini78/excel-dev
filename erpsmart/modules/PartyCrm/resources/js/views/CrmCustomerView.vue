<template>
  <MainLayout>
    <ShellCompanyBar @ready="onScopeReady" />

    <div class="mx-auto max-w-6xl" dir="rtl">
      <CrmDeskNav />
      <ICard class="mb-6">
        <ICardBody>
          <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
              <h1 class="text-xl font-semibold">{{ payload?.party?.name || 'مشتری ۳۶۰' }}</h1>
              <p class="text-sm text-neutral-600">
                {{ payload?.party?.code || '—' }} • طرف‌حساب دفتر، جدا از مخاطبین ErpSmart
              </p>
            </div>
            <RouterLink class="text-sm underline" to="/crm-customers">بازگشت به جستجو</RouterLink>
          </div>
          <p v-if="error" class="text-sm text-danger-600">{{ error }}</p>
          <p v-else-if="loading">در حال خواندن از هسته اکسل‌دو…</p>
          <template v-else-if="payload">
            <dl class="mb-6 grid gap-3 sm:grid-cols-3">
              <div>
                <dt class="text-sm text-neutral-500">مانده</dt>
                <dd class="font-medium">{{ money(payload.financial.current_balance_irr) }} • {{ natureLabel(payload.financial.balance_nature) }}</dd>
              </div>
              <div>
                <dt class="text-sm text-neutral-500">فروش ثبت‌شده</dt>
                <dd class="font-medium">{{ money(payload.financial.recorded_sales_net_irr) }}</dd>
              </div>
              <div>
                <dt class="text-sm text-neutral-500">سند فروش</dt>
                <dd class="font-medium">{{ payload.financial.sales_document_count }}</dd>
              </div>
              <div>
                <dt class="text-sm text-neutral-500">آخرین فروش</dt>
                <dd class="font-medium">{{ dateLabel(payload.financial.last_sale_date) }}</dd>
              </div>
              <div>
                <dt class="text-sm text-neutral-500">تحویل‌نشده</dt>
                <dd class="font-medium">{{ payload.financial.outstanding_sales_quantity }}</dd>
              </div>
              <div>
                <dt class="text-sm text-neutral-500">خط لوله باز</dt>
                <dd class="font-medium">{{ money(payload.crm.open_pipeline_irr) }}</dd>
              </div>
            </dl>
          </template>
        </ICardBody>
      </ICard>

      <template v-if="payload && !error">
        <ICard class="mb-6">
          <ICardBody>
            <h2 class="mb-3 text-lg font-semibold">مخاطبان طرف‌حساب</h2>
            <p v-if="!payload.contacts.length" class="text-sm text-neutral-500">برای این مشتری مخاطب طرف‌حساب ثبت نشده است.</p>
            <ul v-else class="space-y-2 text-sm">
              <li v-for="row in payload.contacts" :key="row.id">
                <b>{{ row.full_name }}</b>
                <span class="text-neutral-500"> {{ row.job_title || '' }} {{ row.mobile || '' }} {{ row.email || '' }}</span>
              </li>
            </ul>
          </ICardBody>
        </ICard>

        <ICard class="mb-6">
          <ICardBody>
            <h2 class="mb-3 text-lg font-semibold">فرصت‌ها</h2>
            <p v-if="!payload.opportunities.length" class="text-sm text-neutral-500">برای این مشتری فرصت فروشی ثبت نشده است.</p>
            <ul v-else class="space-y-2 text-sm">
              <li v-for="row in payload.opportunities" :key="row.id" class="flex justify-between gap-2">
                <span>{{ row.title }} • {{ row.stage }}</span>
                <b>{{ money(row.amount_irr) }}</b>
              </li>
            </ul>
          </ICardBody>
        </ICard>

        <ICard class="mb-6">
          <ICardBody>
            <h2 class="mb-3 text-lg font-semibold">فعالیت</h2>
            <p v-if="payload.empty_activities" class="text-sm text-neutral-500">{{ payload.empty_activities_message }}</p>
            <ul v-else class="space-y-2 text-sm">
              <li v-for="row in payload.activities" :key="row.id">
                <b>{{ row.subject }}</b>
                <span class="text-neutral-500"> • {{ row.activity_type }} • {{ dateLabel(row.due_date || row.activity_date) }} • {{ row.status }}</span>
              </li>
            </ul>
          </ICardBody>
        </ICard>
      </template>
    </div>
  </MainLayout>
</template>

<script setup>
import { ref } from 'vue'
import { useRoute } from 'vue-router'

import ShellCompanyBar from '@/AiBridge/components/ShellCompanyBar.vue'
import { useShellScope } from '@/AiBridge/composables/useShellScope'

import CrmDeskNav from '../components/CrmDeskNav.vue'
import { dateLabel, errorLabels, money, natureLabel } from '../crmFormat'

const route = useRoute()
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
    const { data } = await Innoclapps.request(`/crm/customers/${route.params.id}`, { params: scope.value })
    if (current !== requestId) return
    if (!data?.ok) {
      error.value = errorLabels[data?.error] || 'خواندن مشتری ۳۶۰ ناموفق بود.'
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
