<template>
  <ICard>
    <ICardHeader>
      <ICardHeading :text="$t('core::builder.fields')" />
      <ICardActions>
        <IButton basic icon="PlusSolid" :text="$t('core::builder.add_field')" @click="addField" />
      </ICardActions>
    </ICardHeader>

    <ICardBody class="space-y-4">
      <div
        v-for="(field, index) in definition.fields"
        :key="field._builderKey || field.name || index"
        class="rounded-lg border border-neutral-200 p-4 dark:border-neutral-700"
      >
        <div class="mb-4 flex items-center justify-between gap-3">
          <div>
            <ITextDark class="font-medium" :text="field.label || field.name" />
            <IText class="text-sm" :text="tokenLabel('field_types', field.type)" />
          </div>

          <div class="flex gap-2">
            <IButton basic :text="$t('core::builder.duplicate')" @click="duplicateField(index)" />
            <IButton
              basic
              icon="Trash"
              :text="$t('core::builder.remove')"
              :disabled="field.name === 'id'"
              @click="removeField(index)"
            />
          </div>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
          <IFormGroup :label="$t('core::builder.name')">
            <IFormInput v-model="field.name" @input="changed" />
          </IFormGroup>

          <IFormGroup :label="$t('core::builder.type')">
            <IFormSelect v-model="field.type" @change="changed">
              <option v-for="type in fieldTypes" :key="type" :value="type">
                {{ tokenLabel('field_types', type) }}
              </option>
            </IFormSelect>
          </IFormGroup>

          <IFormGroup :label="$t('core::builder.label')">
            <IFormInput v-model="field.label" @input="changed" />
          </IFormGroup>

          <IFormGroup :label="$t('core::builder.default')">
            <IFormInput v-model="field.default" @input="changed" />
          </IFormGroup>

          <IFormGroup :label="$t('core::builder.table_width')">
            <IFormInput v-model="field.table.width" @input="changed" />
          </IFormGroup>

          <IFormGroup :label="$t('core::builder.table_min_width')">
            <IFormInput v-model="field.table.minWidth" @input="changed" />
          </IFormGroup>
        </div>

        <div class="mt-4 grid gap-4 md:grid-cols-3">
          <IFormGroup :label="$t('core::builder.rules')">
            <IFormTextarea
              :model-value="rulesToText(field.rules)"
              rows="3"
              @update:model-value="field.rules = textToRules($event); changed()"
            />
          </IFormGroup>

          <IFormGroup :label="$t('core::builder.creation_rules')">
            <IFormTextarea
              :model-value="rulesToText(field.creationRules)"
              rows="3"
              @update:model-value="field.creationRules = textToRules($event); changed()"
            />
          </IFormGroup>

          <IFormGroup :label="$t('core::builder.update_rules')">
            <IFormTextarea
              :model-value="rulesToText(field.updateRules)"
              rows="3"
              @update:model-value="field.updateRules = textToRules($event); changed()"
            />
          </IFormGroup>
        </div>

        <div class="mt-4 grid gap-3 md:grid-cols-4">
          <IFormCheckboxField>
            <IFormCheckbox v-model:checked="field.required" @change="changed" />
            <IFormCheckboxLabel :text="$t('core::builder.required')" />
          </IFormCheckboxField>

          <IFormCheckboxField>
            <IFormCheckbox v-model:checked="field.primary" @change="changed" />
            <IFormCheckboxLabel :text="$t('core::builder.primary')" />
          </IFormCheckboxField>

          <IFormCheckboxField>
            <IFormCheckbox
              v-model:checked="field.table.primary"
              @change="changed"
            />
            <IFormCheckboxLabel :text="$t('core::builder.table_primary')" />
          </IFormCheckboxField>
        </div>

        <div class="mt-4">
          <IFormGroup :label="$t('core::builder.table_route')">
            <IFormInput v-model="field.table.route" @input="changed" />
          </IFormGroup>
        </div>

        <div class="mt-4 grid gap-3 md:grid-cols-5">
          <IFormCheckboxField v-for="key in visibilityKeys" :key="key">
            <IFormCheckbox
              v-model:checked="field.visibility[key]"
              @change="changed"
            />
            <IFormCheckboxLabel :text="$t('core::builder.visible_on', { mode: tokenLabel('modes', key) })" />
          </IFormCheckboxField>
        </div>
      </div>
    </ICardBody>
  </ICard>
</template>

<script setup>
import { useBuilderLabels } from '../utils/builderLabels'

const { t, tokenLabel } = useBuilderLabels()
const props = defineProps({
  definition: { type: Object, required: true },
})

const emit = defineEmits(['changed'])

const fieldTypes = [
  'id',
  'text',
  'textarea',
  'boolean',
  'integer',
  'decimal',
  'date',
  'datetime',
  'select',
  'belongsTo',
]

const visibilityKeys = ['index', 'detail', 'create', 'update', 'settings']

function addField() {
  const index = props.definition.fields.length + 1
  props.definition.fields.push(normalizeField({
    name: `field_${index}`,
    type: 'text',
    label: t('core::builder.field_n', { n: index }),
    required: false,
    primary: false,
    rules: ['nullable', 'string'],
    visibility: {
      index: true,
      detail: true,
      create: true,
      update: true,
      settings: true,
    },
  }))
  changed()
}

function duplicateField(index) {
  const copy = JSON.parse(JSON.stringify(props.definition.fields[index]))
  copy.name = nextFieldName(copy.name || 'field')
  copy.label = t('core::builder.copy_suffix', { name: copy.label || copy.name })
  props.definition.fields.splice(index + 1, 0, normalizeField(copy))
  changed()
}

function removeField(index) {
  if (props.definition.fields[index]?.name === 'id') {
    return
  }

  props.definition.fields.splice(index, 1)
  changed()
}

function normalizeField(field) {
  field.visibility ||= {}
  visibilityKeys.forEach(key => {
    if (typeof field.visibility[key] !== 'boolean') {
      field.visibility[key] = key !== 'settings' ? true : true
    }
  })
  field.rules ||= []
  field.creationRules ||= []
  field.updateRules ||= []
  field.table ||= {}

  return field
}

function rulesToText(rules) {
  return Array.isArray(rules) ? rules.join('\n') : ''
}

function textToRules(value) {
  return String(value || '')
    .split(/[\n,]/)
    .map(rule => rule.trim())
    .filter(Boolean)
}

function nextFieldName(base) {
  const clean = String(base).replace(/_copy_\d+$/, '')
  let index = 1
  let candidate = `${clean}_copy_${index}`

  while (props.definition.fields.some(field => field.name === candidate)) {
    index++
    candidate = `${clean}_copy_${index}`
  }

  return candidate
}

function changed() {
  props.definition.fields = props.definition.fields.map(normalizeField)
  emit('changed')
}
</script>
