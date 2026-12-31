<template>
  <MainLayout>
    <template #actions>
      <NavbarSeparator class="hidden lg:block" />
      <NavbarItems>
        <IDropdownMinimal v-if="scopeReady && (caps.export || info.fieldsCustomizable)" horizontal>
          <IDropdownItem
            v-if="caps.export"
            icon="DocumentDownload"
            :text="$t('core::resource.export', { resource: info.label })"
            @click="$dialog.show('export-modal')"
          />
          <IDropdownItem
            v-if="info.fieldsCustomizable && $gate.isSuperAdmin()"
            icon="Cog"
            :to="{ name: 'resource-fields', params: { resourceName } }"
            text="شخصی‌سازی فیلدها"
          />
        </IDropdownMinimal>
        <IButton
          v-if="scopeReady && caps.create"
          variant="primary"
          icon="PlusSolid"
          :text="createLabel"
          @click="creating = true"
        />
      </NavbarItems>
    </template>

    <ShellCompanyBar @ready="onScopeReady" />

    <IAlert v-if="scopeReady && caps.disabled_module" variant="warning" class="mb-4">
      <IAlertBody>
        ماژول «{{ caps.disabled_module }}» در این فضای کاری غیرفعال است؛ ثبت و ویرایش در دسترس نیست.
        <RouterLink to="/workbench/modules" class="underline">مرکز ماژول‌ها</RouterLink>
      </IAlertBody>
    </IAlert>

    <IOverlay v-if="scopeReady && (!capsReady || (!permissionDenied && !tableLoaded))" show />

    <div v-if="scopeChecked && !scopeReady" class="m-auto mt-8 max-w-5xl">
      <IEmptyState
        :title="emptyTitle"
        :description="scopeEmptyDescription"
      />
    </div>

    <div v-if="scopeReady && permissionDenied" class="m-auto mt-8 max-w-5xl">
      <IEmptyState
        :title="emptyTitle"
        :description="permissionMessage"
      />
    </div>

    <div v-if="scopeReady && !permissionDenied && shouldShowEmptyState" class="m-auto mt-8 max-w-5xl">
      <IEmptyState
        :title="emptyTitle"
        :description="caps.create ? 'هنوز رکوردی برای این شرکت ثبت نشده است.' : emptyDescription"
        :button-text="caps.create ? createLabel : undefined"
        @click="creating = true"
      />
    </div>

    <div v-if="scopeReady && !permissionDenied && capsReady">
      <ResourceTable
        :key="tableKey"
        :resource-name="resourceName"
        @loaded="handleTableLoaded"
      />
    </div>

    <ResourceExport v-if="scopeReady && caps.export" :resource-name="resourceName" />

    <SorFormSlideover
      v-if="creating"
      :resource-name="resourceName"
      :capabilities="caps"
      @close="creating = false"
      @saved="onCreated"
    />

    <RouterView @updated="reloadTable" />
  </MainLayout>
</template>

<script setup>
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'

import { useTable } from '@/Core/composables/useTable'

import { shellErrorMessage } from '../composables/shellPermission'
import { useShellScope } from '../composables/useShellScope'

import ShellCompanyBar from './ShellCompanyBar.vue'
import SorFormSlideover from './SorFormSlideover.vue'

const props = defineProps({
  resourceName: { type: String, required: true },
  emptyTitle: { type: String, required: true },
  emptyDescription: { type: String, required: true },
})

const router = useRouter()
const info = Innoclapps.resource(props.resourceName) || {}
const { reloadTable } = useTable(props.resourceName)

const tableEmpty = ref(false)
const tableLoaded = ref(false)
const scopeReady = ref(false)
const scopeChecked = ref(false)
const capsReady = ref(false)
const tableKey = ref(0)
const caps = ref({})
const creating = ref(false)
const { scopeError } = useShellScope()

const shouldShowEmptyState = computed(() => tableEmpty.value && tableLoaded.value)
const permissionDenied = computed(() => Boolean(caps.value.denial) || caps.value.view === false)
const permissionMessage = computed(() =>
  caps.value.message || shellErrorMessage(caps.value.denial, 'دسترسی به رکوردهای این شرکت ممکن نیست.')
)
const scopeEmptyDescription = computed(() =>
  scopeError.value || 'برای دیدن رکوردها یک شرکت نگاشت‌شده انتخاب کنید.'
)
const createLabel = computed(() => {
  if (caps.value.entity === 'master_proposal') return 'پیشنهاد اطلاعات پایه'
  if (['sales', 'purchase', 'voucher', 'ar_receipt', 'ap_payment'].includes(caps.value.entity)) return 'ایجاد پیش‌نویس'
  return `ایجاد ${info.singularLabel || ''}`.trim()
})

function handleTableLoaded(e) {
  tableEmpty.value = e.isPreEmpty
  tableLoaded.value = true
}

async function loadCapabilities() {
  caps.value = {}
  capsReady.value = false
  try {
    const { data } = await Innoclapps.request(`/aibridge/sor/${props.resourceName}/capabilities`)
    caps.value = data
  } catch (error) {
    const code = error?.response?.data?.error || (error?.response?.status === 403 ? 'erpsmart_permission_denied' : '')
    caps.value = {
      view: false,
      denial: code || 'erpsmart_permission_denied',
      message: shellErrorMessage(code, 'دسترسی به رکوردهای این شرکت ممکن نیست.'),
    }
  } finally {
    capsReady.value = true
  }
}

function onCreated(record) {
  creating.value = false
  if (caps.value.family === 'draft' && record?.id) {
    router.push(`/${props.resourceName}/${record.id}`)
    return
  }
  if (tableEmpty.value) {
    tableEmpty.value = false
    tableLoaded.value = false
    tableKey.value += 1
  }
}

function onScopeReady(ready) {
  scopeChecked.value = true
  scopeReady.value = Boolean(ready)
  tableLoaded.value = false
  tableEmpty.value = false
  creating.value = false
  if (!scopeReady.value) {
    tableEmpty.value = true
    caps.value = {}
    capsReady.value = false
    return
  }

  // Remounting loads the table for the newly persisted company scope.
  tableKey.value += 1
  loadCapabilities()
}
</script>
