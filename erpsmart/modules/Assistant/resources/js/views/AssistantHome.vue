<template>
  <MainLayout>
    <ShellCompanyBar @ready="onScopeReady" />

    <div
      class="lg:grid lg:grid-cols-12 lg:gap-8"
      style="display:grid;grid-template-columns:minmax(220px,1fr) minmax(0,2fr);gap:1.5rem;"
    >
      <ICard class="col-span-12 mb-6 lg:col-span-3 lg:mb-0">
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

      <ICard class="col-span-12 lg:col-span-9">
        <ICardBody>
          <h2 class="mb-3 text-lg font-semibold">دستیار هوشمند</h2>
          <p v-if="connection" class="mb-3 text-sm">
            حالت: {{ connection.engine_mode }} —
            {{ connection.root_in_process ? 'هسته درون‌فرایندی وصل است' : 'هسته ریشه پیدا نشد' }}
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
              dir="rtl"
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
  }
}

onMounted(loadConnection)
</script>
