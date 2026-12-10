<template>
  <div dir="rtl" class="xl-root">
    <header class="xl-head">
      <h1>{{ page.title }}</h1>
      <p>{{ page.lead }}</p>
      <p class="xl-source">مسیر اکسل‌دو: {{ page.source }}</p>
    </header>

    <p v-if="error" class="xl-error">{{ error }}</p>
    <p v-else-if="loading && section !== 'agent'">در حال خواندن از هسته اکسل‌دو…</p>

    <section v-if="section === 'agent'" class="xl-card xl-agent">
      <div class="xl-tools">
        <h2>ابزارهای خواندنی</h2>
        <button
          v-for="tool in quickTools"
          :key="tool.name"
          type="button"
          :disabled="busy"
          @click="ask(tool.prompt)"
        >
          {{ tool.label }}
        </button>
        <ul>
          <li v-for="tool in catalog" :key="tool.name">
            <strong>{{ tool.name }}</strong>
            <span>{{ tool.description }}</span>
          </li>
        </ul>
      </div>
      <div class="xl-chat">
        <p v-if="connection" class="xl-meta">{{ connectionLine }}</p>
        <div ref="logEl" class="xl-log">
          <article v-for="(line, index) in messages" :key="index" :class="line.role">
            <p>{{ line.text }}</p>
          </article>
        </div>
        <form class="xl-form" @submit.prevent="send">
          <input
            v-model="draft"
            dir="rtl"
            type="text"
            placeholder="مثلاً: موجودی انبار، فاکتور فروش، تراز، خزانه"
            :disabled="busy"
          />
          <button type="submit" :disabled="busy || !draft.trim()">ارسال</button>
        </form>
      </div>
    </section>

    <section v-if="section === 'master'" class="xl-card">
      <form class="xl-form" @submit.prevent="searchMaster">
        <select v-model="kind">
          <option value="parties">طرف‌حساب</option>
          <option value="items">کالا</option>
        </select>
        <input v-model="query" dir="rtl" type="text" placeholder="نام، کد یا بخشی از آن" />
        <button type="submit" :disabled="busy">جستجو</button>
      </form>
      <DataTable :columns="masterColumns" :rows="rows" empty="طرف‌حساب یا کالایی با این عبارت نیست." />
    </section>

    <section v-if="section === 'accounting'" class="xl-card">
      <p v-if="trialMeta">
        تعداد حساب: {{ trialMeta.row_count }} — جمع بدهکار: {{ trialMeta.total_debit }} — جمع بستانکار:
        {{ trialMeta.total_credit }}
      </p>
      <DataTable :columns="trialColumns" :rows="trialRows" empty="حساب فعالی برای نمایش نیست." />
    </section>

    <section v-if="section === 'inventory'" class="xl-card">
      <h2>انبارها</h2>
      <DataTable :columns="warehouseColumns" :rows="warehouses" empty="انبار فعالی ثبت نشده است." />
      <h2>موجودی کالا</h2>
      <DataTable :columns="stockColumns" :rows="stockRows" empty="کالای فعالی برای موجودی نیست." />
    </section>

    <section v-if="section === 'sales'" class="xl-card">
      <DataTable :columns="salesColumns" :rows="rows" empty="سند فروشی در شرکت فعال نیست." />
    </section>

    <section v-if="section === 'treasury'" class="xl-card">
      <h2>حساب‌های صندوق و بانک</h2>
      <DataTable :columns="cashColumns" :rows="cashRows" empty="حساب خزانه فعالی نیست." />
      <h2>چک‌ها</h2>
      <p v-if="checkMeta">تعداد: {{ checkMeta.total_count }} — جمع مبلغ: {{ checkMeta.total_amount }}</p>
      <DataTable :columns="checkColumns" :rows="checkRows" empty="چکی برای این شرکت نیست." />
    </section>

    <section v-if="section === 'proposals'" class="xl-card">
      <p>دکمه تأیید فقط اعلام صریح است و سند، موجودی یا صندوق ثبت نمی‌کند.</p>
      <article v-for="row in proposals" :key="row.id" class="xl-proposal">
        <h3>{{ row.summary }}</h3>
        <p>{{ row.tool_name }} — ریسک {{ row.risk_level }} — {{ row.status }}</p>
        <button type="button" :disabled="busy" @click="confirmRow(row)">تأیید صریح (بدون ثبت)</button>
        <p v-if="notes[row.id]">{{ notes[row.id] }}</p>
      </article>
      <p v-if="!loading && !proposals.length">پیشنهاد بازی نیست.</p>
    </section>
  </div>
</template>

<script setup>
import { computed, defineComponent, h, nextTick, ref, watch } from 'vue'
import { useRoute } from 'vue-router'

const DataTable = defineComponent({
  props: {
    columns: { type: Array, required: true },
    rows: { type: Array, required: true },
    empty: { type: String, default: 'ردیفی نیست.' },
  },
  setup(props) {
    return () => {
      if (!props.rows.length) {
        return h('p', props.empty)
      }
      return h('table', [
        h('thead', [h('tr', props.columns.map(column => h('th', column.label)))]),
        h('tbody', props.rows.map((row, index) => h('tr', { key: row.id || index }, props.columns.map(column => h('td', String(row[column.key] ?? '')))))),
      ])
    }
  },
})

const route = useRoute()
const loading = ref(true)
const busy = ref(false)
const error = ref('')
const section = computed(() => route.params.section || 'agent')

const pages = {
  agent: {
    title: 'دستیار هوشمند',
    lead: 'همان ایجنت و چت اکسل‌دو. پیام‌ها ابزارهای خواندنی هسته را صدا می‌زنند. مدل محلی لازم نیست.',
    source: 'index.php?page=ai',
  },
  master: {
    title: 'طرف‌حساب و کالا',
    lead: 'اطلاعات پایه شرکت فعال. از این صفحه رکورد جدید ساخته نمی‌شود.',
    source: 'index.php?page=industrial (طرف‌حساب و کالا)',
  },
  accounting: {
    title: 'حسابداری',
    lead: 'تراز آزمایشی حساب‌های فعال. ثبت سند از این صفحه بسته است.',
    source: 'index.php?page=industrial',
  },
  inventory: {
    title: 'انبار و موجودی',
    lead: 'انبارها و وضعیت موجودی. رسید، رزرو یا خروج از اینجا ثبت نمی‌شود.',
    source: 'index.php?page=inventory',
  },
  sales: {
    title: 'فروش و فاکتور',
    lead: 'آخرین اسناد فروش. صدور یا تأیید فاکتور از اینجا انجام نمی‌شود.',
    source: 'index.php?page=crm و اسناد فروش',
  },
  treasury: {
    title: 'خزانه',
    lead: 'حساب‌های صندوق و بانک و چک‌ها. دریافت، پرداخت یا پاس چک از اینجا انجام نمی‌شود.',
    source: 'index.php?page=industrial (صندوق، بانک و چک)',
  },
  proposals: {
    title: 'صندوق پیشنهاد',
    lead: 'پیشنهادهای باز دستیار. تأیید اینجا اجرا یا ثبت مالی نیست.',
    source: 'index.php?page=ai (صندوق پیشنهاد)',
  },
}

const page = computed(() => pages[section.value] || pages.agent)
const connection = ref(null)
const catalog = ref([])
const messages = ref([])
const draft = ref('')
const logEl = ref(null)
const kind = ref('parties')
const query = ref('')
const rows = ref([])
const trialRows = ref([])
const trialMeta = ref(null)
const warehouses = ref([])
const stockRows = ref([])
const cashRows = ref([])
const checkRows = ref([])
const checkMeta = ref(null)
const proposals = ref([])
const notes = ref({})

const quickTools = [
  { name: 'tools', label: 'فهرست ابزارها', prompt: 'ابزارها' },
  { name: 'trial', label: 'تراز آزمایشی', prompt: 'تراز آزمایشی' },
  { name: 'stock', label: 'موجودی انبار', prompt: 'موجودی انبار' },
  { name: 'sales', label: 'فاکتور فروش', prompt: 'فاکتور فروش' },
  { name: 'treasury', label: 'خزانه و چک', prompt: 'خزانه و چک' },
  { name: 'inbox', label: 'صندوق پیشنهاد', prompt: 'صندوق پیشنهاد' },
]

const masterColumns = [
  { key: 'code', label: 'کد' },
  { key: 'name', label: 'نام' },
  { key: 'party_type', label: 'نوع طرف' },
  { key: 'item_type', label: 'نوع کالا' },
]
const trialColumns = [
  { key: 'code', label: 'کد' },
  { key: 'name', label: 'نام' },
  { key: 'account_type', label: 'نوع' },
  { key: 'debit', label: 'بدهکار' },
  { key: 'credit', label: 'بستانکار' },
  { key: 'balance', label: 'مانده' },
]
const warehouseColumns = [
  { key: 'code', label: 'کد' },
  { key: 'name', label: 'نام' },
  { key: 'warehouse_type', label: 'نوع' },
]
const stockColumns = [
  { key: 'code', label: 'کد' },
  { key: 'name', label: 'نام' },
  { key: 'on_hand', label: 'موجود' },
  { key: 'reserved', label: 'رزرو' },
  { key: 'available', label: 'قابل‌فروش' },
  { key: 'expected_inbound', label: 'ورودی مورد انتظار' },
]
const salesColumns = [
  { key: 'document_no', label: 'شماره' },
  { key: 'document_date', label: 'تاریخ' },
  { key: 'party_name', label: 'طرف' },
  { key: 'doc_type', label: 'نوع' },
  { key: 'net_total', label: 'خالص' },
  { key: 'workflow_status', label: 'وضعیت' },
]
const cashColumns = [
  { key: 'code', label: 'کد' },
  { key: 'name', label: 'نام' },
  { key: 'account_kind', label: 'نوع' },
  { key: 'bank_name', label: 'بانک' },
  { key: 'account_no', label: 'شماره حساب' },
]
const checkColumns = [
  { key: 'check_no', label: 'شماره چک' },
  { key: 'direction', label: 'جهت' },
  { key: 'party_name', label: 'طرف' },
  { key: 'amount', label: 'مبلغ' },
  { key: 'due_date', label: 'سررسید' },
  { key: 'status', label: 'وضعیت' },
]

const connectionLine = computed(() => {
  if (!connection.value) return 'در حال خواندن اتصال…'
  return connection.value.root_in_process
    ? 'هسته PHP اکسل‌دو داخل همین فرایند وصل است. نوشتن سند، موجودی و صندوق بسته است.'
    : 'هسته اکسل‌دو در این فرایند پیدا نشد.'
})

function asRows(payload) {
  const result = payload?.result
  if (Array.isArray(result)) return result
  if (Array.isArray(result?.rows)) return result.rows
  if (Array.isArray(payload?.rows)) return payload.rows
  return []
}

async function readTool(tool, params = {}) {
  const { data } = await Innoclapps.request().get('/aibridge/operations/read', {
    params: { tool, ...params },
  })
  if (!data.ok) {
    throw new Error(data.message || data.error || 'خواندن ناموفق بود.')
  }
  return data
}

async function loadAgent() {
  const { data } = await Innoclapps.request('/aibridge/connection')
  connection.value = data.connection
  catalog.value = data.tools || []
  if (!messages.value.length) {
    messages.value.push({ role: 'assistant', text: data.greeting || connectionLine.value })
  }
}

async function loadMaster() {
  const data = await readTool(kind.value === 'items' ? 'search_items' : 'search_parties', {
    query: query.value.trim() || '%',
  })
  rows.value = asRows(data)
}

async function loadTrial() {
  const { data } = await Innoclapps.request('/aibridge/operations/trial-balance')
  if (!data.ok) {
    throw new Error(data.message || data.error || 'خواندن تراز ناموفق بود.')
  }
  trialMeta.value = data
  trialRows.value = Array.isArray(data.rows) ? data.rows : []
}

async function loadInventory() {
  const [warehouseData, stockData] = await Promise.all([
    readTool('search_warehouses', { query: '' }),
    readTool('inventory_position', { limit: 40 }),
  ])
  warehouses.value = asRows(warehouseData)
  stockRows.value = asRows(stockData)
}

async function loadSales() {
  const data = await readTool('recent_sales', { limit: 40 })
  rows.value = asRows(data)
}

async function loadTreasury() {
  const [cashData, checkData] = await Promise.all([
    readTool('search_cash_accounts', { query: '%' }),
    readTool('check_analytics', { limit: 40 }),
  ])
  cashRows.value = asRows(cashData)
  checkRows.value = asRows(checkData)
  checkMeta.value = checkData.result || null
}

async function loadProposals() {
  const { data } = await Innoclapps.request('/aibridge/operations')
  if (!data.ok) {
    throw new Error(data.message || data.error || 'خواندن صندوق ناموفق بود.')
  }
  proposals.value = data.proposals || []
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    if (section.value === 'agent') await loadAgent()
    else if (section.value === 'master') await loadMaster()
    else if (section.value === 'accounting') await loadTrial()
    else if (section.value === 'inventory') await loadInventory()
    else if (section.value === 'sales') await loadSales()
    else if (section.value === 'treasury') await loadTreasury()
    else if (section.value === 'proposals') await loadProposals()
    else error.value = 'این بخش در منوی اکسل نیست.'
  } catch (err) {
    error.value = err?.response?.data?.message || err?.message || 'ارتباط با هسته اکسل‌دو برقرار نشد.'
  } finally {
    loading.value = false
  }
}

async function searchMaster() {
  busy.value = true
  error.value = ''
  try {
    await loadMaster()
  } catch (err) {
    error.value = err?.response?.data?.message || err?.message || 'جستجو ناموفق بود.'
  } finally {
    busy.value = false
  }
}

function ask(prompt) {
  draft.value = prompt
  send()
}

async function send() {
  const message = draft.value.trim()
  if (!message || busy.value) return
  messages.value.push({ role: 'user', text: message })
  draft.value = ''
  busy.value = true
  try {
    const { data } = await Innoclapps.request().post('/aibridge/chat', { message })
    connection.value = data.connection || connection.value
    if (Array.isArray(data.tools) && data.tools.length) catalog.value = data.tools
    messages.value.push({ role: 'assistant', text: data.reply || 'پاسخی دریافت نشد.' })
  } catch (err) {
    messages.value.push({
      role: 'assistant',
      text: err?.response?.data?.message || 'درخواست چت ناموفق بود.',
    })
  } finally {
    busy.value = false
    await nextTick()
    if (logEl.value) logEl.value.scrollTop = logEl.value.scrollHeight
  }
}

async function confirmRow(row) {
  if (!window.confirm('این کار فقط تأیید صریح است و سند، موجودی یا صندوق ثبت نمی‌کند. ادامه می‌دهید؟')) return
  busy.value = true
  try {
    const { data } = await Innoclapps.request().post(`/aibridge/operations/proposals/${row.id}/confirm`, {
      confirm: 1,
    })
    notes.value = { ...notes.value, [row.id]: data.message || 'اجرا نشد.' }
  } catch {
    notes.value = { ...notes.value, [row.id]: 'تأیید ناموفق بود و چیزی ثبت نشد.' }
  } finally {
    busy.value = false
  }
}

watch(() => route.params.section, load, { immediate: true })
</script>

<style scoped>
.xl-root {
  direction: rtl;
  text-align: start;
  padding: 1.25rem;
  max-width: 72rem;
}
.xl-head h1,
.xl-card h2,
.xl-card h3 {
  margin: 0 0 0.4rem;
}
.xl-source,
.xl-meta {
  color: #525252;
  font-size: 0.92rem;
}
.xl-card {
  margin-top: 1rem;
  padding: 1rem;
  border: 1px solid #e5e5e5;
  border-radius: 0.75rem;
  background: #fff;
}
.xl-agent {
  display: grid;
  grid-template-columns: 16rem 1fr;
  gap: 1rem;
}
.xl-tools button,
.xl-form button,
.xl-proposal button {
  margin: 0.2rem;
  padding: 0.35rem 0.6rem;
}
.xl-tools ul {
  margin: 0.75rem 0 0;
  padding: 0;
  list-style: none;
}
.xl-tools li {
  margin-bottom: 0.45rem;
}
.xl-tools span {
  display: block;
  color: #525252;
}
.xl-log {
  min-height: 16rem;
  max-height: 28rem;
  overflow: auto;
  border: 1px solid #eee;
  border-radius: 0.5rem;
  padding: 0.75rem;
}
.xl-log .user {
  text-align: start;
  background: #f5f5f4;
  border-radius: 0.5rem;
  padding: 0.4rem 0.6rem;
  margin-bottom: 0.5rem;
}
.xl-log .assistant {
  margin-bottom: 0.75rem;
  white-space: pre-wrap;
}
.xl-form {
  display: flex;
  gap: 0.5rem;
  margin-top: 0.75rem;
}
.xl-form input,
.xl-form select {
  padding: 0.4rem 0.6rem;
}
.xl-form input {
  flex: 1;
}
.xl-root table {
  width: 100%;
  border-collapse: collapse;
  margin: 0.5rem 0 1rem;
}
.xl-root th,
.xl-root td {
  text-align: start;
  padding: 0.35rem 0.5rem;
  border-bottom: 1px solid #eee;
}
.xl-error {
  color: #9f1239;
}
@media (max-width: 800px) {
  .xl-agent {
    grid-template-columns: 1fr;
  }
}
</style>
