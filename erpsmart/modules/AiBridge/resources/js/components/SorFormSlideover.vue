<template>
  <ISlideover
    :id="`sor-form-${resourceName}`"
    :title="title"
    :size="hasLines ? 'xl' : 'md'"
    :ok-disabled="form.busy || !hasFields"
    :ok-loading="form.busy"
    :ok-text="recordId ? $t('core::app.save') : $t('core::app.create')"
    visible
    form
    @hidden="emit('close')"
    @submit="submit"
  >
    <IAlert v-if="formError" variant="danger" class="mb-4">
      <IAlertBody>{{ formError }}</IAlertBody>
    </IAlert>
    <p v-if="notice" class="mb-4 text-sm text-neutral-500">{{ notice }}</p>

    <FieldsPlaceholder v-if="!hasFields && !formError" />
    <FormFields
      v-else
      :fields="fields"
      :form="form"
      :resource-name="resourceName"
      :resource-id="recordId || undefined"
      is-floating
      focus-first
      @update-field-value="form.fill($event.attribute, $event.value)"
      @set-initial-value="form.set($event.attribute, $event.value)"
    />

    <section v-if="lineFields.length" class="mt-6">
      <h3 class="mb-2 font-semibold">ردیف‌ها</h3>
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead>
            <tr>
              <th v-for="col in lineFields" :key="col.attribute" class="px-1 py-1 text-start font-medium">
                {{ col.label }}<span v-if="col.required"> *</span>
              </th>
              <th />
            </tr>
          </thead>
          <tbody>
            <tr v-for="(line, index) in lines" :key="index">
              <td v-for="col in lineFields" :key="col.attribute" class="px-1 py-1">
                <div v-if="col.iranLedgerMoney" class="flex items-center gap-1">
                  <input
                    v-model="line[col.attribute]"
                    :aria-label="col.label"
                    type="number"
                    step="any"
                    :min="0"
                    class="w-full min-w-24 rounded-md border border-neutral-300 bg-white px-2 py-1.5 dark:border-neutral-600 dark:bg-neutral-900"
                  />
                  <span class="shrink-0 text-xs text-neutral-500">{{ lineMoneyUnit }}</span>
                </div>
                <select
                  v-else-if="col.kind === 'ref'"
                  v-model="line[col.attribute]"
                  :aria-label="col.label"
                  class="w-full min-w-40 rounded-md border border-neutral-300 bg-white px-2 py-1.5 dark:border-neutral-600 dark:bg-neutral-900"
                >
                  <option :value="null">انتخاب کنید</option>
                  <option v-for="opt in col.options" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                </select>
                <input
                  v-else
                  v-model="line[col.attribute]"
                  :aria-label="col.label"
                  :type="col.kind === 'number' ? 'number' : 'text'"
                  :step="col.kind === 'number' ? 'any' : undefined"
                  :min="col.kind === 'number' ? 0 : undefined"
                  class="w-full min-w-24 rounded-md border border-neutral-300 bg-white px-2 py-1.5 dark:border-neutral-600 dark:bg-neutral-900"
                />
              </td>
              <td class="px-1">
                <IButton basic small icon="Trash" :disabled="lines.length <= minimum" @click="lines.splice(index, 1)" />
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <IButton class="mt-2" basic small icon="PlusSolid" text="افزودن ردیف" @click="addLine" />
    </section>
  </ISlideover>
</template>

<script setup>
import { computed, ref } from 'vue'

import { iranMoneyUnitLabel } from '@/Core/utils/iranLedgerMoney'

import { useForm } from '@/Core/composables/useForm'
import { useShellScope } from '../composables/useShellScope'
import { useResourceable } from '@/Core/composables/useResourceable'
import { useResourceFields } from '@/Core/composables/useResourceFields'

const props = defineProps({
  resourceName: { type: String, required: true },
  recordId: { type: [Number, String], default: null },
  record: { type: Object, default: null },
  capabilities: { type: Object, default: () => ({}) },
  initial: { type: Object, default: () => ({}) },
})

const emit = defineEmits(['close', 'saved'])

const info = Innoclapps.resource(props.resourceName) || {}
const { fields, hasFields, hydrateFields } = useResourceFields()
const { form } = useForm()
const { createResource, updateResource } = useResourceable(props.resourceName)

const formError = ref('')
const lineFields = ref([])
const lines = ref([])
const minimum = ref(1)
const idempotencyKey = `sor-${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 12)}`

const { moneyDisplay } = useShellScope()
const lineMoneyUnit = computed(() => iranMoneyUnitLabel(moneyDisplay.value?.display_currency || 'IRR'))

const entity = computed(() => props.capabilities.entity)
const isDraft = computed(() => props.capabilities.family === 'draft')
const hasLines = computed(() => {
  if (!props.capabilities.has_lines) return false
  if (!props.recordId) return true
  return entity.value === 'voucher'
})

const title = computed(() => {
  const label = info.singularLabel || ''
  if (props.recordId) return `ویرایش ${label}`
  if (entity.value === 'master_proposal') return 'پیشنهاد اطلاعات پایه'
  return `ایجاد ${label}`
})

const notice = computed(() => {
  if (!isDraft.value) return ''
  if (entity.value === 'master_proposal') return 'پیشنهاد ثبت می‌شود و پس از تأیید و اجرای جداگانه اعمال می‌شود.'
  if (['sales', 'purchase', 'voucher', 'ar_receipt', 'ap_payment'].includes(entity.value)) {
    return props.recordId
      ? 'فقط پیش‌نویس ویرایش می‌شود. ثبت قطعی، موجودی و صندوق از این فرم تغییر نمی‌کند.'
      : 'فقط پیش‌نویس ساخته می‌شود. ثبت قطعی، موجودی و صندوق از این فرم تغییر نمی‌کند.'
  }
  return ''
})

function addLine() {
  const line = {}
  lineFields.value.forEach(col => {
    line[col.attribute] = col.default ?? (col.kind === 'ref' ? null : '')
  })
  lines.value.push(line)
}

function messageOf(error) {
  const data = error?.response?.data
  const first = data?.errors ? Object.values(data.errors).flat()[0] : null
  return first || data?.message || 'ذخیره انجام نشد.'
}

async function submit() {
  formError.value = ''
  try {
    let saved
    if (lineFields.value.length) form.fill('lines', lines.value.map(line => ({ ...line })))
    if (props.recordId) {
      if (props.record?.revision) form.fill('revision', props.record.revision)
      saved = await updateResource(form, props.recordId)
    } else {
      form.fill('idempotency_key', idempotencyKey)
      saved = await createResource(form)
    }
    Innoclapps.success('ذخیره شد.')
    emit('saved', saved)
  } catch (error) {
    formError.value = messageOf(error)
  }
}

async function load() {
  try {
    const view = props.recordId ? 'update' : 'create'
    const path = props.recordId
      ? `/${props.resourceName}/${props.recordId}/update-fields`
      : `/${props.resourceName}/create-fields`
    const [fieldResponse, lineResponse] = await Promise.all([
      Innoclapps.request(path, { params: { intent: view } }),
      hasLines.value
        ? Innoclapps.request(`/aibridge/sor/${props.resourceName}/lines`, {
            params: props.recordId ? { id: props.recordId } : {},
          })
        : null,
    ])
    fields.value = fieldResponse.data
    if (props.record) hydrateFields(props.record)
    fields.value.forEach(field => {
      if (Object.hasOwn(props.initial, field.attribute)) field.value = props.initial[field.attribute]
    })
    if (lineResponse) {
      lineFields.value = lineResponse.data.fields
      minimum.value = lineResponse.data.minimum || 1
      const existing = Array.isArray(lineResponse.data.lines) ? lineResponse.data.lines : []
      if (existing.length) {
        lines.value = existing.map(row => {
          const line = {}
          lineFields.value.forEach(col => {
            const value = row[col.attribute]
            line[col.attribute] = value === undefined || value === null || value === ''
              ? (col.default ?? (col.kind === 'ref' ? null : ''))
              : value
          })
          return line
        })
      } else {
        for (let i = 0; i < minimum.value; i++) addLine()
      }
    }
  } catch (error) {
    formError.value = messageOf(error)
  }
}

load()
</script>
