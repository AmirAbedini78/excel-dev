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
        <button type="button" class="ai-copilot-close" @click="closeDrawer">
          بستن
        </button>
      </header>

      <div v-if="connection" class="ai-copilot-status">
        <span>حالت: {{ connection.configured_mode || connection.engine_mode }}</span>
        <span>{{ connection.worker_url_configured ? (connection.worker_healthy ? 'کارگر سالم' : 'کارگر آماده نیست') : 'کارگر تنظیم نشده' }}</span>
        <span>{{ connection.sor_configured ? 'SoR وصل' : 'SoR تنظیم نشده' }}</span>
        <router-link :to="{ name: 'settings-aibridge' }">اتصال مدل</router-link>
      </div>

      <p v-if="pageContext.path" class="ai-copilot-page">
        زمینه صفحه: {{ pageContext.path }}
        <span v-if="pageContext.entities.length">
          · {{ pageContext.entities.map(entityLabel).join('، ') }}
        </span>
      </p>

      <div class="ai-copilot-roles">
        <p class="ai-copilot-roles-note">نقش مجوز اضافه نمی‌کند. اپراتور پیشنهاد می‌سازد؛ تأیید اجرا نیست. ناظر بعداً. خانه هوشمند ساخته نشده.</p>
        <p v-if="!workspaceId || !companyId" class="ai-copilot-roles-note">برای انتخاب نقش یک شرکت نگاشت‌شده انتخاب کنید.</p>
        <p v-else-if="roleError" class="ai-copilot-roles-error">{{ roleError }}</p>
        <div v-else class="ai-copilot-role-buttons">
          <button
            v-for="item in copilotRoles"
            :key="item.id"
            type="button"
            :disabled="roleBusy || !item.selectable"
            :class="{ active: item.active }"
            @click="selectCopilotRole(item)"
          >
            {{ item.selectable ? item.label : (item.label + ' — NEXT') }}
          </button>
        </div>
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

      <div v-if="mentionOpen" class="ai-copilot-mention" role="listbox">
        <p v-if="mentionStatus" class="ai-copilot-mention-status">{{ mentionStatus }}</p>
        <button
          v-for="row in mentionResults"
          :key="row.type + ':' + row.id"
          type="button"
          class="ai-copilot-mention-item"
          @click="selectMention(row)"
        >
          {{ row.type === 'item' ? 'کالا' : 'طرف‌حساب' }} {{ row.code }} · {{ row.label }}
        </button>
      </div>

      <form class="ai-copilot-form" @submit.prevent="send">
        <input
          v-model="draft"
          type="text"
          dir="rtl"
          placeholder="مثلاً: وضعیت، @C-100، جستجوی مشتری علی"
          :disabled="busy"
          @input="onDraftInput"
        />
        <button type="submit" :disabled="busy || !draft.trim()">ارسال</button>
      </form>
    </aside>
  </div>
</template>

<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'

import { useShellScope } from '../composables/useShellScope'

const { loadScope, scopeParams, workspaceId, companyId } = useShellScope()
const route = useRoute()
const open = ref(false)
const busy = ref(false)
const draft = ref('')
const messages = ref([])
const connection = ref(null)
const catalogTools = ref([])
const logEl = ref(null)
const conversationId = ref(null)
const mentionOpen = ref(false)
const mentionResults = ref([])
const mentionStatus = ref('')
const restoredScope = ref('')
const copilotRoles = ref([])
const roleBusy = ref(false)
const roleError = ref('')
let mentionTimer = 0
let mentionSeq = 0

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

const pageContext = computed(() => {
  const path = String(route?.path || window.location.pathname || '/')
  const entities = []
  const party = path.match(/^\/parties\/(\d+)$/)
  const item = path.match(/^\/items\/(\d+)$/)
  const sales = path.match(/^\/sales-docs\/(\d+)$/)
  if (party) {
    entities.push({ type: 'party', id: Number(party[1]) })
  } else if (item) {
    entities.push({ type: 'item', id: Number(item[1]) })
  } else if (sales) {
    entities.push({ type: 'sales_doc', id: Number(sales[1]) })
  }

  return { path, entities }
})

function entityLabel(entity) {
  return `${entity.type}#${entity.id}`
}

function storageKey() {
  const workspace = Number(workspaceId.value)
  const company = Number(companyId.value)
  if (!workspace || !company) {
    return ''
  }

  return `erpsmart:sidecar:v1:${workspace}:${company}`
}

function persistSidecar() {
  const key = storageKey()
  if (!key) {
    return
  }
  try {
    sessionStorage.setItem(key, JSON.stringify({
      conversation_id: conversationId.value,
      open: open.value,
      messages: messages.value.slice(-40),
      scope: `${workspaceId.value}:${companyId.value}`,
    }))
  } catch {
    // sessionStorage may be blocked; conversation still lives in memory for this mount.
  }
}

function clearSidecarMemory() {
  conversationId.value = null
  messages.value = []
  mentionOpen.value = false
  mentionResults.value = []
  copilotRoles.value = []
  roleBusy.value = false
  roleError.value = ''
}

async function loadCopilotRoles() {
  if (!workspaceId.value || !companyId.value) {
    copilotRoles.value = []
    roleError.value = ''
    return
  }
  try {
    const { data } = await Innoclapps.request('/aibridge/assistant/copilot-roles', { params: scopeParams() })
    copilotRoles.value = data.roles || []
    roleError.value = data.grants_permission ? 'نقش نباید مجوز اضافه کند.' : ''
  } catch {
    copilotRoles.value = []
    roleError.value = 'خواندن نقش‌های copilot ناموفق بود.'
  }
}

async function selectCopilotRole(item) {
  if (!item?.selectable || roleBusy.value || !workspaceId.value || !companyId.value) {
    return
  }
  roleBusy.value = true
  roleError.value = ''
  try {
    const { data } = await Innoclapps.request().post('/aibridge/assistant/copilot-role', {
      ...scopeParams(),
      role: item.id,
    })
    copilotRoles.value = data.roles || copilotRoles.value
  } catch (error) {
    roleError.value = error?.response?.data?.error === 'copilot_role_supervisor_blocked'
      ? 'خودمختاری ناظر از این پوسته فعال نمی‌شود.'
      : 'انتخاب نقش copilot ناموفق بود.'
  } finally {
    roleBusy.value = false
  }
}

function readStored() {
  const key = storageKey()
  if (!key) {
    return null
  }
  try {
    const raw = sessionStorage.getItem(key)
    if (!raw) {
      return null
    }
    const parsed = JSON.parse(raw)
    if (!parsed || parsed.scope !== `${workspaceId.value}:${companyId.value}`) {
      sessionStorage.removeItem(key)
      return null
    }

    return parsed
  } catch {
    return null
  }
}

async function restoreSidecar() {
  await loadScope()
  const current = `${workspaceId.value}:${companyId.value}`
  if (!workspaceId.value || !companyId.value) {
    clearSidecarMemory()
    restoredScope.value = ''
    return
  }
  if (restoredScope.value && restoredScope.value !== current) {
    clearSidecarMemory()
  }
  restoredScope.value = current
  const stored = readStored()
  if (!stored) {
    return
  }
  if (stored.open) {
    open.value = true
  }
  if (Array.isArray(stored.messages) && stored.messages.length) {
    messages.value = stored.messages.filter(line => line && line.role && line.text)
  }
  const storedId = Number(stored.conversation_id || 0)
  if (storedId > 0) {
    conversationId.value = storedId
    await loadConversationHistory(storedId)
  }
}

async function loadConversationHistory(id) {
  try {
    const params = { conversation_id: id, ...scopeParams() }
    const { data } = await Innoclapps.request('/aibridge/sidecar/conversation', { params })
    if (Number(data.conversation_id) !== Number(id)) {
      conversationId.value = null
      persistSidecar()
      return
    }
    const restored = []
    for (const row of data.messages || []) {
      if (row.prompt) {
        restored.push({ role: 'user', text: row.prompt })
      }
      const assistant = row.result_text || row.error_text
      if (assistant) {
        restored.push({ role: 'assistant', text: assistant })
      }
    }
    if (restored.length && messages.value.length <= restored.length) {
      messages.value = restored
    }
  } catch {
    conversationId.value = null
    persistSidecar()
  }
}

function onToggle(event) {
  if (typeof event.detail?.open === 'boolean') {
    open.value = event.detail.open
    persistSidecar()
    if (open.value) {
      if (!connection.value) {
        loadConnection()
      }
      restoreSidecar()
    }
  }
}

function closeDrawer() {
  open.value = false
  persistSidecar()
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
      persistSidecar()
    }
  } catch (error) {
    messages.value.push({
      role: 'assistant',
      text: 'خواندن وضعیت دستیار ناموفق بود.',
    })
  }
}

function chatPayload(message) {
  const payload = {
    message,
    page_context: pageContext.value,
  }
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

function mentionToken(value) {
  const match = String(value || '').match(/(^|\s)@([^\s@]*)$/u)
  if (!match) {
    return null
  }

  return match[2]
}

async function searchMention(query) {
  const seq = ++mentionSeq
  mentionOpen.value = true
  mentionResults.value = []
  mentionStatus.value = query ? 'در حال جستجوی @…' : 'عبارت @ خالی است. موجودیتی حدس زده نشد.'
  try {
    await loadScope()
    const { data } = await Innoclapps.request('/aibridge/sidecar/search', {
      params: { q: query, ...scopeParams() },
    })
    if (seq !== mentionSeq) {
      return
    }
    mentionResults.value = Array.isArray(data.results) ? data.results : []
    if (!mentionResults.value.length) {
      mentionStatus.value = data.empty_message || 'برای این عبارت @ موردی پیدا نشد.'
    } else {
      mentionStatus.value = ''
    }
  } catch {
    if (seq === mentionSeq) {
      mentionStatus.value = 'جستجوی @ ناموفق بود.'
      mentionResults.value = []
    }
  }
}

function onDraftInput() {
  const query = mentionToken(draft.value)
  clearTimeout(mentionTimer)
  if (query === null) {
    mentionOpen.value = false
    mentionResults.value = []
    mentionStatus.value = ''
    return
  }
  mentionTimer = setTimeout(() => searchMention(query), 120)
}

function selectMention(row) {
  const token = mentionToken(draft.value)
  if (token === null) {
    return
  }
  draft.value = draft.value.replace(/@([^\s@]*)$/u, `@${row.code} `)
  mentionOpen.value = false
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
  mentionOpen.value = false
  busy.value = true
  persistSidecar()

  try {
    await loadScope()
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
    persistSidecar()
    await nextTick()
    if (logEl.value) {
      logEl.value.scrollTop = logEl.value.scrollHeight
    }
  }
}

watch([workspaceId, companyId], async (next, prev) => {
  const current = `${next[0]}:${next[1]}`
  const previous = `${prev?.[0] || ''}:${prev?.[1] || ''}`
  if (previous !== ':' && previous !== current) {
    clearSidecarMemory()
    restoredScope.value = ''
  }
  if (next[0] && next[1]) {
    await restoreSidecar()
    await loadCopilotRoles()
  } else {
    clearSidecarMemory()
  }
})

onMounted(async () => {
  window.addEventListener('erpsmart-copilot', onToggle)
  await restoreSidecar()
  await loadCopilotRoles()
  if (open.value && !connection.value) {
    await loadConnection()
  }
})

onUnmounted(() => {
  window.removeEventListener('erpsmart-copilot', onToggle)
  persistSidecar()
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

.ai-copilot-roles-note,
.ai-copilot-roles-error {
  margin: 0;
  font-size: 0.75rem;
}

.ai-copilot-roles-error {
  color: #b91c1c;
}

.ai-copilot-role-buttons {
  display: flex;
  flex-wrap: wrap;
  gap: 0.35rem;
}

.ai-copilot-role-buttons button {
  border: 1px solid #d4d4d4;
  border-radius: 0.375rem;
  background: #fff;
  padding: 0.25rem 0.5rem;
  font-size: 0.75rem;
}

.ai-copilot-role-buttons button.active {
  background: #171717;
  color: #fff;
}

.ai-copilot-role-buttons button:disabled {
  opacity: 0.55;
}

.ai-copilot-head p,
.ai-copilot-status,
.ai-copilot-page {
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

.ai-copilot-mention {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  max-height: 8rem;
  overflow: auto;
  border: 1px solid #e5e5e5;
  border-radius: 0.5rem;
  padding: 0.35rem;
}

.ai-copilot-mention-status {
  margin: 0;
  font-size: 0.75rem;
}

.ai-copilot-mention-item {
  border: 0;
  border-radius: 0.4rem;
  background: #eef2ff;
  color: #312e81;
  text-align: start;
  padding: 0.3rem 0.5rem;
  cursor: pointer;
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

@media (max-width: 390px) {
  .ai-copilot-panel {
    inset-inline: 0;
    inset-inline-end: 0;
    bottom: 0;
    width: 100vw;
    max-width: 100vw;
    max-height: min(85vh, 40rem);
    border-radius: 0.75rem 0.75rem 0 0;
  }
}
</style>
