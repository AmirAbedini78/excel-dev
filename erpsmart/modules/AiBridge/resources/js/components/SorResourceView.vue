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

      <ICard v-for="group in relatedState" :key="group.name" class="mb-6">
        <ICardBody>
          <h2 class="mb-3 text-lg font-semibold">{{ group.title }}</h2>
          <p v-if="!group.loaded" class="text-sm text-neutral-500">در حال خواندن سطرها…</p>
          <p v-else-if="group.error" class="text-sm text-danger-600">{{ group.error }}</p>
          <p v-else-if="group.loaded && group.rows.length === 0" class="text-sm text-neutral-500">
            برای این سند سطری ثبت نشده است.
          </p>
          <div v-else-if="group.rows.length" class="overflow-x-auto">
            <table class="w-full text-sm">
              <thead>
                <tr>
                  <th
                    v-for="col in group.columns"
                    :key="col.key"
                    class="border-b border-neutral-200 px-2 py-2 text-start font-medium"
                  >
                    {{ col.label }}
                  </th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="row in group.rows" :key="row.id">
                  <td
                    v-for="col in group.columns"
                    :key="col.key"
                    class="border-b border-neutral-100 px-2 py-2"
                  >
                    {{ row[col.key] ?? '—' }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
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
  relatedName: { type: String, default: '' },
  relatedTitle: { type: String, default: 'سطرها' },
  relatedColumns: { type: Array, default: () => [] },
  relatedGroups: { type: Array, default: () => [] },
})

const route = useRoute()
const router = useRouter()
const recordId = computed(() => route.params.id)

const resource = ref({})
const loadError = ref('')
const loading = ref(false)
const scopeReady = ref(false)
const relatedState = ref([])

const componentReady = computed(() => Boolean(resource.value && resource.value.id))
const safeResource = computed(() => resource.value || {})

const groups = computed(() => {
  if (props.relatedGroups.length) {
    return props.relatedGroups
  }
  if (props.relatedName) {
    return [
      {
        name: props.relatedName,
        title: props.relatedTitle,
        columns: props.relatedColumns,
      },
    ]
  }
  return []
})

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

function tableRows(payload) {
  if (Array.isArray(payload?.data)) {
    return payload.data
  }
  if (Array.isArray(payload?.data?.data)) {
    return payload.data.data
  }
  if (Array.isArray(payload)) {
    return payload
  }
  return []
}

async function fetchRelated(id) {
  relatedState.value = groups.value.map(group => ({
    name: group.name,
    title: group.title,
    columns: group.columns || [],
    rows: [],
    error: '',
    loaded: false,
  }))
  await Promise.all(
    relatedState.value.map(async (group, index) => {
      try {
        const { data } = await Innoclapps.request(`/${group.name}/table`, {
          params: { parent_id: id, per_page: 100 },
        })
        relatedState.value[index].rows = tableRows(data)
      } catch (error) {
        relatedState.value[index].error = error?.response?.data?.message || 'خواندن سطرها ناموفق بود.'
      } finally {
        relatedState.value[index].loaded = true
      }
    })
  )
}

async function fetchRecord() {
  loadError.value = ''
  resource.value = {}
  relatedState.value = []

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
    await fetchRelated(id)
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
    relatedState.value = []
  }
}

watch(recordId, () => {
  if (scopeReady.value) {
    fetchRecord()
  }
})
</script>
