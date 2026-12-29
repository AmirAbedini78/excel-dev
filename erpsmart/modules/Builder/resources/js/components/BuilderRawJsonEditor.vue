<template>
  <ICard>
    <ICardHeader>
      <ICardHeading :text="$t('core::builder.raw_json')" />
      <ICardActions>
        <IButton basic :text="$t('core::builder.format_json')" @click="$emit('format')" />
        <IButton basic :text="$t('core::builder.apply_raw_json')" @click="$emit('apply')" />
      </ICardActions>
    </ICardHeader>

    <ICardBody>
      <IFormTextarea
        :model-value="modelValue"
        rows="22"
        class="font-mono text-sm"
        @update:model-value="$emit('update:modelValue', $event)"
      />

      <IAlert v-if="error" class="mt-3" variant="danger">
        <IAlertBody>{{ error }}</IAlertBody>
      </IAlert>
    </ICardBody>
  </ICard>
</template>

<script setup>
defineProps({
  modelValue: { type: String, required: true },
  error: String,
})

defineEmits(['update:modelValue', 'apply', 'format'])
</script>
