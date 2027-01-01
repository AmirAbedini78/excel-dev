<template>
  <ICard>
    <ICardHeader>
      <ICardHeading :text="$t('core::builder.capabilities')" />
    </ICardHeader>

    <ICardBody class="space-y-5">
      <div v-for="group in groups" :key="group.name">
        <div class="mb-3 flex items-center gap-2">
          <ITextDark class="font-medium" :text="$t('core::builder.' + group.nameKey)" />
          <IBadge v-if="group.future" :text="$t('core::builder.preview_warning_only')" variant="warning" />
        </div>

        <IAlert v-if="group.formLayout" class="mb-3" variant="warning">
          <IAlertBody>
            {{ $t('core::builder.form_layout_future') }}
          </IAlertBody>
        </IAlert>

        <IAlert v-if="group.automation" class="mb-3" variant="warning">
          <IAlertBody>
            {{ $t('core::builder.automation_future') }}
          </IAlertBody>
        </IAlert>

        <div class="grid gap-3 md:grid-cols-3">
          <IFormCheckboxField v-for="capability in group.items" :key="capability">
            <IFormCheckbox
              v-model:checked="definition.capabilities[capability]"
              @change="changed(capability)"
            />
            <IFormCheckboxLabel>
              {{ tokenLabel('capability_labels', capability) }}
              <span v-if="group.future" class="text-warning-600">
                ({{ $t('core::builder.preview_warning_only') }})
              </span>
            </IFormCheckboxLabel>
          </IFormCheckboxField>
        </div>
      </div>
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

const groups = [
  {
    nameKey: 'group_data_ui',
    name: 'Data/UI',
    items: [
      'tableable',
      'hasDetailView',
      'customFields',
      'uniqueCustomFields',
      'importable',
      'exportable',
      'cloneable',
      'bulkDelete',
      'globalSearch',
      'quickCreate',
      'floatingModal',
    ],
  },
  {
    nameKey: 'group_collaboration',
    name: 'Collaboration/Content',
    items: [
      'notes',
      'comments',
      'activities',
      'activityComments',
      'activityAssociations',
      'media',
    ],
  },
  {
    nameKey: 'group_future',
    name: 'Future/Warning-only',
    future: true,
    items: ['documents', 'calls', 'timeline', 'softDeletes'],
  },
  {
    nameKey: 'group_automation',
    name: 'Automation',
    future: true,
    automation: true,
    items: ['workflow', 'tasks', 'emails', 'emailSending', 'approvals', 'notifications'],
  },
  {
    nameKey: 'group_form_layout',
    name: 'Form/Layout',
    future: true,
    formLayout: true,
    items: ['formLayout', 'stepperForm', 'sections', 'conditionalVisibility'],
  },
]

function changed(capability) {
  if (capability === 'hasDetailView') {
    props.definition.resource.hasDetailView = Boolean(
      props.definition.capabilities.hasDetailView
    )
  }

  emit('changed')
}
</script>
