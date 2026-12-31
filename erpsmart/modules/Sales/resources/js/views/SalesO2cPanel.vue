<template>
  <ICard class="mb-6">
    <ICardBody>
      <h2 class="mb-2 text-lg font-semibold">تحقق سفارش و حاشیه</h2>
      <p class="mb-4 text-sm text-neutral-600">
        خواندن از SalesDomain و OrderToCashDomain. تحویل دفتر یا فاکتور نهایی را ثبت نمی‌کند.
      </p>
      <p v-if="error" class="text-sm text-danger-600">{{ error }}</p>
      <p v-else-if="loading" class="text-sm text-neutral-500">در حال خواندن وضعیت O2C…</p>
      <template v-else-if="panel">
        <dl class="mb-4 grid gap-3 sm:grid-cols-3">
          <div>
            <dt class="text-sm text-neutral-500">تحویل‌شده</dt>
            <dd class="font-medium">{{ qty(panel.fulfillment?.delivered_quantity) }}</dd>
          </div>
          <div>
            <dt class="text-sm text-neutral-500">رزرو</dt>
            <dd class="font-medium">{{ qty(panel.fulfillment?.reserved_quantity) }}</dd>
          </div>
          <div>
            <dt class="text-sm text-neutral-500">مانده تحویل</dt>
            <dd class="font-medium">{{ qty(panel.fulfillment?.outstanding_quantity) }}</dd>
          </div>
        </dl>

        <div class="mb-4 rounded border border-neutral-200 bg-neutral-50 px-3 py-3">
          <p class="text-sm font-medium">حاشیه ناخالص</p>
          <p v-if="panel.margin?.show_numeric_margin" class="mt-1 text-sm">
            {{ money(panel.margin.gross_margin_irr) }} ریال
            <span class="text-neutral-600">({{ pct(panel.margin.gross_margin_pct) }})</span>
            <span class="block text-neutral-500">{{ panel.margin.margin_basis_label }}</span>
          </p>
          <p v-else class="mt-1 text-sm text-amber-900">
            {{ panel.margin?.margin_status_label || 'حاشیه عددی نمایش داده نمی‌شود.' }}
          </p>
          <p v-if="!panel.margin?.show_numeric_margin && panel.margin?.revenue_ex_tax_irr > 0" class="mt-2 text-sm text-neutral-600">
            درآمد بدون مالیات تحویل‌شده: {{ money(panel.margin.revenue_ex_tax_irr) }} ریال
          </p>
        </div>

        <p v-if="!lineRows.length" class="text-sm text-neutral-500">سطر تحویل‌شده‌ای برای حاشیه نیست.</p>
        <div v-else class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead>
              <tr>
                <th class="border-b px-2 py-2 text-start">کالا</th>
                <th class="border-b px-2 py-2 text-start">تحویل</th>
                <th class="border-b px-2 py-2 text-start">پایه بهای</th>
                <th class="border-b px-2 py-2 text-start">حاشیه</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(row, idx) in lineRows" :key="idx">
                <td class="border-b border-neutral-100 px-2 py-2">{{ row.item_code }} — {{ row.item_name }}</td>
                <td class="border-b border-neutral-100 px-2 py-2">{{ qty(row.delivered_qty) }}</td>
                <td class="border-b border-neutral-100 px-2 py-2">{{ row.cost_basis_label }}</td>
                <td class="border-b border-neutral-100 px-2 py-2">
                  <template v-if="row.gross_margin_irr != null">{{ money(row.gross_margin_irr) }}</template>
                  <span v-else class="text-amber-800">{{ row.margin_blocked_label || '—' }}</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </template>
    </ICardBody>
  </ICard>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'

import { useShellScope } from '@/AiBridge/composables/useShellScope'

const props = defineProps({
  salesDocId: { type: [Number, String], required: true },
})

const loading = ref(false)
const error = ref('')
const panel = ref(null)
const { workspaceId, companyId, scopeError, loadScope } = useShellScope()

const lineRows = computed(() => panel.value?.margin?.line_rows || [])

const errorLabels = {
  permission_denied: 'مجوز مشاهده فروش در هسته برای این کاربر نیست.',
  scope_required: 'برای دیدن حاشیه یک شرکت نگاشت‌شده انتخاب کنید.',
  scope_unmapped: 'نگاشت فعال کاربر به شرکت اکسل ثبت نشده است.',
}

function money(v) {
  const n = Number(v)
  if (!Number.isFinite(n)) return '—'
  return new Intl.NumberFormat('fa-IR').format(Math.round(n))
}

function qty(v) {
  const n = Number(v)
  if (!Number.isFinite(n)) return '—'
  return new Intl.NumberFormat('fa-IR', { maximumFractionDigits: 4 }).format(n)
}

function pct(v) {
  const n = Number(v)
  if (!Number.isFinite(n)) return '—'
  return `${new Intl.NumberFormat('fa-IR', { maximumFractionDigits: 1 }).format(n)}٪`
}

async function load() {
  panel.value = null
  error.value = ''
  const wid = Number(workspaceId.value)
  const cid = Number(companyId.value)
  if (!wid || !cid) {
    loading.value = false
    error.value = scopeError.value || errorLabels.scope_required
    return
  }
  loading.value = true
  try {
    const { data } = await Innoclapps.request(`/aibridge/sales/docs/${props.salesDocId}/o2c`, {
      params: { workspace_id: wid, company_id: cid },
    })
    if (!data?.ok) {
      error.value = errorLabels[data?.error] || 'خواندن پنل O2C ناموفق بود.'
      return
    }
    panel.value = data.result
  } catch (e) {
    error.value = errorLabels[e?.response?.data?.error] || 'ارتباط با هسته برقرار نشد.'
  } finally {
    loading.value = false
  }
}

onMounted(() => loadScope())

watch(() => [props.salesDocId, workspaceId.value, companyId.value], load, { immediate: true })
</script>