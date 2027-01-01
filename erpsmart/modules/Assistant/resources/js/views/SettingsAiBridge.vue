<template>
  <ICard>
    <ICardHeader>
      <ICardHeading>اتصال مدل</ICardHeading>
    </ICardHeader>
    <ICardBody>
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

const strategies = computed(() => {
  const list = connection.value.provider_strategies
  return Array.isArray(list) ? list : []
})

const workerStatus = computed(() => {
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

function applyConnection(payload) {
  connection.value = payload
  selectedMode.value = payload.stored_mode || payload.configured_mode || payload.engine_mode || 'auto'
  selectedStrategy.value = payload.stored_provider_strategy || payload.provider_strategy || 'local_first'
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

onMounted(load)
</script>
