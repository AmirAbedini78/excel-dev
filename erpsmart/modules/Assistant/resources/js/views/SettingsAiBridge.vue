<template>
  <ICard class="max-w-full min-w-0" dir="rtl">
    <ICardHeader>
      <ICardHeading>اتصال مدل</ICardHeading>
    </ICardHeader>
    <ICardBody class="min-w-0">
      <p class="mb-4 text-sm break-words">
        کلیدها در محیط سرور می‌مانند و اینجا فقط «تنظیم‌شده / تنظیم‌نشده» دیده
        می‌شود. نوشتن سند مالی، موجودی و صندوق از این صفحه انجام نمی‌شود.
        کلید ابر فقط در runtime فرایند است و در این فرم وارد نمی‌شود.
      </p>

      <div v-if="loadError" class="text-sm break-words">{{ loadError }}</div>
      <div v-else-if="!ready" class="text-sm">در حال خواندن وضعیت…</div>

      <template v-else>
        <fieldset class="mb-4">
          <legend class="mb-2 text-sm font-semibold">حالت موتور</legend>
          <label
            v-for="mode in connection.modes"
            :key="mode"
            class="mb-1 flex items-start gap-2 text-sm break-words"
          >
            <input v-model="selectedMode" type="radio" name="engine-mode" :value="mode" />
            <span>{{ modeLabel(mode) }}</span>
          </label>
          <p v-if="!(connection.modes || []).length" class="text-sm">حالت موتور در پاسخ سرور نیست.</p>
        </fieldset>

        <fieldset class="mb-4">
          <legend class="mb-2 text-sm font-semibold">سیاست درگاه مدل</legend>
          <p class="mb-2 text-sm break-words">
            پیش‌فرض اول‌محلی است. روی میزبان PHP مدل محلی اجرا نمی‌شود؛ اگر محلی
            در دسترس نباشد همان را صادقانه می‌گوییم.
          </p>
          <label
            v-for="strategy in strategies"
            :key="strategy"
            class="mb-1 flex items-start gap-2 text-sm break-words"
          >
            <input
              v-model="selectedStrategy"
              type="radio"
              name="provider-strategy"
              :value="strategy"
            />
            <span>{{ strategy }} — {{ strategyLabel(strategy) }}</span>
          </label>
          <p v-if="!strategies.length" class="text-sm">سیاست درگاه در پاسخ سرور نیست.</p>
        </fieldset>

        <ul class="mb-4 space-y-1 text-sm break-words">
          <li>حالت ذخیره‌شده: {{ connection.configured_mode || connection.engine_mode }}</li>
          <li>حالت مؤثر dispatch: {{ connection.resolved_mode || connection.engine_mode }}</li>
          <li>سیاست ذخیره‌شده: {{ connection.stored_provider_strategy || connection.provider_strategy }}</li>
          <li>{{ connection.local_status || 'مدل محلی (Ollama) روی میزبان PHP اجرا نمی‌شود.' }}</li>
          <li>مسیر ابر: {{ connection.cloud_status }}</li>
          <li v-for="provider in connection.providers" :key="provider.id">
            {{ provider.label }}:
            {{ provider.configured ? 'تنظیم‌شده' : 'تنظیم‌نشده' }}
          </li>
          <li>کارگر راه دور: {{ workerStatus }}</li>
          <li>
            آدرس SoR:
            {{ connection.sor_configured ? 'تنظیم‌شده' : 'تنظیم‌نشده' }}
          </li>
          <li>
            MCP: {{ connection.mcp_enabled ? 'روشن' : 'خاموش' }}
            (پیش‌فرض {{ connection.mcp_default }}؛ فقط مقدار دقیق 1 روشن می‌کند)
          </li>
          <li>مسیر MCP: {{ connection.mcp_http_path || '/mcp_api.php' }} — خاموش یعنی HTTP 503</li>
          <li v-if="connection.engine">
            ارائه‌دهنده فعلی: {{ connection.engine.provider || '—' }}
            — مدل: {{ connection.engine.model || '—' }}
          </li>
        </ul>

        <ul v-if="connection.engine?.models" class="mb-4 space-y-1 text-sm break-words">
          <li v-for="(models, provider) in connection.engine.models" :key="provider">
            {{ provider }}: {{ (models || []).join('، ') }}
          </li>
        </ul>

        <IButton
          variant="primary"
          text="ذخیره تنظیمات"
          :disabled="saving"
          @click="save"
        />
        <p v-if="notice" class="mt-3 text-sm break-words">{{ notice }}</p>
      </template>
    </ICardBody>
  </ICard>

  <ICard class="mt-6 max-w-full min-w-0" dir="rtl">
    <ICardHeader>
      <ICardHeading>کارگرها</ICardHeading>
    </ICardHeader>
    <ICardBody class="min-w-0">
      <p class="mb-4 text-sm break-words">
        توکن `aiw_` فقط یک‌بار نمایش داده می‌شود. بعد از آن فقط پیشوند می‌ماند.
        این مقدار را در Git ذخیره نکنید. آدرس خالی کارگر یعنی آماده نیست.
        فهرست نود و lease کارگر زنده را ادعا نمی‌کند.
      </p>

      <div v-if="workerDenied" class="text-sm break-words">
        برای دیدن توکن، نود و lease مجوز مدیریت کارگر لازم است.
      </div>
      <div v-else-if="workerError" class="text-sm break-words">{{ workerError }}</div>
      <div v-else-if="!workerReady" class="text-sm">در حال خواندن وضعیت کارگر…</div>

      <template v-else>
        <p class="mb-4 text-sm break-words">وضعیت کارگر: {{ workers.worker_status }}</p>
        <p v-if="!workers.worker_url_configured" class="mb-4 text-sm break-words">
          کارگر راه دور: تنظیم نشده؛ آماده نیست
        </p>

        <section v-if="shownToken" class="mb-4 rounded border border-warning-300 p-3">
          <h3 class="mb-2 text-sm font-semibold">توکن Worker — فقط همین بار</h3>
          <code class="block break-all text-sm" dir="ltr">{{ shownToken }}</code>
          <p class="mt-2 text-sm break-words">
            این مقدار را در فایل تنظیمات Worker محلی قرار دهید و داخل Git ذخیره نکنید.
            پس از بستن این صفحه دوباره نشان داده نمی‌شود.
          </p>
        </section>

        <form class="mb-6 grid w-full max-w-full grid-cols-1 gap-3 sm:grid-cols-2" @submit.prevent="createToken">
          <label class="text-sm break-words">
            نام توکن
            <input
              v-model="tokenLabel"
              class="mt-1 w-full rounded border px-2 py-1"
              maxlength="160"
              placeholder="Local AI Worker"
            />
          </label>
          <label class="text-sm break-words">
            نوع Worker
            <select v-model="workerType" class="mt-1 w-full rounded border px-2 py-1">
              <option value="ollama">Ollama محلی</option>
              <option value="gemini">Gemini API</option>
              <option value="grok">Grok (x.ai)</option>
              <option value="cursor">Cursor Cloud</option>
              <option value="gemini_cursor">Gemini + Cursor</option>
              <option value="gemini_grok">Gemini + Grok</option>
              <option value="cloud_all">Gemini + Grok + Cursor</option>
            </select>
          </label>
          <div class="sm:col-span-2">
            <IButton
              variant="primary"
              text="ساخت توکن"
              :disabled="creating"
              type="submit"
            />
          </div>
        </form>
        <p v-if="workerNotice" class="mb-4 text-sm break-words">{{ workerNotice }}</p>

        <h3 class="mb-2 text-sm font-semibold">نودهای متصل</h3>
        <p class="mb-2 text-sm break-words">
          هر سیستم Worker خودش را اجرا می‌کند. فهرست فقط فضای کاری نگاشت‌شده است.
        </p>
        <div class="mb-6 max-w-full overflow-x-auto">
          <table class="min-w-full text-sm">
            <thead>
              <tr>
                <th class="px-2 py-1 text-right">نام</th>
                <th class="px-2 py-1 text-right">CPU</th>
                <th class="px-2 py-1 text-right">RAM</th>
                <th class="px-2 py-1 text-right">قابلیت‌ها</th>
                <th class="px-2 py-1 text-right">مدل‌ها</th>
                <th class="px-2 py-1 text-right">Job فعال</th>
                <th class="px-2 py-1 text-right">آخرین Heartbeat</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="node in workers.workers || []" :key="node.id">
                <td class="px-2 py-1">
                  {{ node.node_name }}
                  <small class="block">{{ node.os_name }}</small>
                </td>
                <td class="px-2 py-1">
                  {{ node.cpu_cores }}
                  <small class="block">{{ node.cpu_model }}</small>
                </td>
                <td class="px-2 py-1">{{ ramGb(node.ram_mb) }} GB</td>
                <td class="px-2 py-1">{{ (node.capabilities || []).join('، ') }}</td>
                <td class="px-2 py-1">{{ (node.models || []).join('، ') }}</td>
                <td class="px-2 py-1">{{ node.current_jobs }}</td>
                <td class="px-2 py-1">
                  {{ node.last_seen_at_jalali || 'heartbeat ثبت نشده' }}
                  <small class="block">{{ node.heartbeat_label }}</small>
                </td>
              </tr>
              <tr v-if="!(workers.workers || []).length">
                <td class="px-2 py-2" colspan="7">نود متصلی برای این فضای کاری ثبت نشده است.</td>
              </tr>
            </tbody>
          </table>
        </div>

        <h3 class="mb-2 text-sm font-semibold">Leaseها</h3>
        <div class="mb-6 max-w-full overflow-x-auto">
          <table class="min-w-full text-sm">
            <thead>
              <tr>
                <th class="px-2 py-1 text-right">کار</th>
                <th class="px-2 py-1 text-right">وضعیت</th>
                <th class="px-2 py-1 text-right">نود</th>
                <th class="px-2 py-1 text-right">شروع lease</th>
                <th class="px-2 py-1 text-right">انقضای lease</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="lease in workers.leases || []" :key="lease.id">
                <td class="px-2 py-1">{{ lease.id }}</td>
                <td class="px-2 py-1">{{ leaseStatusLabel(lease.status) }}</td>
                <td class="px-2 py-1">{{ lease.worker_node_id || '—' }}</td>
                <td class="px-2 py-1">{{ lease.leased_at_jalali || '—' }}</td>
                <td class="px-2 py-1">{{ lease.lease_expires_at_jalali || '—' }}</td>
              </tr>
              <tr v-if="!(workers.leases || []).length">
                <td class="px-2 py-2" colspan="5">lease فعالی در این فضای کاری نیست.</td>
              </tr>
            </tbody>
          </table>
        </div>

        <h3 class="mb-2 text-sm font-semibold">توکن‌ها</h3>
        <div class="max-w-full overflow-x-auto">
          <table class="min-w-full text-sm">
            <thead>
              <tr>
                <th class="px-2 py-1 text-right">عنوان</th>
                <th class="px-2 py-1 text-right">Prefix</th>
                <th class="px-2 py-1 text-right">قابلیت‌ها</th>
                <th class="px-2 py-1 text-right">ساخته‌شده</th>
                <th class="px-2 py-1 text-right">آخرین استفاده</th>
                <th class="px-2 py-1 text-right">وضعیت</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="token in workers.tokens || []" :key="token.id">
                <td class="px-2 py-1">{{ token.label }}</td>
                <td class="px-2 py-1"><code dir="ltr">{{ token.token_prefix }}…</code></td>
                <td class="px-2 py-1">{{ (token.capabilities || []).join('، ') }}</td>
                <td class="px-2 py-1">{{ token.created_at_jalali || '—' }}</td>
                <td class="px-2 py-1">{{ token.last_used_at_jalali || '—' }}</td>
                <td class="px-2 py-1">
                  {{ token.active ? 'فعال' : 'غیرفعال' }}
                  <button
                    v-if="token.active"
                    class="mr-2 text-sm underline"
                    type="button"
                    :disabled="revokingId === token.id"
                    @click="revokeToken(token.id)"
                  >
                    لغو دسترسی
                  </button>
                </td>
              </tr>
              <tr v-if="!(workers.tokens || []).length">
                <td class="px-2 py-2" colspan="6">توکنی برای این فضای کاری ثبت نشده است.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </template>
    </ICardBody>
  </ICard>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'

const ready = ref(false)
const saving = ref(false)
const notice = ref('')
const loadError = ref('')
const selectedMode = ref('auto')
const selectedStrategy = ref('local_first')
const connection = ref({
  modes: ['host_api', 'remote_worker', 'auto'],
  provider_strategies: ['local_only', 'local_first', 'cloud_first', 'cloud_only'],
  providers: [],
})

const workerReady = ref(false)
const workerDenied = ref(false)
const workerError = ref('')
const workerNotice = ref('')
const creating = ref(false)
const revokingId = ref(0)
const shownToken = ref('')
const tokenLabel = ref('Local AI Worker')
const workerType = ref('ollama')
const workers = ref({
  tokens: [],
  workers: [],
  leases: [],
  worker_status: 'تنظیم نشده؛ آماده نیست',
  worker_url_configured: false,
})

const strategies = computed(() => {
  const list = connection.value.provider_strategies
  return Array.isArray(list) ? list : []
})

const workerStatus = computed(() => {
  if (workerReady.value && workers.value.worker_status) {
    return workers.value.worker_status
  }
  if (!connection.value.worker_url_configured) {
    return 'تنظیم نشده؛ آماده نیست'
  }
  if (connection.value.worker_healthy) {
    return 'سالم؛ کارگر زنده ادعا نمی‌شود'
  }
  return 'آماده نیست؛ heartbeat ثبت نشده'
})

function modeLabel(mode) {
  return (
    {
      host_api: 'Host API روی میزبان PHP',
      remote_worker: 'کارگر راه دور',
      auto: 'خودکار',
    }[mode] || mode
  )
}

function strategyLabel(strategy) {
  return (
    {
      local_only: 'فقط محلی؛ ابر بسته',
      local_first: 'محلی اول؛ ابر در صورت نیاز (پیش‌فرض)',
      cloud_first: 'ابر اول؛ محلی پشتیبان',
      cloud_only: 'فقط ابر',
    }[strategy] || strategy
  )
}

function ramGb(ramMb) {
  return (Number(ramMb || 0) / 1024).toFixed(1)
}

function leaseStatusLabel(status) {
  return (
    {
      leased: 'اختصاص‌یافته',
      running: 'در حال پردازش',
    }[status] || status || '—'
  )
}

function applyConnection(payload) {
  connection.value = payload
  selectedMode.value = payload.stored_mode || payload.configured_mode || payload.engine_mode || 'auto'
  selectedStrategy.value = payload.stored_provider_strategy || payload.provider_strategy || 'local_first'
}

function applyWorkers(payload) {
  workers.value = {
    tokens: payload.tokens || [],
    workers: payload.workers || [],
    leases: payload.leases || [],
    worker_status: payload.worker_status || 'تنظیم نشده؛ آماده نیست',
    worker_url_configured: !!payload.worker_url_configured,
    worker_ready: !!payload.worker_ready,
    worker_healthy: !!payload.worker_healthy,
    llm_round: false,
  }
}

async function load() {
  loadError.value = ''
  try {
    const { data } = await Innoclapps.request('/aibridge/connection')
    if (!data?.connection) {
      loadError.value = 'وضعیت اتصال مدل خالی برگشت.'
      ready.value = false
      return
    }
    applyConnection(data.connection)
    ready.value = true
  } catch (error) {
    const status = error?.response?.status
    loadError.value =
      status === 403
        ? 'مجوز دیدن تنظیمات مدل را ندارید.'
        : 'خواندن وضعیت اتصال مدل ناموفق بود.'
    ready.value = false
  }
}

async function loadWorkers() {
  workerError.value = ''
  workerDenied.value = false
  try {
    const { data } = await Innoclapps.request('/aibridge/workers')
    applyWorkers(data || {})
    workerReady.value = true
  } catch (error) {
    const status = error?.response?.status
    workerReady.value = false
    if (status === 403) {
      workerDenied.value = true
      return
    }
    workerError.value = 'خواندن وضعیت کارگر ناموفق بود.'
  }
}

async function save() {
  saving.value = true
  notice.value = ''
  try {
    const { data } = await Innoclapps.request().put('/aibridge/connection', {
      engine_mode: selectedMode.value,
      provider_strategy: selectedStrategy.value,
    })
    applyConnection(data.connection)
    notice.value = 'سیاست درگاه و حالت موتور ذخیره شد. کلید API در این فرم نوشته نمی‌شود.'
  } catch (error) {
    const status = error?.response?.status
    notice.value =
      status === 403
        ? 'فقط مدیر می‌تواند سیاست مدل را ذخیره کند.'
        : 'ذخیره تنظیمات ناموفق بود.'
  } finally {
    saving.value = false
  }
}

async function createToken() {
  creating.value = true
  workerNotice.value = ''
  try {
    const { data } = await Innoclapps.request().post('/aibridge/workers/tokens', {
      label: tokenLabel.value,
      worker_type: workerType.value,
    })
    shownToken.value = data?.token || ''
    applyWorkers(data || {})
    workerNotice.value = 'توکن Worker ساخته شد؛ فقط همین یک‌بار متن کامل آن نمایش داده می‌شود.'
  } catch (error) {
    const status = error?.response?.status
    workerNotice.value =
      status === 403
        ? 'فقط مدیر با مجوز مدیریت کارگر می‌تواند توکن بسازد.'
        : 'ساخت توکن ناموفق بود.'
  } finally {
    creating.value = false
  }
}

async function revokeToken(id) {
  if (!window.confirm('دسترسی این Worker Token لغو شود؟')) {
    return
  }
  revokingId.value = id
  workerNotice.value = ''
  try {
    const { data } = await Innoclapps.request().post(`/aibridge/workers/tokens/${id}/revoke`)
    applyWorkers(data || {})
    workerNotice.value = 'دسترسی توکن Worker لغو شد.'
  } catch (error) {
    const status = error?.response?.status
    workerNotice.value =
      status === 403
        ? 'فقط مدیر با مجوز مدیریت کارگر می‌تواند توکن را لغو کند.'
        : 'لغو توکن ناموفق بود.'
  } finally {
    revokingId.value = 0
  }
}

onMounted(() => {
  load()
  loadWorkers()
})
</script>
