<template>
  <section aria-label="صندوق پیشنهاد">
    <p>تأیید، پیشنهاد را آماده اجرا می‌کند. اجرای اطلاعات پایه دکمه جداگانه دارد.</p>
    <p v-if="notice" role="status">{{ notice }}</p>
    <p v-if="error" role="alert">{{ error }}</p>
    <button v-if="error" type="button" :disabled="busy" @click="load">تازه‌سازی صندوق</button>
    <p v-if="loading">در حال خواندن پیشنهادها…</p>
    <p v-else-if="!error && !rows.length">پیشنهاد بازی نیست.</p>
    <article v-for="row in rows" :key="row.id" class="proposal">
      <h3>{{ row.summary }}</h3>
      <p>{{ statuses[row.status] || row.status }} · نسخه {{ row.row_version }}</p>
      <div class="actions">
        <button type="button" :disabled="busy" @click="showDetail(row)">جزئیات و اثر</button>
        <button v-if="row.status === 'proposed'" type="button" :disabled="busy" @click="transition(row, 'approve')">تأیید</button>
        <button v-if="row.status === 'proposed'" type="button" :disabled="busy" @click="transition(row, 'reject')">رد</button>
        <button
          v-if="row.shell_execute === 'after_approve'"
          type="button"
          :disabled="busy || row.status !== 'approved'"
          @click="transition(row, 'execute')"
        >اجرای اطلاعات پایه</button>
      </div>
      <p v-if="row.shell_execute !== 'after_approve'">اجرای این نوع پیشنهاد در میز عملیات در دسترس نیست.</p>
      <div v-if="details[row.id]">
        <p>اثر پیشنهادی: <bdi>{{ details[row.id].operation }}</bdi> <bdi>{{ details[row.id].entity }}</bdi></p>
        <p v-if="details[row.id].record_id">شناسه رکورد: {{ details[row.id].record_id }}</p>
        <pre v-if="details[row.id].data" dir="ltr">{{ JSON.stringify(details[row.id].data, null, 2) }}</pre>
      </div>
    </article>
  </section>
</template>

<script setup>
import { onMounted, ref } from 'vue'

const props = defineProps({ scope: { type: Object, required: true } })
const rows = ref([])
const details = ref({})
const busy = ref(false)
const loading = ref(true)
const notice = ref('')
const error = ref('')
const requestKeys = new Map()

const labels = { approve: 'تأیید', reject: 'رد', execute: 'اجرای اطلاعات پایه' }
const statuses = { proposed: 'در انتظار بررسی', approved: 'تأییدشده', rejected: 'ردشده', executed: 'اجراشده' }

const validateStatus = (status) => (status >= 200 && status < 300) || [403, 404, 409, 422].includes(status)

function errorMessage(response, fallback) {
  const code = response?.data?.error
  if (response?.status === 403) return 'مجوز لازم برای این عملیات یا شرکت را ندارید.'
  if (code === 'version_conflict' || code === 'invalid_transition') return 'وضعیت پیشنهاد تغییر کرده است. صندوق را تازه‌سازی کنید.'
  return fallback
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    const response = await Innoclapps.request().get('/aibridge/proposals/inbox', { params: props.scope, validateStatus })
    if (!response.data.ok) {
      rows.value = []
      error.value = errorMessage(response, 'خواندن صندوق پیشنهاد ناموفق بود.')
      return
    }
    rows.value = response.data.proposals
    details.value = {}
  } catch (err) {
    rows.value = []
    error.value = errorMessage(err.response, 'خواندن صندوق پیشنهاد ناموفق بود.')
  } finally {
    loading.value = false
  }
}

async function showDetail(row) {
  busy.value = true
  error.value = ''
  try {
    const response = await Innoclapps.request().get('/aibridge/operations/proposals/' + row.id, { params: props.scope, validateStatus })
    if (!response.data.ok) {
      error.value = errorMessage(response, 'خواندن جزئیات پیشنهاد ناموفق بود.')
      return
    }
    details.value[row.id] = response.data.effect
  } catch (err) {
    error.value = errorMessage(err.response, 'خواندن جزئیات پیشنهاد ناموفق بود.')
  } finally {
    busy.value = false
  }
}

async function transition(row, action) {
  if (busy.value || !window.confirm(labels[action] + ' این پیشنهاد ثبت شود؟')) return
  const attempt = [row.id, row.row_version, action].join(':')
  if (!requestKeys.has(attempt)) {
    const bytes = crypto.getRandomValues(new Uint8Array(16))
    requestKeys.set(attempt, Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join(''))
  }

  busy.value = true
  error.value = ''
  notice.value = ''
  try {
    const response = await Innoclapps.request().post('/aibridge/operations/proposals/' + row.id + '/' + action, {
      ...props.scope,
      expected_version: Number(row.row_version),
      idempotency_key: requestKeys.get(attempt),
    }, { validateStatus })
    if (!response.data.ok) {
      error.value = errorMessage(response, 'درخواست انتقال وضعیت پذیرفته نشد.')
      return
    }
    requestKeys.delete(attempt)
    notice.value = statuses[response.data.status] || 'وضعیت پیشنهاد ثبت شد.'
    await load()
  } catch (err) {
    error.value = errorMessage(err.response, 'نتیجه درخواست مشخص نیست. برای تلاش دوباره از همین دکمه استفاده کنید.')
  } finally {
    busy.value = false
  }
}

onMounted(load)
</script>

<style scoped>
.proposal {
  border-block-start: 1px solid #cbd5e1;
  padding-block: 0.75rem;
}
.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}
button {
  border: 1px solid currentColor;
  border-radius: 0.35rem;
  padding: 0.25rem 0.65rem;
}
button:disabled {
  opacity: 0.5;
}
pre {
  overflow: auto;
  max-inline-size: 100%;
}
</style>
