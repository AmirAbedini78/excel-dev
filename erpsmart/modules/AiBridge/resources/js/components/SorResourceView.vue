<template>
  <MainLayout :overlay="loading">
    <template #actions>
      <NavbarSeparator class="hidden lg:block" />
      <NavbarItems>
        <IButton
          basic
          icon="ChevronLeft"
          text="بازگشت"
          @click="goBack"
        />
        <slot name="actions" :resource="safeResource" />
      </NavbarItems>
    </template>

    <ShellCompanyBar @ready="onScopeReady" />

    <p v-if="loadError" class="mx-auto max-w-5xl text-sm text-danger-600">{{ loadError }}</p>

    <div v-if="componentReady" class="mx-auto max-w-5xl">
      <ICard class="mb-6">
        <ICardBody>
          <ITextDisplay :text="safeResource.display_name || safeResource.name || titleFallback" />
          <dl class="mt-4 grid gap-3 sm:grid-cols-2">
            <div v-for="row in detailRows" :key="row.key">
              <dt class="text-sm text-neutral-500">{{ row.label }}</dt>
              <dd>{{ row.value }}</dd>
            </div>
          </dl>
        </ICardBody>
      </ICard>
      <slot :resource="safeResource" />
    </div>
  </MainLayout>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import ShellCompanyBar from './ShellCompanyBar.vue'

const props = defineProps({
  resourceName: { type: String, required: true },
  indexRoute: { type: String, required: true },
  titleFallback: { type: String, default: '' },
  fields: { type: Array, default: () => [] },
})

const route = useRoute()
const router = useRouter()
const recordId = computed(() => route.params.id)

const resource = ref({})
const loadError = ref('')
const loading = ref(false)
const scopeReady = ref(false)

const componentReady = computed(() => Boolean(resource.value && resource.value.id))
const safeResource = computed(() => resource.value || {})

const detailRows = computed(() => {
  const rows = props.fields.map(field => ({
    key: field.key,
    label: field.label,
    value: safeResource.value[field.key] ?? '—',
  }))
  const known = new Set(props.fields.map(field => field.key))
  Object.keys(safeResource.value || {}).forEach(key => {
    if (key.startsWith('cf_') && !known.has(key)) {
      rows.push({
        key,
        label: key,
        value: safeResource.value[key] ?? '—',
      })
    }
  })
  return rows
})

function goBack() {
  router.push({ name: props.indexRoute })
}

async function fetchRecord() {
  loadError.value = ''
  resource.value = {}

  const id = String(recordId.value || '')
  if (!/^\d+$/.test(id)) {
    loadError.value = 'شناسه رکورد نامعتبر است.'
    return
  }

  if (!scopeReady.value) {
    return
  }

  loading.value = true
  try {
    const { data } = await Innoclapps.request(`/${props.resourceName}/${id}`)
    if (!data || !data.id) {
      loadError.value = 'رکورد در محدوده شرکت نگاشت‌شده پیدا نشد.'
      return
    }
    resource.value = data
  } catch (error) {
    loadError.value = error?.response?.data?.message || 'خواندن رکورد ناموفق بود.'
  } finally {
    loading.value = false
  }
}

function onScopeReady(ready) {
  scopeReady.value = Boolean(ready)
  if (scopeReady.value) {
    fetchRecord()
  } else {
    resource.value = {}
  }
}

watch(recordId, () => {
  if (scopeReady.value) {
    fetchRecord()
  }
})
</script>
