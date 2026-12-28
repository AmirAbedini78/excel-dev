<template>
  <div dir="rtl" class="ops-root">
    <header class="ops-head">
      <h1>عملیات</h1>
      <p>خواندن از هسته PHP ریشه مخزن، داخل همین پوسته. ثبت سند، موجودی یا صندوق از اینجا انجام نمی‌شود.</p>
    </header>

    <label>
      شرکت نگاشت‌شده
      <select :value="selectedBinding" :disabled="loading" @change="choose($event.target.value); loadSection()">
        <option value="">انتخاب شرکت</option>
        <option
          v-for="row in usableBindings"
          :key="`${row.workspace_id}:${row.company_id}`"
          :value="`${row.workspace_id}:${row.company_id}`"
        >
          {{ row.workspace_name }} / {{ row.company_name }}
        </option>
      </select>
    </label>
    <p v-if="scopeError" class="ops-error">{{ scopeError }}</p>
    <p v-if="error" class="ops-error">{{ error }}</p>
    <p v-else-if="loading">در حال خواندن داده‌های ریشه…</p>

    <section v-if="section === 'snapshot' && snapshot" class="ops-card">
      <h2>{{ companyName }}</h2>
      <ul>
        <li v-for="(value, key) in counts" :key="key">{{ countLabel(key) }}: {{ value }}</li>
      </ul>
      <p>جمع فروش ثبت‌شده: {{ totals.sales ?? 0 }} — جمع خرید ثبت‌شده: {{ totals.purchases ?? 0 }}</p>
    </section>

    <section v-if="section === 'master'" class="ops-card">
      <h2>طرف‌حساب و کالا</h2>
      <form class="ops-form" @submit.prevent="search">
        <select v-model="kind">
          <option value="parties">طرف‌حساب</option>
          <option value="items">کالا</option>
          <option value="customer">مشتری (اطلاعات پایه)</option>
          <option value="supplier">تأمین‌کننده</option>
          <option value="product">کالا/خدمت</option>
        </select>
        <input v-model="query" dir="rtl" type="text" placeholder="مثلاً سپهر یا کالای نمونه" />
        <button type="submit" :disabled="busy">جستجو</button>
      </form>
      <table v-if="rows.length">
        <thead>
          <tr>
            <th>کد</th>
            <th>نام</th>
            <th>نوع</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in rows" :key="row.id">
            <td>{{ row.code }}</td>
            <td>{{ row.name }}</td>
            <td>{{ row.party_type || row.item_type || '' }}</td>
          </tr>
        </tbody>
      </table>
      <p v-else-if="searched">ردیفی پیدا نشد.</p>
    </section>

    <ShellProposalInbox
      v-if="section === 'proposals' && selectedBinding && !loading && !error"
      :key="selectedBinding"
      :scope="scopeParams()"
      class="ops-card"
    />

    <section v-if="section === 'trial'" class="ops-card">
      <h2>تراز آزمایشی</h2>
      <p>خواندن از حساب‌های شرکت فعال. از این صفحه سند، موجودی یا صندوق ثبت نمی‌شود.</p>
      <p v-if="trialMeta">تعداد حساب: {{ trialMeta.row_count }} — جمع بدهکار: {{ trialMeta.total_debit }} — جمع بستانکار: {{ trialMeta.total_credit }}</p>
      <table v-if="trialRows.length">
        <thead>
          <tr>
            <th>کد</th>
            <th>نام</th>
            <th>نوع</th>
            <th>بدهکار</th>
            <th>بستانکار</th>
            <th>مانده</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in trialRows" :key="row.id">
            <td>{{ row.code }}</td>
            <td>{{ row.name }}</td>
            <td>{{ row.account_type }}</td>
            <td>{{ row.debit }}</td>
            <td>{{ row.credit }}</td>
            <td>{{ row.balance }}</td>
          </tr>
        </tbody>
      </table>
      <p v-else-if="!loading">حساب فعالی برای نمایش نیست.</p>
    </section>

    <section v-if="section === 'capabilities'" class="ops-card">
      <h2>توانایی‌های خواندنی</h2>
      <ul>
        <li v-for="tool in catalog" :key="tool.name">
          <strong>{{ tool.name }}</strong>
          — {{ tool.description }}
        </li>
      </ul>
      <p v-if="skillCount !== null">مهارت‌های ثبت‌شده در هسته: {{ skillCount }}</p>
    </section>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import ShellProposalInbox from './ShellProposalInbox.vue'
import { useShellScope } from '../composables/useShellScope'

const route = useRoute()
const loading = ref(true)
const busy = ref(false)
const error = ref('')
const snapshot = ref(null)
const catalog = ref([])
const capabilities = ref(null)
const kind = ref('parties')
const query = ref('سپهر')
const rows = ref([])
const searched = ref(false)
const { bindings, workspaceId, companyId, scopeError, loadScope, scopeParams, choose } = useShellScope()
const usableBindings = computed(() => bindings.value.filter((row) => row.usable))
const selectedBinding = computed(() => (workspaceId.value && companyId.value ? `${workspaceId.value}:${companyId.value}` : ''))
const trialRows = ref([])
const trialMeta = ref(null)

const section = computed(() => route.params.section || 'snapshot')
const nativeBySection = {
  master: '/parties',
  trial: '/trial-balance-lines',
  proposals: '/ai-proposals',
}
const companyName = computed(() => snapshot.value?.company?.name || 'شرکت')
const counts = computed(() => snapshot.value?.counts || {})
const totals = computed(() => snapshot.value?.totals || {})
const skillCount = computed(() => {
  const skills = capabilities.value?.skills
  return Array.isArray(skills) ? skills.length : null
})

const labels = {
  parties: 'طرف‌حساب',
  items: 'کالا',
  vouchers: 'سند',
  purchases: 'خرید',
  sales: 'فروش',
  checks: 'چک',
}

function countLabel(key) {
  return labels[key] || key
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    await loadScope()
    if (!workspaceId.value || !companyId.value || section.value === 'proposals') {
      return
    }
    const { data } = await Innoclapps.request('/aibridge/operations', { params: scopeParams() })
    if (!data.ok) {
      error.value = data.message || data.error || 'خواندن عملیات ناموفق بود.'
      return
    }
    snapshot.value = data.snapshot
    catalog.value = data.catalog || []
    capabilities.value = data.capabilities
  } catch (err) {
    error.value = err?.response?.data?.message || err?.response?.data?.error || 'ارتباط با هسته ریشه برقرار نشد.'
  } finally {
    loading.value = false
  }
}

async function loadTrial() {
  if (!selectedBinding.value) return
  try {
    const { data } = await Innoclapps.request('/aibridge/operations/trial-balance', { params: scopeParams() })
    if (!data.ok) {
      error.value = data.message || data.error || 'خواندن تراز ناموفق بود.'
      trialRows.value = []
      trialMeta.value = null
      return
    }
    trialMeta.value = data
    trialRows.value = Array.isArray(data.rows) ? data.rows : []
  } catch (err) {
    error.value = err?.response?.data?.message || err?.response?.data?.error || 'خواندن تراز ناموفق بود.'
  }
}

async function search() {
  if (!selectedBinding.value) return
  busy.value = true
  searched.value = true
  rows.value = []
  try {
    const { data } = await Innoclapps.request().get('/aibridge/operations/search', {
      params: { kind: kind.value, query: query.value, ...scopeParams() },
    })
    const result = data.result
    rows.value = Array.isArray(result) ? result : result?.rows || data.rows || []
  } catch (err) {
    error.value = err?.response?.data?.message || 'جستجو ناموفق بود.'
  } finally {
    busy.value = false
  }
}

async function loadSection() {
  if (nativeBySection[section.value]) {
    window.location.replace(nativeBySection[section.value])
    return
  }
  rows.value = []
  trialRows.value = []
  trialMeta.value = null
  searched.value = false
  snapshot.value = null
  await load()
  if (section.value === 'master') await search()
  if (section.value === 'trial') await loadTrial()
}

onMounted(loadSection)
watch(() => route.params.section, loadSection)
</script>

<style scoped>
.ops-root {
  direction: rtl;
  text-align: start;
  padding: 1.25rem;
  max-width: 56rem;
}
.ops-head h1,
.ops-card h2,
.ops-card h3 {
  margin: 0 0 0.5rem;
}
.ops-card {
  margin-top: 1rem;
  padding: 1rem;
  border: 1px solid #e5e5e5;
  border-radius: 0.75rem;
  background: #fff;
}
.ops-form {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  margin-bottom: 0.75rem;
}
.ops-form input,
.ops-form select,
.ops-form button,
.ops-proposal button {
  padding: 0.4rem 0.6rem;
}
.ops-root table {
  width: 100%;
  border-collapse: collapse;
}
.ops-root th,
.ops-root td {
  text-align: start;
  padding: 0.35rem 0.5rem;
  border-bottom: 1px solid #eee;
}
.ops-error {
  color: #9f1239;
}
.ops-proposal {
  margin-top: 0.75rem;
}
</style>
