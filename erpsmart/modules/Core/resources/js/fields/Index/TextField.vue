<template>
  <BaseIndexField
    v-slot="{ hasValue, value }"
    :resource-name="resourceName"
    :resource-id="resourceId"
    :row="row"
    :field="field"
  >
    <p v-if="hasValue" :dir="codeLike ? 'auto' : undefined">
      {{ value }}
    </p>

    <span v-else>&mdash;</span>
  </BaseIndexField>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps(['column', 'row', 'field', 'resourceName', 'resourceId'])

const codeLike = computed(() =>
  /(^|_)(code|no|number|barcode|sku|iban|shaba|national_id|economic_code|account)(_|$)/i.test(
    String(props.field?.attribute || props.column?.attribute || '')
  )
)
</script>
