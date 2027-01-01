<template>
  <BaseDetailField
    v-slot="{ hasValue, value }"
    :field="field"
    :is-floating="isFloating"
    :resource="resource"
    :resource-name="resourceName"
    :resource-id="resourceId"
  >
    <span class="whitespace-nowrap">{{ hasValue ? localizedDate(value) : '' }}</span>
    <span v-if="!hasValue">&mdash;</span>
  </BaseDetailField>
</template>

<script setup>
import { useDates } from '../../composables/useDates'

defineProps(['resource', 'resourceName', 'resourceId', 'field', 'isFloating'])

const { localizedDate } = useDates()
</script>
