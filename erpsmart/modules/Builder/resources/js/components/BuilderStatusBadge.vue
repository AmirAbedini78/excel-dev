<template>
  <IBadge :text="label" :variant="variant" />
</template>

<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'

const { t, te } = useI18n()

const props = defineProps({
  status: String,
})

const label = computed(() => {
  const key = props.status || 'draft'
  const path = `core::builder.${key}`

  return te(path) ? t(path) : key
})

const variant = computed(() => {
  if (['validated', 'previewed', 'published'].includes(props.status)) {
    return 'success'
  }

  if (['validation_failed', 'preview_failed', 'publish_failed'].includes(props.status)) {
    return 'danger'
  }

  return 'neutral'
})
</script>
