<template>
  <ICard>
    <ICardHeader>
      <ICardHeading :text="$t('core::builder.summary')" />
    </ICardHeader>

    <ICardBody class="space-y-4">
      <div class="space-y-3 text-sm">
        <div class="flex justify-between gap-4">
          <span class="text-neutral-500 dark:text-neutral-400">{{ $t('core::builder.module') }}</span>
          <span class="font-medium">{{ definitionJson.module?.name || '-' }}</span>
        </div>
        <div class="flex justify-between gap-4">
          <span class="text-neutral-500 dark:text-neutral-400">{{ $t('core::builder.entity') }}</span>
          <span class="font-medium">{{ definitionJson.module?.singularLabel || '-' }}</span>
        </div>
        <div class="flex justify-between gap-4">
          <span class="text-neutral-500 dark:text-neutral-400">{{ $t('core::builder.resource') }}</span>
          <span class="font-medium">{{ definitionJson.module?.resourceName || '-' }}</span>
        </div>
        <div class="flex justify-between gap-4">
          <span class="text-neutral-500 dark:text-neutral-400">{{ $t('core::builder.field_count') }}</span>
          <span class="font-medium">{{ fieldCount }}</span>
        </div>
        <div class="flex justify-between gap-4">
          <span class="text-neutral-500 dark:text-neutral-400">{{ $t('core::builder.relation_count') }}</span>
          <span class="font-medium">{{ relationCount }}</span>
        </div>
        <div class="flex justify-between gap-4">
          <span class="text-neutral-500 dark:text-neutral-400">{{ $t('core::builder.capability_count') }}</span>
          <span class="font-medium">{{ enabledCapabilityCount }}</span>
        </div>
        <div class="flex justify-between gap-4">
          <span class="text-neutral-500 dark:text-neutral-400">{{ $t('core::builder.form_layout') }}</span>
          <span class="font-medium">{{ definitionJson.formLayout?.enabled ? $t('core::builder.enabled') : $t('core::builder.metadata_off') }}</span>
        </div>
        <div class="flex justify-between gap-4">
          <span class="text-neutral-500 dark:text-neutral-400">{{ $t('core::builder.automation') }}</span>
          <span class="font-medium">{{ definitionJson.automation?.enabled ? $t('core::builder.enabled') : $t('core::builder.metadata_off') }}</span>
        </div>
      </div>

      <div class="flex flex-wrap gap-2">
        <IBadge :text="$t('core::builder.preview_only_mvp')" variant="warning" />
        <IBadge :text="$t('core::builder.no_publish')" variant="neutral" />
        <IBadge :text="$t('core::builder.no_runtime_writes')" variant="neutral" />
      </div>

      <BuilderStatusBadge :status="status" />
    </ICardBody>
  </ICard>
</template>

<script setup>
import { computed } from 'vue'

import BuilderStatusBadge from './BuilderStatusBadge.vue'

const props = defineProps({
  definitionJson: { type: Object, required: true },
  status: String,
})

const fieldCount = computed(() => props.definitionJson.fields?.length || 0)
const relationCount = computed(() => props.definitionJson.relations?.length || 0)
const enabledCapabilityCount = computed(() =>
  Object.values(props.definitionJson.capabilities || {}).filter(Boolean).length
)
</script>
