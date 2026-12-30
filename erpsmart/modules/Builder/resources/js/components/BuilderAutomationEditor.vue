<template>
  <ICard>
    <ICardHeader>
      <ICardHeading :text="$t('core::builder.automation')" />
    </ICardHeader>

    <ICardBody class="space-y-5">
      <IAlert variant="warning">
        <IAlertBody>
          {{ $t('core::builder.automation_only') }}
        </IAlertBody>
      </IAlert>

      <IFormCheckboxField>
        <IFormCheckbox
          v-model:checked="automation.enabled"
          @change="changed"
        />
        <IFormCheckboxLabel :text="$t('core::builder.enable_automation')" />
      </IFormCheckboxField>

      <div class="flex items-center justify-between gap-3">
        <ITextDark class="font-medium" :text="$t('core::builder.workflows')" />
        <IButton basic icon="PlusSolid" :text="$t('core::builder.add_workflow')" @click="addWorkflow" />
      </div>

      <div class="space-y-4">
        <div
          v-for="(workflow, workflowIndex) in automation.workflows"
          :key="workflow.id || workflowIndex"
          class="rounded-lg border border-neutral-200 p-4 dark:border-neutral-700"
        >
          <div class="mb-4 flex items-center justify-between gap-3">
            <div>
              <ITextDark class="font-medium" :text="workflow.name || workflow.id" />
              <IText class="text-sm" :text="workflow.enabled ? $t('core::builder.enabled') : $t('core::builder.disabled')" />
            </div>

            <IButton basic icon="Trash" :text="$t('core::builder.remove')" @click="removeWorkflow(workflowIndex)" />
          </div>

          <div class="grid gap-4 md:grid-cols-3">
            <IFormGroup :label="$t('core::builder.workflow_id')">
              <IFormInput v-model="workflow.id" @input="changed" />
            </IFormGroup>

            <IFormGroup :label="$t('core::builder.name')">
              <IFormInput v-model="workflow.name" @input="changed" />
            </IFormGroup>

            <IFormCheckboxField class="self-end">
              <IFormCheckbox v-model:checked="workflow.enabled" @change="changed" />
              <IFormCheckboxLabel :text="$t('core::builder.enabled')" />
            </IFormCheckboxField>

            <IFormGroup :label="$t('core::builder.description')" class="md:col-span-3">
              <IFormTextarea v-model="workflow.description" rows="2" @input="changed" />
            </IFormGroup>
          </div>

          <div class="mt-5 rounded-md bg-neutral-50 p-4 dark:bg-neutral-900">
            <ITextDark class="mb-3 font-medium" :text="$t('core::builder.trigger')" />

            <div class="grid gap-4 md:grid-cols-3">
              <IFormGroup :label="$t('core::builder.type')">
                <IFormSelect v-model="workflow.trigger.type" @change="changed">
                  <option value="record_created">{{ tokenLabel('trigger_types', 'record_created') }}</option>
                  <option value="record_updated">{{ tokenLabel('trigger_types', 'record_updated') }}</option>
                  <option value="field_changed">{{ tokenLabel('trigger_types', 'field_changed') }}</option>
                  <option value="status_changed">{{ tokenLabel('trigger_types', 'status_changed') }}</option>
                  <option value="manual">{{ tokenLabel('trigger_types', 'manual') }}</option>
                </IFormSelect>
              </IFormGroup>

              <IFormGroup :label="$t('core::builder.field')">
                <IFormSelect v-model="workflow.trigger.field" @change="changed">
                  <option value="">{{ $t('core::builder.select_field') }}</option>
                  <option v-for="field in fieldOptions" :key="field.name" :value="field.name">
                    {{ field.label || field.name }}
                  </option>
                </IFormSelect>
              </IFormGroup>

              <IFormGroup :label="$t('core::builder.value')">
                <IFormInput v-model="workflow.trigger.value" @input="changed" />
              </IFormGroup>
            </div>

            <div class="mt-4 grid gap-3 md:grid-cols-2">
              <IFormCheckboxField v-for="mode in triggerModes" :key="mode">
                <IFormCheckbox
                  :checked="workflow.trigger.modes.includes(mode)"
                  @change="toggleArrayValue(workflow.trigger.modes, mode)"
                />
                <IFormCheckboxLabel :text="$t('core::builder.applies_on', { mode: tokenLabel('modes', mode) })" />
              </IFormCheckboxField>
            </div>
          </div>

          <div class="mt-5">
            <div class="mb-3 flex items-center justify-between gap-3">
              <ITextDark class="font-medium" :text="$t('core::builder.conditions')" />
              <IButton basic icon="PlusSolid" :text="$t('core::builder.add_condition')" @click="addCondition(workflow)" />
            </div>

            <div class="space-y-3">
              <div
                v-for="(condition, conditionIndex) in workflow.conditions"
                :key="condition.id || conditionIndex"
                class="rounded-md bg-neutral-50 p-3 dark:bg-neutral-900"
              >
                <div class="mb-3 flex items-center justify-between gap-3">
                  <ITextDark class="font-medium" :text="condition.id" />
                  <IButton basic icon="Trash" :text="$t('core::builder.remove')" @click="removeCondition(workflow, conditionIndex)" />
                </div>

                <div class="grid gap-4 md:grid-cols-3">
                  <IFormGroup :label="$t('core::builder.condition_id')">
                    <IFormInput v-model="condition.id" @input="changed" />
                  </IFormGroup>

                  <IFormGroup :label="$t('core::builder.field')">
                    <IFormSelect v-model="condition.field" @change="changed">
                      <option value="">{{ $t('core::builder.select_field') }}</option>
                      <option v-for="field in fieldOptions" :key="field.name" :value="field.name">
                        {{ field.label || field.name }}
                      </option>
                    </IFormSelect>
                  </IFormGroup>

                  <IFormGroup :label="$t('core::builder.operator')">
                    <IFormSelect v-model="condition.operator" @change="changed">
                      <option value="equals">{{ tokenLabel('operators', 'equals') }}</option>
                      <option value="not_equals">{{ tokenLabel('operators', 'not_equals') }}</option>
                      <option value="empty">{{ tokenLabel('operators', 'empty') }}</option>
                      <option value="not_empty">{{ tokenLabel('operators', 'not_empty') }}</option>
                      <option value="greater_than">{{ tokenLabel('operators', 'greater_than') }}</option>
                      <option value="less_than">{{ tokenLabel('operators', 'less_than') }}</option>
                    </IFormSelect>
                  </IFormGroup>

                  <IFormGroup :label="$t('core::builder.value')">
                    <IFormInput v-model="condition.value" @input="changed" />
                  </IFormGroup>

                  <IFormGroup :label="$t('core::builder.join')">
                    <IFormSelect v-model="condition.join" @change="changed">
                      <option value="and">{{ tokenLabel('joins', 'and') }}</option>
                      <option value="or">{{ tokenLabel('joins', 'or') }}</option>
                    </IFormSelect>
                  </IFormGroup>
                </div>
              </div>

              <IText v-if="workflow.conditions.length === 0" :text="$t('core::builder.no_conditions')" />
            </div>
          </div>

          <div class="mt-5">
            <div class="mb-3 flex items-center justify-between gap-3">
              <ITextDark class="font-medium" :text="$t('core::builder.actions')" />
              <IButton basic icon="PlusSolid" :text="$t('core::builder.add_action')" @click="addAction(workflow)" />
            </div>

            <div class="space-y-3">
              <div
                v-for="(action, actionIndex) in workflow.actions"
                :key="action.id || actionIndex"
                class="rounded-md bg-neutral-50 p-3 dark:bg-neutral-900"
              >
                <IAlert class="mb-3" variant="warning">
                  <IAlertBody>
                    {{ $t('core::builder.action_no_execute') }}
                  </IAlertBody>
                </IAlert>

                <div class="mb-3 flex items-center justify-between gap-3">
                  <ITextDark class="font-medium" :text="action.label || action.id" />
                  <div class="flex gap-2">
                    <IButton basic :text="$t('core::builder.up')" @click="moveAction(workflow, actionIndex, -1)" />
                    <IButton basic :text="$t('core::builder.down')" @click="moveAction(workflow, actionIndex, 1)" />
                    <IButton basic icon="Trash" :text="$t('core::builder.remove')" @click="removeAction(workflow, actionIndex)" />
                  </div>
                </div>

                <div class="grid gap-4 md:grid-cols-4">
                  <IFormGroup :label="$t('core::builder.action_id')">
                    <IFormInput v-model="action.id" @input="changed" />
                  </IFormGroup>

                  <IFormGroup :label="$t('core::builder.type')">
                    <IFormSelect v-model="action.type" @change="actionTypeChanged(action)">
                      <option value="create_task">{{ tokenLabel('action_types', 'create_task') }}</option>
                      <option value="send_email">{{ tokenLabel('action_types', 'send_email') }}</option>
                      <option value="send_notification">{{ tokenLabel('action_types', 'send_notification') }}</option>
                      <option value="request_approval">{{ tokenLabel('action_types', 'request_approval') }}</option>
                      <option value="webhook">{{ tokenLabel('action_types', 'webhook') }}</option>
                    </IFormSelect>
                  </IFormGroup>

                  <IFormGroup :label="$t('core::builder.label')">
                    <IFormInput v-model="action.label" @input="changed" />
                  </IFormGroup>

                  <IFormCheckboxField class="self-end">
                    <IFormCheckbox v-model:checked="action.enabled" @change="changed" />
                    <IFormCheckboxLabel :text="$t('core::builder.enabled')" />
                  </IFormCheckboxField>
                </div>

                <div class="mt-4 grid gap-4 md:grid-cols-3">
                  <template v-if="action.type === 'create_task'">
                    <IFormGroup :label="$t('core::builder.task_title')">
                      <IFormInput v-model="action.config.taskTitle" @input="changed" />
                    </IFormGroup>

                    <IFormGroup :label="$t('core::builder.task_due')">
                      <IFormInput v-model.number="action.config.taskDueInDays" type="number" @input="changed" />
                    </IFormGroup>
                  </template>

                  <template v-if="action.type === 'send_email'">
                    <IFormGroup :label="$t('core::builder.email_to')">
                      <IFormInput v-model="action.config.emailTo" @input="changed" />
                    </IFormGroup>

                    <IFormGroup :label="$t('core::builder.email_subject')">
                      <IFormInput v-model="action.config.emailSubject" @input="changed" />
                    </IFormGroup>

                    <IFormGroup :label="$t('core::builder.email_template')">
                      <IFormTextarea v-model="action.config.emailTemplate" rows="3" @input="changed" />
                    </IFormGroup>
                  </template>

                  <template v-if="action.type === 'send_notification'">
                    <IFormGroup :label="$t('core::builder.notification_message')" class="md:col-span-3">
                      <IFormTextarea v-model="action.config.notificationMessage" rows="3" @input="changed" />
                    </IFormGroup>
                  </template>

                  <template v-if="action.type === 'request_approval'">
                    <IFormGroup :label="$t('core::builder.approval_role')">
                      <IFormInput v-model="action.config.approvalRole" @input="changed" />
                    </IFormGroup>
                  </template>

                  <template v-if="action.type === 'webhook'">
                    <IFormGroup :label="$t('core::builder.webhook_url')">
                      <IFormInput v-model="action.config.webhookUrl" @input="changed" />
                    </IFormGroup>
                  </template>
                </div>
              </div>

              <IText v-if="workflow.actions.length === 0" :text="$t('core::builder.no_actions')" />
            </div>
          </div>
        </div>

        <IText v-if="automation.workflows.length === 0" :text="$t('core::builder.no_workflows')" />
      </div>
    </ICardBody>
  </ICard>
</template>

<script setup>
import { computed } from 'vue'

import { useBuilderLabels } from '../utils/builderLabels'

const { t, tokenLabel } = useBuilderLabels()

const props = defineProps({
  definition: { type: Object, required: true },
})

const emit = defineEmits(['changed'])

const triggerModes = ['create', 'update']
const automation = computed(() => props.definition.automation)
const fieldOptions = computed(() =>
  props.definition.fields.filter(field => field.name && field.name !== 'id')
)

function addWorkflow() {
  const index = automation.value.workflows.length + 1

  automation.value.enabled = true
  automation.value.workflows.push({
    id: `workflow_${index}`,
    name: t('core::builder.workflow_n', { n: index }),
    description: '',
    enabled: true,
    trigger: {
      type: 'record_created',
      field: '',
      value: '',
      modes: ['create'],
    },
    conditions: [],
    actions: [],
  })

  props.definition.capabilities.workflow = true
  changed()
}

function removeWorkflow(index) {
  automation.value.workflows.splice(index, 1)
  changed()
}

function addCondition(workflow) {
  const index = workflow.conditions.length + 1

  workflow.conditions.push({
    id: `condition_${index}`,
    field: fieldOptions.value[0]?.name || '',
    operator: 'equals',
    value: '',
    join: 'and',
  })

  changed()
}

function removeCondition(workflow, index) {
  workflow.conditions.splice(index, 1)
  changed()
}

function addAction(workflow) {
  const index = workflow.actions.length + 1

  workflow.actions.push({
    id: `action_${index}`,
    type: 'create_task',
    enabled: true,
    label: t('core::builder.action_n', { n: index }),
    order: index,
    config: defaultActionConfig(),
  })

  props.definition.capabilities.tasks = true
  changed()
}

function removeAction(workflow, index) {
  workflow.actions.splice(index, 1)
  reorder(workflow.actions)
  changed()
}

function moveAction(workflow, index, direction) {
  const nextIndex = index + direction

  if (nextIndex < 0 || nextIndex >= workflow.actions.length) {
    return
  }

  const [action] = workflow.actions.splice(index, 1)
  workflow.actions.splice(nextIndex, 0, action)
  reorder(workflow.actions)
  changed()
}

function actionTypeChanged(action) {
  action.config ||= {}

  Object.assign(action.config, defaultActionConfig(), action.config)

  props.definition.capabilities.tasks ||= action.type === 'create_task'
  props.definition.capabilities.emails ||= action.type === 'send_email'
  props.definition.capabilities.emailSending ||= action.type === 'send_email'
  props.definition.capabilities.notifications ||= action.type === 'send_notification'
  props.definition.capabilities.approvals ||= action.type === 'request_approval'
  props.definition.capabilities.workflow = true

  changed()
}

function toggleArrayValue(array, value) {
  const index = array.indexOf(value)

  if (index === -1) {
    array.push(value)
  } else {
    array.splice(index, 1)
  }

  changed()
}

function reorder(items) {
  items.forEach((item, index) => {
    item.order = index + 1
  })
}

function defaultActionConfig() {
  return {
    taskTitle: '',
    taskDueInDays: 1,
    emailTo: '',
    emailSubject: '',
    emailTemplate: '',
    notificationMessage: '',
    approvalRole: '',
    webhookUrl: '',
  }
}

function changed() {
  automation.value.workflows.forEach(workflow => {
    workflow.trigger ||= { type: 'record_created', field: '', value: '', modes: ['create'] }
    workflow.trigger.modes ||= ['create']
    workflow.conditions ||= []
    workflow.actions ||= []
    workflow.actions.forEach((action, index) => {
      action.order ||= index + 1
      action.config = Object.assign(defaultActionConfig(), action.config || {})
    })
  })

  props.definition.capabilities.workflow = automation.value.workflows.length > 0
  props.definition.capabilities.tasks = hasActionType('create_task')
  props.definition.capabilities.emails = hasActionType('send_email')
  props.definition.capabilities.emailSending = hasActionType('send_email')
  props.definition.capabilities.notifications = hasActionType('send_notification')
  props.definition.capabilities.approvals = hasActionType('request_approval')

  emit('changed')
}

function hasActionType(type) {
  return automation.value.workflows.some(workflow =>
    workflow.actions.some(action => action.type === type)
  )
}
</script>
