<template>
  <ICard>
    <ICardHeader>
      <ICardHeading :text="$t('core::builder.candidate_snapshot')" />
    </ICardHeader>

    <ICardBody class="space-y-3">
      <IAlert variant="info">
        <IAlertBody>
          {{ $t('core::builder.candidate_only') }}
        </IAlertBody>
      </IAlert>

      <div v-if="snapshot" class="space-y-4">
        <div class="grid gap-3 text-sm">
          <div class="flex justify-between gap-4">
            <span class="text-neutral-500 dark:text-neutral-400">{{ reportFieldLabel('candidate_id') }}</span>
            <span class="break-all text-right font-mono text-xs">{{ snapshot.candidate_id }}</span>
          </div>
          <div class="flex justify-between gap-4">
            <span class="text-neutral-500 dark:text-neutral-400">{{ reportFieldLabel('candidate_root') }}</span>
            <span class="break-all text-right font-mono text-xs">{{ snapshot.candidate_root }}</span>
          </div>
          <div class="flex justify-between gap-4">
            <span class="text-neutral-500 dark:text-neutral-400">{{ reportFieldLabel('candidate_snapshot_path') }}</span>
            <span class="break-all text-right font-mono text-xs">{{ snapshot.candidate_snapshot_path }}</span>
          </div>
          <div class="flex justify-between gap-4">
            <span class="text-neutral-500 dark:text-neutral-400">{{ reportFieldLabel('candidate_status') }}</span>
            <span class="font-mono">{{ snapshot.candidate_status }}</span>
          </div>
          <div class="flex justify-between gap-4">
            <span class="text-neutral-500 dark:text-neutral-400">{{ reportFieldLabel('candidate_artifacts_written') }}</span>
            <span class="font-mono">{{ snapshot.candidate_artifacts_written }}</span>
          </div>
          <div class="flex justify-between gap-4">
            <span class="text-neutral-500 dark:text-neutral-400">{{ reportFieldLabel('runtime_writes_performed') }}</span>
            <span class="font-mono">{{ snapshot.runtime_writes_performed }}</span>
          </div>
          <div class="flex justify-between gap-4">
            <span class="text-neutral-500 dark:text-neutral-400">{{ reportFieldLabel('publish_executed') }}</span>
            <span class="font-mono">{{ String(snapshot.publish_executed) }}</span>
          </div>
          <div class="flex justify-between gap-4">
            <span class="text-neutral-500 dark:text-neutral-400">{{ reportFieldLabel('approval_requested') }}</span>
            <span class="font-mono">{{ String(snapshot.approval_requested) }}</span>
          </div>
          <div class="flex justify-between gap-4">
            <span class="text-neutral-500 dark:text-neutral-400">{{ reportFieldLabel('approval_granted') }}</span>
            <span class="font-mono">{{ String(snapshot.approval_granted) }}</span>
          </div>
        </div>

        <div>
          <ITextDark class="font-medium" :text="$t('core::builder.candidate_checklist')" />
          <ul class="mt-2 space-y-2 text-sm">
            <li v-for="item in snapshot.candidate_checklist || []" :key="item.key">
              <span class="font-medium">{{ item.key }}</span>
              <span class="font-mono text-xs"> - {{ item.status }}</span>
            </li>
          </ul>
        </div>

        <div>
          <ITextDark class="font-medium" :text="$t('core::builder.next_allowed')" />
          <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
            <li v-for="action in snapshot.next_allowed_actions || []" :key="action">
              {{ action }}
            </li>
          </ul>
        </div>

        <div>
          <ITextDark class="font-medium" :text="$t('core::builder.forbidden_actions')" />
          <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
            <li v-for="action in snapshot.forbidden_actions || []" :key="action">
              {{ action }}
            </li>
          </ul>
        </div>

        <pre class="max-h-96 overflow-auto whitespace-pre-wrap rounded-md bg-neutral-50 p-3 text-xs dark:bg-neutral-900">{{ formatJson(snapshot) }}</pre>
      </div>

      <pre v-else class="max-h-96 overflow-auto whitespace-pre-wrap rounded-md bg-neutral-50 p-3 text-xs dark:bg-neutral-900">{{ $t('core::builder.not_created_yet') }}</pre>
    </ICardBody>
  </ICard>
</template>

<script setup>
import { useBuilderLabels } from '../utils/builderLabels'

const { t, reportFieldLabel } = useBuilderLabels()

defineProps({
  snapshot: Object,
})

function formatJson(value) {
  if (!value) {
    return t('core::builder.not_created_yet')
  }

  return JSON.stringify(value, null, 2)
}
</script>
