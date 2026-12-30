<template>
  <div class="space-y-6">
    <ICard>
      <ICardHeader>
        <ICardHeading :text="$t('core::builder.actions')" />
      </ICardHeader>

      <ICardBody class="space-y-3">
        <IButton
          class="w-full justify-center"
          icon="Check"
          :text="$t('core::builder.save')"
          :loading="saving"
          @click="$emit('save')"
        />
        <IButton
          class="w-full justify-center"
          icon="CheckCircle"
          :text="$t('core::builder.validate')"
          :loading="validating"
          @click="$emit('validate')"
        />
        <IButton
          class="w-full justify-center"
          variant="primary"
          icon="Eye"
          :text="$t('core::builder.preview')"
          :loading="previewing"
          @click="$emit('preview')"
        />
        <IButton
          class="w-full justify-center"
          icon="CheckCircle"
          :text="$t('core::builder.analyze_readiness')"
          :loading="readinessAnalyzing"
          @click="$emit('analyze-readiness')"
        />
        <IButton
          class="w-full justify-center"
          icon="DocumentText"
          :text="$t('core::builder.generate_dry_run')"
          :loading="dryRunGenerating"
          @click="$emit('generate-dry-run')"
        />
        <IButton
          class="w-full justify-center"
          icon="DocumentText"
          :text="$t('core::builder.create_candidate')"
          :loading="candidateSnapshotCreating"
          @click="$emit('create-candidate-snapshot')"
        />
      </ICardBody>
    </ICard>

    <ICard>
      <ICardHeader>
        <ICardHeading :text="$t('core::builder.validation_report')" />
      </ICardHeader>

      <ICardBody class="space-y-3">
        <div class="flex items-center justify-between gap-3">
          <IText :text="$t('core::builder.last_validation')" />
          <BuilderStatusBadge :status="validationStatus" />
        </div>

        <IAlert v-if="validationReport?.warnings?.length" variant="warning">
          <IAlertBody>
            <ul class="list-disc space-y-1 pl-5">
              <li v-for="warning in validationReport.warnings" :key="warning">
                {{ warning }}
              </li>
            </ul>
          </IAlertBody>
        </IAlert>

        <IAlert v-if="validationReport?.errors?.length" variant="danger">
          <IAlertBody>
            <ul class="list-disc space-y-1 pl-5">
              <li v-for="error in validationReport.errors" :key="error">
                {{ error }}
              </li>
            </ul>
          </IAlertBody>
        </IAlert>

        <pre class="max-h-72 overflow-auto whitespace-pre-wrap rounded-md bg-neutral-50 p-3 text-xs dark:bg-neutral-900">{{ formattedValidationReport }}</pre>
      </ICardBody>
    </ICard>

    <ICard>
      <ICardHeader>
        <ICardHeading :text="$t('core::builder.preview_output')" />
      </ICardHeader>

      <ICardBody class="space-y-3">
        <div class="flex items-center justify-between gap-3">
          <IText :text="$t('core::builder.last_preview')" />
          <BuilderStatusBadge :status="previewStatus" />
        </div>

        <IText
          v-if="previewPath"
          class="break-all text-xs"
          :text="previewPath"
        />

        <pre class="max-h-96 overflow-auto whitespace-pre-wrap rounded-md bg-neutral-50 p-3 text-xs dark:bg-neutral-900">{{ formattedPreviewOutput }}</pre>
      </ICardBody>
    </ICard>

    <ICard>
      <ICardHeader>
        <ICardHeading :text="$t('core::builder.readiness_analysis')" />
      </ICardHeader>

      <ICardBody class="space-y-3">
        <IAlert variant="info">
          <IAlertBody>
            {{ $t('core::builder.readiness_only') }}
          </IAlertBody>
        </IAlert>

        <div class="flex items-center justify-between gap-3">
          <IText :text="$t('core::builder.readiness_status')" />
          <BuilderStatusBadge :status="publishReadinessReport?.status || 'not_run'" />
        </div>

        <div v-if="publishReadinessReport" class="space-y-3">
          <div class="grid gap-3 text-sm">
            <div class="flex justify-between gap-4">
              <span class="text-neutral-500 dark:text-neutral-400">{{ reportFieldLabel('writes_performed') }}</span>
              <span class="font-mono">{{ publishReadinessReport.writes_performed }}</span>
            </div>
            <div class="flex justify-between gap-4">
              <span class="text-neutral-500 dark:text-neutral-400">{{ reportFieldLabel('publish_executed') }}</span>
              <span class="font-mono">{{ String(publishReadinessReport.publish_executed) }}</span>
            </div>
            <div class="flex justify-between gap-4">
              <span class="text-neutral-500 dark:text-neutral-400">{{ reportFieldLabel('runtime_module_effect') }}</span>
              <span class="font-mono">{{ publishReadinessReport.runtime_module_effect }}</span>
            </div>
            <div class="flex justify-between gap-4">
              <span class="text-neutral-500 dark:text-neutral-400">{{ reportFieldLabel('diagnostic_artifact_path') }}</span>
              <span class="break-all text-right font-mono text-xs">{{ publishReadinessReport.diagnostic_artifact_path || '-' }}</span>
            </div>
          </div>

          <IAlert v-if="publishReadinessReport.blockers?.length" variant="danger">
            <IAlertBody>
              <div class="mb-1 font-medium">{{ $t('core::builder.blockers') }}</div>
              <ul class="list-disc space-y-1 pl-5">
                <li v-for="blocker in publishReadinessReport.blockers" :key="blocker">
                  {{ blocker }}
                </li>
              </ul>
            </IAlertBody>
          </IAlert>

          <IAlert v-if="publishReadinessReport.warnings?.length" variant="warning">
            <IAlertBody>
              <div class="mb-1 font-medium">{{ $t('core::builder.warnings') }}</div>
              <ul class="list-disc space-y-1 pl-5">
                <li v-for="warning in publishReadinessReport.warnings" :key="warning">
                  {{ warning }}
                </li>
              </ul>
            </IAlertBody>
          </IAlert>

          <div class="grid gap-3 text-sm">
            <div>
              <ITextDark class="font-medium" :text="$t('core::builder.identity_checks')" />
              <pre class="mt-1 max-h-40 overflow-auto whitespace-pre-wrap rounded-md bg-neutral-50 p-3 text-xs dark:bg-neutral-900">{{ formatJson(publishReadinessReport.identity_checks) }}</pre>
            </div>
            <div>
              <ITextDark class="font-medium" :text="$t('core::builder.existing_conflicts')" />
              <pre class="mt-1 max-h-40 overflow-auto whitespace-pre-wrap rounded-md bg-neutral-50 p-3 text-xs dark:bg-neutral-900">{{ formatJson(publishReadinessReport.existing_app_conflicts) }}</pre>
            </div>
            <div>
              <ITextDark class="font-medium" :text="$t('core::builder.field_impact')" />
              <pre class="mt-1 max-h-40 overflow-auto whitespace-pre-wrap rounded-md bg-neutral-50 p-3 text-xs dark:bg-neutral-900">{{ formatJson(publishReadinessReport.field_impact) }}</pre>
            </div>
            <div>
              <ITextDark class="font-medium" :text="$t('core::builder.relation_impact')" />
              <pre class="mt-1 max-h-40 overflow-auto whitespace-pre-wrap rounded-md bg-neutral-50 p-3 text-xs dark:bg-neutral-900">{{ formatJson(publishReadinessReport.relation_impact) }}</pre>
            </div>
            <div>
              <ITextDark class="font-medium" :text="$t('core::builder.form_layout_impact')" />
              <pre class="mt-1 max-h-40 overflow-auto whitespace-pre-wrap rounded-md bg-neutral-50 p-3 text-xs dark:bg-neutral-900">{{ formatJson(publishReadinessReport.form_layout_impact) }}</pre>
            </div>
            <div>
              <ITextDark class="font-medium" :text="$t('core::builder.automation_impact')" />
              <pre class="mt-1 max-h-40 overflow-auto whitespace-pre-wrap rounded-md bg-neutral-50 p-3 text-xs dark:bg-neutral-900">{{ formatJson(publishReadinessReport.automation_impact) }}</pre>
            </div>
            <div>
              <ITextDark class="font-medium" :text="$t('core::builder.conflicts')" />
              <pre class="mt-1 max-h-40 overflow-auto whitespace-pre-wrap rounded-md bg-neutral-50 p-3 text-xs dark:bg-neutral-900">{{ formatJson(publishReadinessReport.conflicts) }}</pre>
            </div>
            <div>
              <ITextDark class="font-medium" :text="$t('core::builder.file_plan')" />
              <pre class="mt-1 max-h-40 overflow-auto whitespace-pre-wrap rounded-md bg-neutral-50 p-3 text-xs dark:bg-neutral-900">{{ formatJson(publishReadinessReport.file_plan) }}</pre>
            </div>
            <div>
              <ITextDark class="font-medium" :text="$t('core::builder.database_plan')" />
              <pre class="mt-1 max-h-40 overflow-auto whitespace-pre-wrap rounded-md bg-neutral-50 p-3 text-xs dark:bg-neutral-900">{{ formatJson(publishReadinessReport.database_plan) }}</pre>
            </div>
            <div>
              <ITextDark class="font-medium" :text="$t('core::builder.capability_impact')" />
              <pre class="mt-1 max-h-40 overflow-auto whitespace-pre-wrap rounded-md bg-neutral-50 p-3 text-xs dark:bg-neutral-900">{{ formatJson(publishReadinessReport.capability_impact) }}</pre>
            </div>
            <div>
              <ITextDark class="font-medium" :text="$t('core::builder.rollback_requirements')" />
              <pre class="mt-1 max-h-40 overflow-auto whitespace-pre-wrap rounded-md bg-neutral-50 p-3 text-xs dark:bg-neutral-900">{{ formatJson(publishReadinessReport.rollback_requirements) }}</pre>
            </div>
          </div>
        </div>

        <pre class="max-h-96 overflow-auto whitespace-pre-wrap rounded-md bg-neutral-50 p-3 text-xs dark:bg-neutral-900">{{ formattedPublishReadinessReport }}</pre>
      </ICardBody>
    </ICard>

    <BuilderPublishDryRunReview :report="publishDryRunReport" />

    <BuilderPublishCandidateSnapshot :snapshot="publishCandidateSnapshot" />

    <BuilderPublishApprovalRequests
      :requests="publishApprovalRequests"
      :loading="approvalRequestLoading"
      @request-approval="$emit('request-approval')"
      @approve-candidate="$emit('approve-candidate', $event)"
      @reject-candidate="$emit('reject-candidate', $event)"
      @revoke-approval="$emit('revoke-approval', $event)"
    />

    <BuilderApprovedCandidatePreflight
      :report="approvedCandidatePreflight"
      :loading="approvedCandidatePreflightLoading"
      @check-preflight="$emit('check-approved-candidate-preflight')"
    />

    <BuilderPublishExecutionRecords
      :records="publishExecutions"
      :latest-report="publishExecutionReport"
      :validation-report="stagedFileValidationReport"
      :runtime-write-plan-report="runtimeWritePlanReport"
      :final-confirmation-report="runtimeWriteFinalConfirmationReport"
      :runtime-write-preflight-report="runtimeWriteExecutionPreflightReport"
      :runtime-write-backups-report="runtimeWriteBackupsReport"
      :post-backup-readiness-report="postBackupReadinessReport"
      :runtime-write-kill-switch-guard-report="runtimeWriteKillSwitchGuardReport"
      :runtime-write-operator-acknowledgement-report="runtimeWriteOperatorAcknowledgementReport"
      :runtime-write-execution-report="runtimeWriteExecutionReport"
      :runtime-write-post-write-smoke-report="runtimeWritePostWriteSmokeReport"
      :final-confirmations="runtimeWriteFinalConfirmations"
      :operator-acknowledgements="runtimeWriteOperatorAcknowledgements"
      :loading="publishExecutionCreating"
      :validation-loading="stagedFileValidating"
      :runtime-write-plan-loading="runtimeWritePlanCreating"
      :final-confirmation-loading="runtimeWriteFinalConfirmationLoading"
      :runtime-write-preflight-loading="runtimeWriteExecutionPreflightLoading"
      :runtime-write-backups-loading="runtimeWriteBackupsLoading"
      :post-backup-readiness-loading="postBackupReadinessLoading"
      :runtime-write-kill-switch-guard-loading="runtimeWriteKillSwitchGuardLoading"
      :runtime-write-operator-acknowledgement-loading="runtimeWriteOperatorAcknowledgementLoading"
      :runtime-write-execution-loading="runtimeWriteExecutionLoading"
      :runtime-write-post-write-smoke-loading="runtimeWritePostWriteSmokeLoading"
      @create-execution-record="$emit('create-publish-execution-record')"
      @validate-staged-files="$emit('validate-staged-files', $event)"
      @create-runtime-write-plan="$emit('create-runtime-write-plan', $event)"
      @request-final-confirmation="$emit('request-runtime-write-final-confirmation', $event)"
      @grant-final-confirmation="$emit('grant-runtime-write-final-confirmation', $event)"
      @reject-final-confirmation="$emit('reject-runtime-write-final-confirmation', $event)"
      @revoke-final-confirmation="$emit('revoke-runtime-write-final-confirmation', $event)"
      @run-runtime-write-preflight="$emit('run-runtime-write-execution-preflight', $event)"
      @prepare-runtime-write-backups="$emit('prepare-runtime-write-backups', $event)"
      @check-post-backup-readiness="$emit('check-post-backup-readiness', $event)"
      @check-runtime-write-kill-switch-guard="$emit('check-runtime-write-kill-switch-guard', $event)"
      @request-operator-acknowledgement="$emit('request-runtime-write-operator-acknowledgement', $event)"
      @acknowledge-operator-runbook="$emit('acknowledge-runtime-write-operator-runbook', $event)"
      @revoke-operator-acknowledgement="$emit('revoke-runtime-write-operator-acknowledgement', $event)"
      @execute-runtime-write="$emit('execute-runtime-write', $event)"
      @run-post-write-smoke="$emit('run-runtime-write-post-write-smoke', $event)"
    />
  </div>
</template>

<script setup>
import { computed } from 'vue'

import { useBuilderLabels } from '../utils/builderLabels'

import BuilderApprovedCandidatePreflight from './BuilderApprovedCandidatePreflight.vue'
import BuilderPublishApprovalRequests from './BuilderPublishApprovalRequests.vue'
import BuilderPublishCandidateSnapshot from './BuilderPublishCandidateSnapshot.vue'
import BuilderPublishDryRunReview from './BuilderPublishDryRunReview.vue'
import BuilderPublishExecutionRecords from './BuilderPublishExecutionRecords.vue'
import BuilderStatusBadge from './BuilderStatusBadge.vue'

const { t, reportFieldLabel } = useBuilderLabels()

const props = defineProps({
  saving: Boolean,
  validating: Boolean,
  previewing: Boolean,
  readinessAnalyzing: Boolean,
  dryRunGenerating: Boolean,
  candidateSnapshotCreating: Boolean,
  approvalRequestLoading: Boolean,
  approvedCandidatePreflightLoading: Boolean,
  publishExecutionCreating: Boolean,
  stagedFileValidating: Boolean,
  runtimeWritePlanCreating: Boolean,
  runtimeWriteFinalConfirmationLoading: Boolean,
  runtimeWriteExecutionPreflightLoading: Boolean,
  runtimeWriteBackupsLoading: Boolean,
  postBackupReadinessLoading: Boolean,
  runtimeWriteKillSwitchGuardLoading: Boolean,
  runtimeWriteOperatorAcknowledgementLoading: Boolean,
  runtimeWriteExecutionLoading: Boolean,
  runtimeWritePostWriteSmokeLoading: Boolean,
  validationReport: Object,
  previewRun: Object,
  previewManifest: Object,
  publishReadinessReport: Object,
  publishDryRunReport: Object,
  publishCandidateSnapshot: Object,
  publishApprovalRequests: Array,
  approvedCandidatePreflight: Object,
  publishExecutions: Array,
  publishExecutionReport: Object,
  stagedFileValidationReport: Object,
  runtimeWritePlanReport: Object,
  runtimeWriteFinalConfirmationReport: Object,
  runtimeWriteExecutionPreflightReport: Object,
  runtimeWriteBackupsReport: Object,
  postBackupReadinessReport: Object,
  runtimeWriteKillSwitchGuardReport: Object,
  runtimeWriteOperatorAcknowledgementReport: Object,
  runtimeWriteExecutionReport: Object,
  runtimeWritePostWriteSmokeReport: Object,
  runtimeWriteFinalConfirmations: {
    type: Array,
    default: () => [],
  },
  runtimeWriteOperatorAcknowledgements: {
    type: Array,
    default: () => [],
  },
})

defineEmits([
  'save',
  'validate',
  'preview',
  'analyze-readiness',
  'generate-dry-run',
  'create-candidate-snapshot',
  'request-approval',
  'approve-candidate',
  'reject-candidate',
  'revoke-approval',
  'check-approved-candidate-preflight',
  'create-publish-execution-record',
  'validate-staged-files',
  'create-runtime-write-plan',
  'request-runtime-write-final-confirmation',
  'grant-runtime-write-final-confirmation',
  'reject-runtime-write-final-confirmation',
  'revoke-runtime-write-final-confirmation',
  'run-runtime-write-execution-preflight',
  'prepare-runtime-write-backups',
  'check-post-backup-readiness',
  'check-runtime-write-kill-switch-guard',
  'request-runtime-write-operator-acknowledgement',
  'acknowledge-runtime-write-operator-runbook',
  'revoke-runtime-write-operator-acknowledgement',
  'execute-runtime-write',
  'run-runtime-write-post-write-smoke',
])

const formattedValidationReport = computed(() => formatJson(props.validationReport))

const validationStatus = computed(() => {
  if (!props.validationReport) {
    return 'not_run'
  }

  return props.validationReport.valid ? 'validated' : 'validation_failed'
})

const previewStatus = computed(() => props.previewRun?.status || 'not_run')

const previewPath = computed(
  () => props.previewRun?.preview_path || props.previewManifest?.preview_path
)

const formattedPreviewOutput = computed(() => {
  if (props.previewRun?.output_text) {
    return props.previewRun.output_text
  }

  return formatJson(props.previewRun?.manifest_json || props.previewManifest)
})

const formattedPublishReadinessReport = computed(() =>
  formatJson(props.publishReadinessReport)
)

function formatJson(value) {
  if (!value) {
    return t('core::builder.not_run_yet')
  }

  return JSON.stringify(value, null, 2)
}
</script>
