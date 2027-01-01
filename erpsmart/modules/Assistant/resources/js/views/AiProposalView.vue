<template>
  <SorResourceView
    resource-name="ai-proposals"
    index-route="assistant-aiproposal-index"
    title-fallback="پیشنهاد"
    :fields="fields"
  >
    <template #actions="{ resource, reload }">
      <IButton
        v-if="resource.status === 'proposed'"
        variant="primary"
        text="تأیید"
        :disabled="busy"
        @click="transition(resource, 'approve', reload)"
      />
      <IButton
        v-if="resource.status === 'proposed' || (resource.status === 'approved' && isPosting(resource))"
        basic
        text="رد"
        :disabled="busy"
        @click="transition(resource, 'reject', reload)"
      />
      <IButton
        v-if="resource.status === 'approved' && executable(resource)"
        variant="primary"
        :text="isPosting(resource) ? 'اجرای عملیات تأییدشده' : 'اجرای اطلاعات پایه'"
        :disabled="busy"
        @click="transition(resource, 'execute', reload)"
      />
    </template>

    <template #default="{ resource }">
      <p v-if="notice" class="mt-3 text-sm">{{ notice }}</p>
      <p v-if="error" class="mt-3 text-sm text-danger-600">{{ error }}</p>
      <p v-if="resultLink(resource)" class="mt-3 text-sm">
        نتیجه اجرا:
        <ILink :to="resultLink(resource)" text="مشاهده رکورد" />
      </p>
      <p class="mt-3 text-sm">
        تأیید اجرا نیست. تأیید فقط وضعیت پیشنهاد را عوض می‌کند؛ عملیات دامنه تنها با دکمه اجرا و پس از تأیید اعمال می‌شود.
        پیشنهادهایی که اجرا در این پوسته برایشان فعال نیست، بسته می‌مانند.
      </p>
    </template>
  </SorResourceView>
</template>

<script setup>
import { ref } from 'vue'

import SorResourceView from '@/AiBridge/components/SorResourceView.vue'
import { useShellScope } from '@/AiBridge/composables/useShellScope'

const fields = [
  { key: 'summary', label: 'خلاصه' },
  { key: 'tool_name', label: 'ابزار' },
  { key: 'status', label: 'وضعیت' },
  { key: 'risk_level', label: 'ریسک' },
  { key: 'row_version', label: 'نسخه' },
  { key: 'proposed_at', label: 'زمان پیشنهاد' },
]

const { loadScope, scopeParams } = useShellScope()
const MESSAGES = {
  permission_denied: 'دسترسی لازم برای این انتقال وجود ندارد.',
  erpsmart_permission_denied: 'دسترسی لازم برای این انتقال وجود ندارد.',
  version_conflict: 'نسخه پیشنهاد تغییر کرده است؛ صفحه را تازه کنید.',
  invalid_transition: 'این انتقال برای وضعیت فعلی پیشنهاد مجاز نیست.',
  record_changed: 'رکورد پس از پیشنهاد تغییر کرده است؛ پیشنهاد را رد و دوباره پیشنهاد کنید.',
  shell_domain_not_in_slice: 'اجرای این پیشنهاد در پوسته فعال نیست.',
  proposal_not_scoped: 'پیشنهاد در شرکت فعال پیدا نشد.',
}

const busy = ref(false)
const notice = ref('')
const error = ref('')
const idempotencyKeys = ref({})

const MASTER_ROUTES = {
  customer: 'parties',
  supplier: 'parties',
  product: 'items',
  party: 'parties',
  item: 'items',
  parties: 'parties',
  items: 'items',
}

function parsedResult(resource) {
  let result = resource.result_json
  if (typeof result === 'string') {
    try {
      result = JSON.parse(result)
    } catch {
      return null
    }
  }
  return result && typeof result === 'object' ? result : null
}

function isPosting(resource) {
  return String(resource.tool_name || '').startsWith('shell_')
}

const EXECUTABLE = [
  'propose_master_data_operation',
  'shell_confirm_sales_order',
  'shell_reserve_sales_stock',
  'shell_deliver_sales_stock',
  'shell_post_sales_invoice',
  'shell_validate_purchase_invoice',
  'shell_approve_purchase_invoice',
  'shell_post_purchase_invoice',
  'shell_post_ar_receipt',
  'shell_reverse_ar_receipt',
  'shell_allocate_ar_receipt',
  'shell_post_ap_payment',
  'shell_allocate_ap_payment',
  'shell_reverse_ap_invoice',
  'shell_inventory_receipt',
  'shell_create_check',
  'shell_transition_check',
  'shell_reverse_inventory_movement',
  'shell_p2p_approve_order',
  'shell_p2p_submit_bill',
  'shell_p2p_approve_bill',
  'shell_p2p_reject_bill',
  'shell_p2p_amend_bill',
  'shell_mf_approve_order',
  'shell_mf_release_order',
  'shell_mf_issue_materials',
  'shell_mf_record_qc',
  'shell_mf_record_scrap',
  'shell_mf_receive_fg',
  'shell_mf_close_order',
  'shell_mf_record_work_op',
  'shell_approve_bom',
  'shell_post_voucher',
  'shell_close_fiscal_year',
  'create_sales_invoice_draft',
  'create_voucher_draft',
]

function executable(resource) {
  return EXECUTABLE.includes(resource.tool_name)
}

function stableIdempotencyKey(resource, action) {
  const version = Number(resource.row_version || 1)
  const cacheKey = `${action}-${resource.id}-${version}`
  if (!idempotencyKeys.value[cacheKey]) {
    idempotencyKeys.value[cacheKey] = `shell-${cacheKey}`
  }
  return idempotencyKeys.value[cacheKey]
}

function resultLink(resource) {
  const result = parsedResult(resource)
  if (!result) return null
  if (result.domain === 'posting' && result.route) return result.route
  if (!result.id || result.domain !== 'master') return null
  const route = MASTER_ROUTES[result.entity]
  return route ? `/${route}/${result.id}` : null
}

async function transition(resource, action, reload) {
  busy.value = true
  notice.value = ''
  error.value = ''
  try {
    await loadScope()
    const scope = scopeParams()
    const version = Number(resource.row_version || 1)
    const { data } = await Innoclapps.request().post(
      `/aibridge/operations/proposals/${resource.id}/${action}`,
      {
        ...scope,
        expected_version: version,
        idempotency_key: stableIdempotencyKey(resource, action),
      }
    )
    if (!data.ok) {
      error.value = data.error || 'انتقال پیشنهاد انجام نشد.'
      return
    }
    notice.value = action === 'execute' ? 'اجرا ثبت شد.' : 'وضعیت پیشنهاد به‌روز شد.'
    await reload()
  } catch (err) {
    const code = err?.response?.data?.error
    error.value = MESSAGES[code] || code || 'انتقال پیشنهاد انجام نشد.'
  } finally {
    busy.value = false
  }
}
</script>
