<template>
  <div dir="rtl" class="ai-copilot-root">
    <aside
      v-show="open"
      class="ai-copilot-panel"
      role="dialog"
      aria-label="دستیار"
    >
      <header class="ai-copilot-head">
        <div>
          <h2>دستیار</h2>
          <p>{{ statusLine }}</p>
        </div>
        <button type="button" class="ai-copilot-close" @click="open = false">
          بستن
        </button>
      </header>

      <div v-if="connection" class="ai-copilot-status">
        <span>حالت: {{ connection.configured_mode || connection.engine_mode }}</span>
        <span>{{ connection.worker_url_configured ? (connection.worker_healthy ? 'کارگر سالم' : 'کارگر آماده نیست') : 'کارگر تنظیم نشده' }}</span>
        <span>{{ connection.sor_configured ? 'SoR وصل' : 'SoR تنظیم نشده' }}</span>
        <router-link :to="{ name: 'settings-aibridge' }">اتصال مدل</router-link>
      </div>

      <ul class="ai-copilot-tools">
        <li v-for="tool in tools" :key="tool.name">
          <button type="button" @click="askTool(tool)">
            {{ tool.label }}
          </button>
        </li>
      </ul>

      <div ref="logEl" class="ai-copilot-log">
        <p v-if="!messages.length" class="assistant">گفتگوی بازی نیست. پیام بفرستید تا در صف ai_jobs ثبت شود.</p>
        <p v-for="(line, index) in messages" :key="index" :class="line.role">
          {{ line.text }}
        </p>
      </div>

      <form class="ai-copilot-form" @submit.prevent="send">
        <input
          v-model="draft"
          type="text"
          dir="rtl"
          placeholder="مثلاً: وضعیت، ابزارها، جستجوی مشتری علی"
          :disabled="busy"
        />
        <button type="submit" :disabled="busy || !draft.trim()">ارسال</button>
      </form>
    </aside>
  </div>
</template>

<script setup>
import { computed, nextTick, onMounted, ref } from 'vue'

import { useShellScope } from '../composables/useShellScope'

const { loadScope, scopeParams } = useShellScope()
const open = ref(false)
const busy = ref(false)
const draft = ref('')
const messages = ref([])
const connection = ref(null)
const catalogTools = ref([])
const logEl = ref(null)
const conversationId = ref(null)

const tools = computed(() => {
  const fromCatalog = catalogTools.value.map(tool => ({
    name: tool.name,
    label: tool.name,
    prompt: `ابزار ${tool.name}`,
  }))

  return [
    { name: 'status', label: 'وضعیت اتصال', prompt: 'وضعیت' },
    { name: 'tools', label: 'فهرست ابزارها', prompt: 'ابزارها' },
    { name: 'inbox', label: 'صندوق پیشنهادها', prompt: 'صندوق پیشنهادها' },
    ...fromCatalog,
  ]
})

const statusLine = computed(() => {
  if (!connection.value) {
    return 'در حال خواندن وضعیت…'
  }

  if (!connection.value.sor_configured) {
    return 'چت باز است. داده زنده SoR تنظیم نشده؛ ابزارها فقط خواندنی‌اند.'
  }

  return 'صف ai_jobs و موتور ریشه. تأیید در /ai-proposals اجرا نیست.'
})

function onToggle(event) {
  if (typeof event.detail?.open === 'boolean') {
    open.value = event.detail.open
    if (open.value && !connection.value) {
      loadConnection()
    }
  }
}

async function loadConnection() {
  try {
    await loadScope()
    const { data } = await Innoclapps.request('/aibridge/connection')
    connection.value = data.connection
    catalogTools.value = data.tools || []
    if (messages.value.length === 0) {
      messages.value.push({
        role: 'assistant',
        text: data.greeting || statusLine.value,
      })
    }
  } catch (error) {
    messages.value.push({
      role: 'assistant',
      text: 'خواندن وضعیت دستیار ناموفق بود.',
    })
  }
}

function chatPayload(message) {
  const payload = { message }
  if (conversationId.value) {
    payload.conversation_id = conversationId.value
  }
  try {
    return { ...payload, ...scopeParams() }
  } catch {
    return payload
  }
}

function assistantText(data) {
  const bits = [data.reply || 'پاسخی دریافت نشد.']
  bits.push(data.llm_round ? 'دور مدل زبانی اجرا شد.' : 'دور مدل زبانی اجرا نشد.')
  if (data.fallback) {
    bits.push('این پاسخ fallback است.')
  }
  if (data.job_id) {
    bits.push('کار #' + data.job_id)
  }
  return bits.join('\n')
}

function askTool(tool) {
  draft.value = tool.prompt
  send()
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
    connection.value = data.connection || connection.value
    if (data.conversation_id) {
      conversationId.value = data.conversation_id
    }
    if (Array.isArray(data.tools) && data.tools.length) {
      catalogTools.value = data.tools
    }
    messages.value.push({
      role: 'assistant',
      text: assistantText(data),
    })
  } catch (error) {
    const reply =
      error?.response?.status === 429
        ? 'محدودیت نرخ 429. دور مدل کامل نشد.'
        : error?.code === 'ECONNABORTED'
          ? 'درخواست چت زمان‌بر شد (timeout).'
          : error?.response?.data?.reply ||
            error?.response?.data?.message ||
            'درخواست چت ناموفق بود.'
    messages.value.push({ role: 'assistant', text: reply })
  } finally {
    busy.value = false
    await nextTick()
    if (logEl.value) {
      logEl.value.scrollTop = logEl.value.scrollHeight
    }
  }
}

onMounted(() => {
  window.addEventListener('erpsmart-copilot', onToggle)
})
</script>

<style>
.ai-copilot-panel {
  position: fixed;
  z-index: 80;
  inset-inline-end: 1rem;
  bottom: 1rem;
  display: flex;
  width: min(24rem, calc(100vw - 2rem));
  max-height: min(36rem, calc(100vh - 6rem));
  flex-direction: column;
  gap: 0.5rem;
  padding: 0.75rem;
  text-align: start;
  direction: rtl;
  border-radius: 0.75rem;
  background: #fff;
  color: #171717;
  box-shadow: 0 16px 40px rgb(0 0 0 / 0.25);
}

.dark .ai-copilot-panel {
  background: #171717;
  color: #f5f5f5;
}

.ai-copilot-head,
.ai-copilot-status,
.ai-copilot-form {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
}

.ai-copilot-head h2 {
  margin: 0;
  font-size: 1rem;
  font-weight: 700;
}

.ai-copilot-head p,
.ai-copilot-status {
  margin: 0;
  font-size: 0.75rem;
  opacity: 0.8;
}

.ai-copilot-close,
.ai-copilot-form button,
.ai-copilot-tools button {
  border: 0;
  border-radius: 0.5rem;
  background: #4f46e5;
  color: #fff;
  padding: 0.35rem 0.7rem;
  cursor: pointer;
}

.ai-copilot-tools {
  display: flex;
  flex-wrap: wrap;
  gap: 0.35rem;
  margin: 0;
  padding: 0;
  list-style: none;
  max-height: 5.5rem;
  overflow: auto;
}

.ai-copilot-tools button {
  background: #eef2ff;
  color: #312e81;
  font-size: 0.75rem;
}

.ai-copilot-log {
  flex: 1;
  overflow: auto;
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
  min-height: 8rem;
}

.ai-copilot-log p {
  margin: 0;
  white-space: pre-wrap;
  border-radius: 0.5rem;
  padding: 0.45rem 0.6rem;
  font-size: 0.85rem;
}

.ai-copilot-log .user {
  background: #eef2ff;
}

.ai-copilot-log .assistant {
  background: #f5f5f5;
}

.dark .ai-copilot-log .assistant {
  background: #262626;
}

.ai-copilot-form input {
  flex: 1;
  min-width: 0;
  border: 1px solid #d4d4d4;
  border-radius: 0.5rem;
  padding: 0.45rem 0.6rem;
  background: transparent;
  color: inherit;
}

@media (max-width: 640px) {
  .ai-copilot-panel {
    inset-inline: 0;
    bottom: 0;
    width: 100vw;
    max-width: 100vw;
    max-height: min(85vh, 40rem);
    border-radius: 0.75rem 0.75rem 0 0;
  }
}
</style>
