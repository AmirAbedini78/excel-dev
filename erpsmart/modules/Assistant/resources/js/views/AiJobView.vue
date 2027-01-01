<template>
  <MainLayout>
    <ShellCompanyBar @ready="onScopeReady" />
    <p v-if="error" class="mb-4 text-sm text-danger-600">{{ error }}</p>
    <ICard class="mb-6">
      <ICardBody>
        <h2 class="text-lg font-semibold">کار #{{ job.id || route.params.id }}</h2>
        <dl class="mt-4 grid gap-3 sm:grid-cols-2">
          <div>
            <dt class="text-sm text-neutral-500">وضعیت</dt>
            <dd>{{ job.status || '—' }}</dd>
          </div>
          <div>
            <dt class="text-sm text-neutral-500">زمان ثبت</dt>
            <dd>{{ job.created_at_jalali || job.created_at || '—' }}</dd>
          </div>
          <div>
            <dt class="text-sm text-neutral-500">ممیزی صف</dt>
            <dd>
              <span v-if="job.queue_audit">{{ job.queue_audit.action }} — {{ job.queue_audit.created_at_jalali || job.queue_audit.created_at }}</span>
              <span v-else>ممیزی صف برای این کار دیده نشد.</span>
            </dd>
          </div>
          <div>
            <dt class="text-sm text-neutral-500">مرحله</dt>
            <dd>{{ job.live?.stage || '—' }}</dd>
          </div>
          <div>
            <dt class="text-sm text-neutral-500">پیام پیشرفت</dt>
            <dd>{{ job.live?.message || '—' }}</dd>
          </div>
          <div>
            <dt class="text-sm text-neutral-500">مدل</dt>
            <dd dir="auto">{{ job.model || '—' }}</dd>
          </div>
          <div>
            <dt class="text-sm text-neutral-500">حالت</dt>
            <dd>{{ job.mode || '—' }}</dd>
          </div>
          <div>
            <dt class="text-sm text-neutral-500">ابزارها</dt>
            <dd>{{ (job.tools_used || []).join('، ') || '—' }}</dd>
          </div>
          <div>
            <dt class="text-sm text-neutral-500">ریسک</dt>
            <dd>{{ job.risk || '—' }}</dd>
          </div>
          <div>
            <dt class="text-sm text-neutral-500">وضعیت پیشنهاد</dt>
            <dd>{{ job.proposal_status || '—' }}</dd>
          </div>
          <div>
            <dt class="text-sm text-neutral-500">تأخیر</dt>
            <dd>{{ job.latency_ms != null ? job.latency_ms + 'ms' : '—' }}</dd>
          </div>
        </dl>
        <p class="mt-3 text-sm text-neutral-500">
          تأیید پیشنهاد اجرا نیست. این صفحه پیشرفت را فقط می‌خواند.
        </p>
      </ICardBody>
    </ICard>
    <ICard v-if="job.live?.trace?.length" class="mb-6">
      <ICardBody>
        <h3 class="mb-3 font-semibold">ردپای اجرا</h3>
        <ol class="list-decimal space-y-1 pe-5 text-sm">
          <li v-for="(event, index) in job.live.trace" :key="index">
            {{ event.stage }} — {{ event.message }}
          </li>
        </ol>
      </ICardBody>
    </ICard>
    <ICard v-if="job.result_text || job.error_text">
      <ICardBody>
        <h3 class="mb-3 font-semibold">نتیجه</h3>
        <p class="whitespace-pre-wrap">{{ job.result_text || job.error_text }}</p>
      </ICardBody>
    </ICard>
  </MainLayout>
</template>

<script setup>
import { onUnmounted, ref } from 'vue'
import { useRoute } from 'vue-router'

import ShellCompanyBar from '@/AiBridge/components/ShellCompanyBar.vue'
import { useShellScope } from '@/AiBridge/composables/useShellScope'

const route = useRoute()
const { loadScope, scopeParams } = useShellScope()
const job = ref({})
const error = ref('')
let timer = null

async function loadJob() {
  try {
    const { data } = await Innoclapps.request('/aibridge/assistant/jobs/' + route.params.id, {
      params: scopeParams(),
    })
    job.value = data.job || {}
    error.value = ''
    if (!job.value.terminal && !timer) {
      timer = setInterval(loadJob, 4000)
    }
    if (job.value.terminal && timer) {
      clearInterval(timer)
      timer = null
    }
  } catch (err) {
    error.value = err?.response?.data?.error || 'خواندن پیشرفت کار ناموفق بود.'
  }
}

async function onScopeReady(ready) {
  if (!ready) {
    job.value = {}
    error.value = 'برای دیدن پیشرفت کار یک شرکت نگاشت‌شده انتخاب کنید.'
    if (timer) {
      clearInterval(timer)
      timer = null
    }
    return
  }
  await loadScope()
  await loadJob()
}

onUnmounted(() => {
  if (timer) {
    clearInterval(timer)
  }
})
</script>
