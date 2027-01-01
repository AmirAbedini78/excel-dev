<template>
  <ICard>
    <ICardHeader>
      <ICardHeading :text="$t('core::builder.relations')" />
      <ICardActions>
        <IButton basic icon="PlusSolid" :text="$t('core::builder.add_relation')" @click="addRelation" />
      </ICardActions>
    </ICardHeader>

    <ICardBody class="space-y-4">
      <div
        v-for="(relation, index) in definition.relations"
        :key="relation.name || index"
        class="rounded-lg border border-neutral-200 p-4 dark:border-neutral-700"
      >
        <div class="mb-4 flex items-center justify-between gap-3">
          <div>
            <ITextDark class="font-medium" :text="relation.name || $t('core::builder.relations')" />
            <IText class="text-sm" :text="tokenLabel('relation_types', relation.type)" />
          </div>

          <IButton basic icon="Trash" :text="$t('core::builder.remove')" @click="removeRelation(index)" />
        </div>

        <div class="grid gap-4 md:grid-cols-3">
          <IFormGroup :label="$t('core::builder.name')">
            <IFormInput v-model="relation.name" @input="changed" />
          </IFormGroup>

          <IFormGroup :label="$t('core::builder.type')">
            <IFormSelect v-model="relation.type" @change="changed">
              <option v-for="type in relationTypes" :key="type" :value="type">
                {{ tokenLabel('relation_types', type) }}{{ futureTypes.includes(type) ? $t('core::builder.future_suffix') : '' }}
              </option>
            </IFormSelect>
          </IFormGroup>

          <IFormGroup :label="$t('core::builder.target_module')">
            <IFormInput v-model="relation.targetModule" @input="changed" />
          </IFormGroup>

          <IFormGroup :label="$t('core::builder.target_model')">
            <IFormInput v-model="relation.targetModel" @input="changed" />
          </IFormGroup>

          <IFormGroup :label="$t('core::builder.target_resource')">
            <IFormInput v-model="relation.targetResource" @input="changed" />
          </IFormGroup>

          <IFormGroup :label="$t('core::builder.local_key')">
            <IFormInput v-model="relation.localKey" @input="changed" />
          </IFormGroup>

          <IFormGroup :label="$t('core::builder.foreign_key')">
            <IFormInput v-model="relation.foreignKey" @input="changed" />
          </IFormGroup>

          <IFormGroup :label="$t('core::builder.display_field')">
            <IFormInput v-model="relation.displayField" @input="changed" />
          </IFormGroup>

          <IFormGroup :label="$t('core::builder.on_delete')">
            <IFormInput v-model="relation.onDelete" @input="changed" />
          </IFormGroup>
        </div>

        <IAlert v-if="futureTypes.includes(relation.type)" class="mt-4" variant="warning">
          <IAlertBody>
            {{ $t('core::builder.relation_future') }}
          </IAlertBody>
        </IAlert>

        <div class="mt-4 grid gap-3 md:grid-cols-4">
          <IFormCheckboxField v-for="key in booleanKeys" :key="key">
            <IFormCheckbox v-model:checked="relation[key]" @change="changed" />
            <IFormCheckboxLabel :text="tokenLabel('relation_flags', key)" />
          </IFormCheckboxField>
        </div>
      </div>

      <IText v-if="definition.relations.length === 0" :text="$t('core::builder.no_relations')" />
    </ICardBody>
  </ICard>
</template>

<script setup>
import { useBuilderLabels } from '../utils/builderLabels'

const { tokenLabel } = useBuilderLabels()

const props = defineProps({
  definition: { type: Object, required: true },
})

const emit = defineEmits(['changed'])

const relationTypes = [
  'belongsTo',
  'hasMany',
  'hasOne',
  'belongsToMany',
  'morphMany',
  'morphToMany',
]
const futureTypes = ['hasOne', 'belongsToMany', 'morphMany', 'morphToMany']
const booleanKeys = [
  'required',
  'nullable',
  'showOnDetail',
  'showOnIndex',
  'generateField',
  'generateMigrationColumn',
  'generateFrontendPanel',
]

function addRelation() {
  props.definition.relations.push({
    name: `relation${props.definition.relations.length + 1}`,
    type: 'belongsTo',
    targetModule: '',
    targetModel: '',
    targetResource: '',
    localKey: 'id',
    foreignKey: '',
    displayField: '',
    required: false,
    nullable: true,
    onDelete: 'null',
    showOnDetail: true,
    showOnIndex: false,
    generateField: true,
    generateMigrationColumn: true,
    generateFrontendPanel: false,
  })
  changed()
}

function removeRelation(index) {
  props.definition.relations.splice(index, 1)
  changed()
}

function changed() {
  emit('changed')
}
</script>
