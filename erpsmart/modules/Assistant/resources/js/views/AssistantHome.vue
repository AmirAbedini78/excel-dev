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
            حالت: {{ connection.engine_mode }} —
            {{ connection.root_in_process ? 'هسته درون‌فرایندی وصل است' : 'هسته ریشه پیدا نشد' }}
            <span v-if="connection.engine?.provider">
              — {{ connection.engine.provider }} / {{ connection.engine.model }}
            </span>
          </p>
          <p class="mb-3 text-sm text-neutral-500">
            پاسخ واژه‌ای این صفحه دور مدل زبانی نیست. اگر کلید ارائه‌دهنده تنظیم نشده باشد، مسیر چت با مدل واقعی اجرا نمی‌شود.
            ابزار نوشتنی فقط پیشنهاد می‌سازد و تأیید اجرا نیست.
          </p>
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
import { nextTick, onMounted, ref } from 'vue'

import ShellCompanyBar from '@/AiBridge/components/ShellCompanyBar.vue'
import { useShellScope } from '@/AiBridge/composables/useShellScope'

const { loadScope, scopeParams } = useShellScope()
const catalog = ref([])
const connection = ref(null)
const messages = ref([])
const draft = ref('')
const busy = ref(false)
const logEl = ref(null)
const scoped = ref(false)
const plane = ref({
  conversations: [],
  jobs: [],
  suggestions: [],
  feedback: [],
  rag_sources: [],
})

function chatPayload(message) {
  const payload = { message }
  if (!scoped.value) {
    return payload
  }
  try {
    return { ...payload, ...scopeParams() }
  } catch {
    return payload
  }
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
    messages.value.push({ role: 'assistant', text: data.reply || 'پاسخی دریافت نشد.' })
    if (Array.isArray(data.tools) && data.tools.length) {
      catalog.value = data.tools
    }
  } catch (error) {
    messages.value.push({
      role: 'assistant',
      text: error?.response?.data?.reply || error?.response?.data?.error || 'درخواست چت ناموفق بود.',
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
  }
}

onMounted(async () => {
  await loadConnection()
  await loadPlane()
})
</script>
