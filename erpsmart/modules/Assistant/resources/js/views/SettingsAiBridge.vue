<template>
  <ICard>
    <ICardHeader>
      <ICardHeading>اتصال مدل</ICardHeading>
    </ICardHeader>
    <ICardBody>
      <p class="mb-4 text-sm">
        کلیدها در محیط سرور می‌مانند و اینجا فقط «تنظیم‌شده / تنظیم‌نشده» دیده
        می‌شود. نوشتن سند مالی، موجودی و صندوق از این صفحه انجام نمی‌شود.
      </p>

      <div v-if="!ready" class="text-sm">در حال خواندن وضعیت…</div>

      <template v-else>
        <fieldset class="mb-4">
          <legend class="mb-2 text-sm font-semibold">حالت موتور</legend>
          <label
            v-for="mode in connection.modes"
            :key="mode"
            class="mb-1 flex items-center gap-2 text-sm"
          >
            <input v-model="selectedMode" type="radio" name="engine-mode" :value="mode" />
            <span>{{ mode }}</span>
          </label>
        </fieldset>

        <ul class="mb-4 space-y-1 text-sm">
          <li>حالت ذخیره‌شده: {{ connection.configured_mode || connection.engine_mode }}</li>
          <li>حالت مؤثر dispatch: {{ connection.resolved_mode || connection.engine_mode }}</li>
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

        <ul v-if="connection.engine?.models" class="mb-4 space-y-1 text-sm">
          <li v-for="(models, provider) in connection.engine.models" :key="provider">
            {{ provider }}: {{ (models || []).join('، ') }}
          </li>
        </ul>

        <IButton
          variant="primary"
          text="ذخیره حالت"
          :disabled="saving"
          @click="save"
        />
        <p v-if="notice" class="mt-3 text-sm">{{ notice }}</p>
      </template>
    </ICardBody>
  </ICard>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'

const ready = ref(false)
const saving = ref(false)
const notice = ref('')
const selectedMode = ref('auto')
const connection = ref({
  modes: ['host_api', 'remote_worker', 'auto'],
  providers: [],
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

function applyConnection(payload) {
  connection.value = payload
  selectedMode.value = payload.stored_mode || payload.configured_mode || payload.engine_mode || 'auto'
}

async function load() {
  const { data } = await Innoclapps.request('/aibridge/connection')
  applyConnection(data.connection)
  ready.value = true
}

async function save() {
  saving.value = true
  notice.value = ''
  try {
    const { data } = await Innoclapps.request().put('/aibridge/connection', {
      engine_mode: selectedMode.value,
    })
    applyConnection(data.connection)
    notice.value = 'حالت موتور ذخیره شد. کلید API در این فرم نوشته نمی‌شود.'
  } catch (error) {
    notice.value = 'ذخیره حالت ناموفق بود.'
  } finally {
    saving.value = false
  }
}

onMounted(load)
</script>
