<template>
  <MainLayout>
    <ShellCompanyBar @ready="onScopeReady" />

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:gap-8">
      <ICard class="lg:col-span-3">
        <ICardBody>
          <h2 class="mb-3 text-lg font-semibold">کاتالوگ ابزار</h2>
          <p class="mb-3 text-sm">ابزارهای خواندنی هسته. MCP پیش‌فرض خاموش است.</p>
          <div class="flex flex-col gap-2">
            <IButton
              v-for="tool in catalog"
              :key="tool.name"
              basic
              :text="tool.name"
              @click="ask(tool.name)"
            />
          </div>
        </ICardBody>
      </ICard>

      <ICard class="lg:col-span-9">
        <ICardBody>
          <h2 class="mb-3 text-lg font-semibold">دستیار هوشمند</h2>
          <p v-if="connection" class="mb-3 text-sm">
            حالت: {{ connection.configured_mode || connection.engine_mode }}
            <span v-if="connection.resolved_mode && connection.resolved_mode !== (connection.configured_mode || connection.engine_mode)">
              — مؤثر: {{ connection.resolved_mode }}
            </span>
            —
            {{ connection.root_in_process ? 'هسته درون‌فرایندی وصل است' : 'هسته ریشه پیدا نشد' }}
            —
            کارگر: {{ workerStatus }}
            <span v-if="connection.engine?.provider">
              — {{ connection.engine.provider }} / {{ connection.engine.model }}
            </span>
          </p>
          <p class="mb-3 text-sm text-neutral-500">
            گفتگو در صف ai_jobs ثبت می‌شود و موتور ریشه با حالت host_api / remote_worker / auto آن را برمی‌دارد.
            llm_round فقط وقتی درست است که دور مدل واقعی اجرا شده باشد. اگر کلید یا worker نباشد، پیام صادق می‌آید و پاسخ grounded با برچسب fallback است.
            ابزار نوشتنی فقط پیشنهاد می‌سازد. تأیید در /ai-proposals اجرا نیست.
          </p>
          <p v-if="!messages.length" class="mb-3 text-sm text-neutral-500">گفتگوی بازی در این صفحه نیست. پیام بفرستید تا کار در صف ساخته شود.</p>
          <div ref="logEl" class="mb-4 max-h-96 space-y-3 overflow-auto">
            <article
              v-for="(line, index) in messages"
              :key="index"
              class="rounded-md bg-neutral-100 p-3 dark:bg-neutral-800"
            >
              <p class="text-xs text-neutral-500">{{ line.role === 'user' ? 'شما' : 'دستیار' }}</p>
              <p class="whitespace-pre-wrap">{{ line.text }}</p>
            </article>
          </div>
          <form class="flex gap-2" @submit.prevent="send">
            <input
              v-model="draft"
              class="min-w-0 flex-1 rounded-md border border-neutral-300 px-3 py-2 dark:border-neutral-600 dark:bg-neutral-900"
              dir="auto"
              type="text"
              placeholder="مثلاً: تراز آزمایشی، موجودی انبار، فاکتور فروش"
              :disabled="busy"
            />
            <IButton
              type="submit"
              variant="primary"
              :disabled="busy || !draft.trim()"
              text="ارسال"
            />
          </form>
        </ICardBody>
      </ICard>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
      <ICard>
        <ICardBody>
          <h2 class="mb-3 text-lg font-semibold">تاریخچه گفتگو</h2>
          <p v-if="!plane.conversations.length" class="text-sm text-neutral-500">گفتگویی برای کاربر نگاشت‌شده نیست.</p>
          <ul v-else class="space-y-2 text-sm">
            <li v-for="row in plane.conversations" :key="row.id">
              <RouterLink :to="'/ai-conversations/' + row.id" class="text-primary-600">
                {{ row.title || ('گفتگو #' + row.id) }}
              </RouterLink>
              — {{ row.status }}
            </li>
          </ul>
        </ICardBody>
      </ICard>

      <ICard>
        <ICardBody>
          <h2 class="mb-3 text-lg font-semibold">پیشرفت کارها</h2>
          <p v-if="!plane.jobs.length" class="text-sm text-neutral-500">کاری برای کاربر نگاشت‌شده نیست.</p>
          <ul v-else class="space-y-2 text-sm">
            <li v-for="row in plane.jobs" :key="row.id">
              <RouterLink :to="'/ai-jobs/' + row.id" class="text-primary-600">کار #{{ row.id }}</RouterLink>
              — {{ row.status }} / {{ row.stage }}
              <span v-if="row.model"> — مدل {{ row.model }}</span>
            </li>
          </ul>
        </ICardBody>
      </ICard>

      <ICard>
        <ICardBody>
          <h2 class="mb-3 text-lg font-semibold">پیشنهادهای هوشمند</h2>
          <p v-if="!plane.suggestions.length" class="text-sm text-neutral-500">پیشنهاد فعالی نیست.</p>
          <ul v-else class="space-y-2 text-sm">
            <li v-for="row in plane.suggestions" :key="row.id">
              <p class="font-medium">{{ row.title }}</p>
              <p>{{ row.body }}</p>
            </li>
          </ul>
        </ICardBody>
      </ICard>

      <ICard>
        <ICardBody>
          <h2 class="mb-3 text-lg font-semibold">بازخورد</h2>
          <p v-if="!plane.feedback.length" class="text-sm text-neutral-500">بازخوردی ثبت نشده است.</p>
          <ul v-else class="space-y-2 text-sm">
            <li v-for="row in plane.feedback" :key="row.id">
              امتیاز {{ row.rating ?? '—' }} — {{ row.feedback_type || 'بدون نوع' }}
              <span v-if="row.comment"> — {{ row.comment }}</span>
            </li>
          </ul>
        </ICardBody>
      </ICard>

      <ICard class="lg:col-span-2">
        <ICardBody>
          <h2 class="mb-3 text-lg font-semibold">منابع بازیابی</h2>
          <p class="mb-2 text-sm text-neutral-500">فقط فراداده منبع است و پاسخ مدل محسوب نمی‌شود.</p>
          <p v-if="!plane.rag_sources.length" class="text-sm text-neutral-500">منبع بازیابی ثبت نشده است.</p>
          <ul v-else class="space-y-2 text-sm">
            <li v-for="row in plane.rag_sources" :key="row.id">
              <RouterLink :to="'/ai-rag-sources/' + row.id" class="text-primary-600">{{ row.title }}</RouterLink>
              — {{ row.source_type }} / {{ row.status }}
            </li>
          </ul>
        </ICardBody>
      </ICard>
    </div>
  </MainLayout>
</template>

<script setup>
import { computed, nextTick, onMounted, ref } from 'vue'

import ShellCompanyBar from '@/AiBridge/components/ShellCompanyBar.vue'
import { shellErrorMessage } from '@/AiBridge/composables/shellPermission'
import { useShellScope } from '@/AiBridge/composables/useShellScope'

const { loadScope, scopeParams, scopeError } = useShellScope()
const catalog = ref([])
const connection = ref(null)
const messages = ref([])
const draft = ref('')
const busy = ref(false)
const logEl = ref(null)
const scoped = ref(false)
const conversationId = ref(null)
const workerStatus = computed(() => {
  if (!connection.value) {
    return 'در حال خواندن…'
  }
  if (!connection.value.worker_url_configured) {
    return 'تنظیم نشده؛ آماده نیست'
  }
  if (connection.value.worker_healthy) {
    const heartbeat = connection.value.worker_heartbeat_at
    return heartbeat ? `سالم؛ آخرین heartbeat ${heartbeat}` : 'سالم'
  }
  const heartbeat = connection.value.worker_heartbeat_at
  return heartbeat ? `آماده نیست؛ آخرین heartbeat ${heartbeat}` : 'آماده نیست؛ heartbeat ثبت نشده'
})
const plane = ref({
  conversations: [],
  jobs: [],
  suggestions: [],
  feedback: [],
  rag_sources: [],
})

function chatPayload(message) {
  const payload = { message }
  if (conversationId.value) {
    payload.conversation_id = conversationId.value
  }
  if (!scoped.value) {
    return payload
  }
  try {
    return { ...payload, ...scopeParams() }
  } catch {
    return payload
  }
}

function assistantText(data) {
  const bits = [data.reply || 'پاسخی دریافت نشد.']
  if (data.llm_round) {
    bits.push('دور مدل زبانی اجرا شد.')
  } else {
    bits.push('دور مدل زبانی اجرا نشد.')
  }
  if (data.fallback) {
    bits.push('این پاسخ fallback است.')
  }
  if (data.job_id) {
    bits.push('کار #' + data.job_id)
  }
  return bits.join('\n')
}

async function loadConnection() {
  try {
    const { data } = await Innoclapps.request('/aibridge/connection')
    connection.value = data.connection
    catalog.value = data.tools || []
    if (!messages.value.length) {
      messages.value.push({ role: 'assistant', text: data.greeting || 'دستیار آماده است.' })
    }
  } catch (error) {
    messages.value.push({
      role: 'assistant',
      text: error?.response?.data?.error || 'خواندن کاتالوگ دستیار ناموفق بود.',
    })
  }
}

async function loadPlane() {
  try {
    const params = scoped.value ? scopeParams() : {}
    const { data } = await Innoclapps.request('/aibridge/assistant/plane', { params })
    plane.value = {
      conversations: data.conversations || [],
      jobs: data.jobs || [],
      suggestions: data.suggestions || [],
      feedback: data.feedback || [],
      rag_sources: data.rag_sources || [],
    }
  } catch {
    plane.value = {
      conversations: [],
      jobs: [],
      suggestions: [],
      feedback: [],
      rag_sources: [],
    }
  }
}

async function ask(name) {
  draft.value = `ابزار ${name}`
  await send()
}

async function send() {
  const message = draft.value.trim()
  if (!message || busy.value) {
    return
  }
  messages.value.push({ role: 'user', text: message })
  draft.value = ''
  busy.value = true
  try {
    const { data } = await Innoclapps.request().post('/aibridge/chat', chatPayload(message))
    if (data.conversation_id) {
      conversationId.value = data.conversation_id
    }
    messages.value.push({ role: 'assistant', text: assistantText(data) })
    if (Array.isArray(data.tools) && data.tools.length) {
      catalog.value = data.tools
    }
    await loadPlane()
  } catch (error) {
    messages.value.push({
      role: 'assistant',
      text:
        error?.response?.status === 429
          ? 'محدودیت نرخ 429. دور مدل کامل نشد.'
          : error?.code === 'ECONNABORTED'
            ? 'درخواست چت زمان‌بر شد (timeout).'
            : error?.response?.data?.reply || shellErrorMessage(error?.response?.data?.error, 'درخواست چت ناموفق بود.'),
    })
  } finally {
    busy.value = false
    await nextTick()
    if (logEl.value) {
      logEl.value.scrollTop = logEl.value.scrollHeight
    }
  }
}

async function onScopeReady(ready) {
  scoped.value = Boolean(ready)
  if (ready) {
    await loadScope()
    await loadPlane()
    return
  }
  if (scopeError.value) {
    messages.value.push({ role: 'assistant', text: scopeError.value })
  }
}

onMounted(async () => {
  await loadConnection()
  await loadPlane()
})
</script>
