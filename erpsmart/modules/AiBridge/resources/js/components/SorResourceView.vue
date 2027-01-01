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
        <slot name="actions" :resource="safeResource" :reload="fetchRecord" />
        <template v-if="componentReady">
          <IButton
            v-if="resourceName === 'portal-systems'"
            basic
            icon="Eye"
            text="نمایش رمز"
            @click="revealPassword"
          />
          <IButton v-if="canEdit" basic icon="PencilAlt" text="ویرایش" @click="editing = true" />
          <IButton
            v-if="canDelete"
            basic
            icon="Trash"
            confirmable
            confirm-text="مطمئن هستید؟"
            :text="['workbench', 'draft'].includes(caps.family) ? 'حذف' : 'بایگانی'"
            @click="remove"
          />
          <ActionSelector
            type="dropdown"
            :ids="safeResource.id"
            :actions="safeResource.actions || []"
            :resource-name="resourceName"
            @action-executed="onAction"
          />
        </template>
      </NavbarItems>
    </template>

    <ShellCompanyBar @ready="onScopeReady" />

    <p v-if="scopeChecked && !scopeReady" class="mx-auto max-w-5xl text-sm text-danger-600">{{ scopeEmptyDescription }}</p>
    <p v-else-if="loadError" class="mx-auto max-w-5xl text-sm text-danger-600">{{ loadError }}</p>

    <div v-if="componentReady" class="mx-auto max-w-5xl">
      <ICard class="mb-6">
        <ICardBody>
          <ITextDisplay :text="heading" />
          <dl class="mt-4 grid gap-3 sm:grid-cols-2">
            <div v-for="row in detailRows" :key="row.key">
              <dt class="text-sm text-neutral-500">{{ row.label }}</dt>
              <dd class="whitespace-pre-wrap break-words" :dir="codeLike(row) ? 'auto' : undefined">
                <ILink v-if="row.link" :to="row.link" :text="String(row.value)" />
                <template v-else>{{ row.value }}</template>
              </dd>
            </div>
          </dl>
          <p v-if="revealedPassword" class="mt-4 text-sm">رمز: {{ revealedPassword }}</p>
          <p v-if="revealError" class="mt-2 text-sm text-danger-600">{{ revealError }}</p>
        </ICardBody>
      </ICard>

      <ICard v-for="group in relatedState" :key="group.name" class="mb-6">
        <ICardBody>
          <div class="mb-3 flex items-center justify-between">
            <h2 class="text-lg font-semibold">{{ group.title }}</h2>
            <IButton
              v-if="group.caps?.create"
              basic
              small
              icon="PlusSolid"
              text="افزودن"
              @click="addingTo = group"
            />
          </div>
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
                    v-for="(col, index) in group.columns"
                    :key="col.key"
                    class="border-b border-neutral-100 px-2 py-2"
                  >
                    <ILink
                      v-if="index === 0 && group.linked"
                      :to="`/${group.name}/${row.id}`"
                      :text="String(row[col.key] ?? '—')"
                    />
                    <template v-else>{{ formatCell(col.key, row[col.key]) }}</template>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </ICardBody>
      </ICard>

      <slot :resource="safeResource" :reload="fetchRecord" />
    </div>

    <SorFormSlideover
      v-if="editing"
      :resource-name="resourceName"
      :record-id="safeResource.id"
      :record="safeResource"
      :capabilities="caps"
      @close="editing = false"
      @saved="onSaved"
    />
    <SorFormSlideover
      v-if="addingTo"
      :resource-name="addingTo.name"
      :capabilities="addingTo.caps"
      :initial="addingTo.parentKey ? { [addingTo.parentKey]: Number(safeResource.id) } : {}"
      @close="addingTo = null"
      @saved="onSaved"
    />
  </MainLayout>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import ActionSelector from '@/Core/components/Actions/ActionSelector.vue'
import { displayDate, looksLikeDateField } from '@/Core/utils/jalali'
import { formatIranLedgerMoney, isLedgerMoneyKey } from '@/Core/utils/iranLedgerMoney'

import { shellErrorMessage } from '../composables/shellPermission'
import { useShellScope } from '../composables/useShellScope'

import ShellCompanyBar from './ShellCompanyBar.vue'
import SorFormSlideover from './SorFormSlideover.vue'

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
const { moneyDisplay } = useShellScope()

function formatCell(key, value) {
  if (value === null || value === undefined || value === '') return '—'
  if (looksLikeDateField(key, value)) return displayDate(value) || value
  if (isLedgerMoneyKey(key) && typeof value !== 'object') {
    return formatIranLedgerMoney(value, moneyDisplay.value?.display_currency || 'IRR', key)
  }
  return value
}

function codeLike(row) {
  return /(^|_)(code|no|number|barcode|sku|iban|shaba|national_id|economic_code|account)(_|$)/i.test(
    String(row?.key || '')
  )
}

const resource = ref({})
const loadError = ref('')
const loading = ref(false)
const scopeReady = ref(false)
const scopeChecked = ref(false)
const relatedState = ref([])
const caps = ref({})
const { scopeError } = useShellScope()
const scopeEmptyDescription = computed(() =>
  scopeError.value || 'برای دیدن رکوردها یک شرکت نگاشت‌شده انتخاب کنید.'
)
const editing = ref(false)
const addingTo = ref(null)
const revealedPassword = ref('')
const revealError = ref('')

const componentReady = computed(() => Boolean(resource.value && resource.value.id))
const safeResource = computed(() => resource.value || {})
const voucherDraftOnly = computed(() => caps.value.entity === 'voucher')
const isDraftVoucher = computed(() => String(safeResource.value.status || '') === 'draft')
const canEdit = computed(() => Boolean(caps.value.update) && (!voucherDraftOnly.value || isDraftVoucher.value))
const canDelete = computed(() => Boolean(caps.value.delete) && (!voucherDraftOnly.value || isDraftVoucher.value))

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

const heading = computed(() => {
  const r = safeResource.value
  const primary = (r._fields || []).find(f => f.primary)
  const labelled = primary ? r._labels?.[primary.attribute] : null
  return String(labelled || r.display_name || r.name || props.titleFallback || '')
})

const detailRows = computed(() => {
  const r = safeResource.value
  const labels = r._labels || {}
  const links = r._links || {}
  const value = key => {
    const v = Object.hasOwn(labels, key) ? labels[key] : r[key]
    if (v === null || v === undefined || v === '') return '—'
    if (typeof v === 'boolean') return v ? 'بله' : 'خیر'
    if (Array.isArray(v)) return v.map(item => item?.name || item?.label || item).join('، ') || '—'
    if (looksLikeDateField(key, v)) return displayDate(v) || v
    if (Object.hasOwn(labels, key)) return v
    if (isLedgerMoneyKey(key) && typeof v !== 'object') {
      return formatIranLedgerMoney(v, moneyDisplay.value?.display_currency || 'IRR', key)
    }
    return v
  }
  const list = props.fields.map(field => ({ key: field.key, label: field.label }))
  const known = new Set(list.map(field => field.key))
  ;(r._fields || []).forEach(field => {
    if (!known.has(field.attribute)) {
      known.add(field.attribute)
      list.push({ key: field.attribute, label: field.label })
    }
  })
  return list
    .filter(field => !['password', 'password_enc'].includes(field.key))
    .map(field => ({ ...field, value: value(field.key), link: links[field.key] }))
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

async function capabilitiesOf(name) {
  try {
    const { data } = await Innoclapps.request(`/aibridge/sor/${name}/capabilities`)
    return data
  } catch (error) {
    const code = error?.response?.data?.error || (error?.response?.status === 403 ? 'erpsmart_permission_denied' : '')
    return {
      view: false,
      denial: code || 'erpsmart_permission_denied',
      message: shellErrorMessage(code, 'دسترسی به رکوردهای این شرکت ممکن نیست.'),
    }
  }
}

async function fetchRelated(id) {
  relatedState.value = groups.value.map(group => ({
    name: group.name,
    title: group.title,
    columns: group.columns || [],
    linked: Boolean(group.linked),
    parentKey: group.parentKey || '',
    caps: null,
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
        if (group.parentKey) {
          relatedState.value[index].caps = await capabilitiesOf(group.name)
        }
      } catch (error) {
        relatedState.value[index].error = error?.response?.data?.message || 'خواندن سطرها ناموفق بود.'
      } finally {
        relatedState.value[index].loaded = true
      }
    })
  )
}

async function revealPassword() {
  revealError.value = ''
  revealedPassword.value = ''
  try {
    const { data } = await Innoclapps.request().post(`/aibridge/portal-systems/${safeResource.value.id}/reveal`)
    revealedPassword.value = data?.password || ''
    if (!revealedPassword.value) {
      revealError.value = 'رمزی برای این سامانه ذخیره نشده است.'
    }
  } catch (error) {
    revealError.value = error?.response?.data?.message || 'نمایش رمز انجام نشد.'
  }
}

async function fetchRecord() {
  loadError.value = ''
  resource.value = {}
  relatedState.value = []
  revealedPassword.value = ''
  revealError.value = ''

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
    const capabilities = await capabilitiesOf(props.resourceName)
    caps.value = capabilities
    if (capabilities.denial || capabilities.view === false) {
      loadError.value = capabilities.message || shellErrorMessage(capabilities.denial, 'دسترسی به رکوردهای این شرکت ممکن نیست.')
      return
    }
    const { data } = await Innoclapps.request(`/${props.resourceName}/${id}`)
    if (!data || !data.id) {
      loadError.value = 'رکورد در محدوده شرکت نگاشت‌شده پیدا نشد.'
      return
    }
    resource.value = data
    await fetchRelated(id)
  } catch (error) {
    const code = error?.response?.data?.error
    loadError.value = shellErrorMessage(code, error?.response?.data?.message || 'خواندن رکورد ناموفق بود.')
  } finally {
    loading.value = false
  }
}

function onSaved() {
  editing.value = false
  addingTo.value = null
  fetchRecord()
}

function onAction() {
  if (route.path === `/${props.resourceName}/${recordId.value}`) {
    fetchRecord()
  }
}

async function remove() {
  try {
    await Innoclapps.request().delete(`/${props.resourceName}/${safeResource.value.id}`, {
      data: { revision: safeResource.value.revision || 0 },
    })
    Innoclapps.success('انجام شد.')
    goBack()
  } catch (error) {
    const data = error?.response?.data
    Innoclapps.error((data?.errors && Object.values(data.errors).flat()[0]) || data?.message || 'عملیات ناموفق بود.')
  }
}

function onScopeReady(ready) {
  scopeChecked.value = true
  scopeReady.value = Boolean(ready)
  if (scopeReady.value) {
    fetchRecord()
  } else {
    resource.value = {}
    relatedState.value = []
    loadError.value = ''
  }
}

watch(recordId, () => {
  if (scopeReady.value) {
    fetchRecord()
  }
})
</script>
