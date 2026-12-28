<template>
  <SorResourceView
    resource-name="ai-proposals"
    index-route="assistant-aiproposal-index"
    title-fallback="پیشنهاد"
    :fields="fields"
  >
    <template #actions="{ resource }">
      <IButton
        v-if="resource.status === 'proposed'"
        variant="primary"
        text="تأیید"
        :disabled="busy"
        @click="transition(resource, 'approve')"
      />
      <IButton
        v-if="resource.status === 'proposed'"
        basic
        text="رد"
        :disabled="busy"
        @click="transition(resource, 'reject')"
      />
      <IButton
        v-if="resource.status === 'approved'"
        variant="primary"
        text="اجرای اطلاعات پایه"
        :disabled="busy"
        @click="transition(resource, 'execute')"
      />
    </template>

    <template #default>
      <p v-if="notice" class="mt-3 text-sm">{{ notice }}</p>
      <p v-if="error" class="mt-3 text-sm text-danger-600">{{ error }}</p>
      <p class="mt-3 text-sm">
        تأیید اجرا نیست. اجرای این پوسته فقط پیشنهاد اطلاعات پایه را پس از تأیید اعمال می‌کند.
        ثبت سند، موجودی و صندوق از این صفحه بسته است.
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
const busy = ref(false)
const notice = ref('')
const error = ref('')

async function transition(resource, action) {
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
        idempotency_key: `${action}-${resource.id}-${version}-${Date.now()}`,
      }
    )
    if (!data.ok) {
      error.value = data.error || 'انتقال پیشنهاد انجام نشد.'
      return
    }
    notice.value = action === 'execute' ? 'اجرا ثبت شد.' : 'وضعیت پیشنهاد به‌روز شد.'
    window.location.reload()
  } catch (err) {
    error.value = err?.response?.data?.error || 'انتقال پیشنهاد انجام نشد.'
  } finally {
    busy.value = false
  }
}
</script>
