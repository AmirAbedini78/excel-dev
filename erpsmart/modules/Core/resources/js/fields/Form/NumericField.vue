<template>
  <BaseFormField
    v-slot="{ readonly, fieldId }"
    :resource-name="resourceName"
    :field="field"
    :value="model"
    :is-floating="isFloating"
  >
    <FormFieldGroup
      :field="field"
      :label="field.label"
      :field-id="fieldId"
      :validation-errors="validationErrors"
    >
      <div class="relative">
        <div
          v-if="
            field.prependText || (field.currency && field.currency.symbol_first)
          "
          class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
        >
          <span
            class="text-base text-neutral-500 dark:text-neutral-300 sm:text-sm"
            v-text="
              !field.currency ? field.prependText : field.currency.iso_code
            "
          />
        </div>

        <IFormNumericInput
          :id="fieldId"
          v-model="model"
          :disabled="readonly"
          :name="field.attribute"
          v-bind="field.attributes"
          :class="{
            'pl-14 sm:pl-14':
              field.prependText ||
              (field.currency && field.currency.symbol_first),
            'pr-14 sm:pr-14':
              field.appendText ||
              (field.currency && !field.currency.symbol_first) ||
              field.iranLedgerMoney,
          }"
        />

        <div
          v-if="
            field.appendText ||
              (field.currency && !field.currency.symbol_first) ||
              field.iranLedgerMoney
          "
          class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3"
        >
          <span
            class="text-base text-neutral-500 dark:text-neutral-300 sm:text-sm"
            v-text="suffixLabel"
          />
        </div>
      </div>
    </FormFieldGroup>
  </BaseFormField>
</template>

<script setup>
import { computed } from 'vue'
import isNil from 'lodash/isNil'

import { useIranLedgerDisplayCurrency } from '../../composables/useIranLedgerDisplayCurrency'
import {
  iranMoneyUnitLabel,
  storedIrrToDisplayAmount,
} from '../../utils/iranLedgerMoney'

import FormFieldGroup from '../FormFieldGroup.vue'

const props = defineProps({
  field: { type: Object, required: true },
  resourceName: String,
  resourceId: [String, Number],
  validationErrors: Object,
  isFloating: Boolean,
})

const emit = defineEmits(['setInitialValue'])

const model = defineModel()
const ledgerDisplayCurrency = useIranLedgerDisplayCurrency()

const suffixLabel = computed(() => {
  const { field } = props
  if (field.iranLedgerMoney) {
    return iranMoneyUnitLabel(ledgerDisplayCurrency.value, field.attribute)
  }
  if (!field.currency) {
    return field.appendText
  }
  return field.currency.iso_code
})

function initialFormValue() {
  const raw = props.field.value
  if (isNil(raw) || raw === '') {
    return ''
  }
  if (!props.field.iranLedgerMoney) {
    return raw
  }
  const cur = ledgerDisplayCurrency.value
  if (cur === 'IRR' || props.field.iranLedgerMoneyExplicitIrr) {
    return raw
  }
  const display = storedIrrToDisplayAmount(raw, cur, props.field.attribute)
  return display !== '' ? display : raw
}

function setInitialValue() {
  const v = initialFormValue()
  emit('setInitialValue', v)
  if (props.field.iranLedgerMoney && v !== '' && model.value !== v) {
    model.value = v
  }
}

setInitialValue()
</script>
