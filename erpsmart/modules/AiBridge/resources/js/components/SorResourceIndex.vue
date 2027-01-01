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
          v-if="scopeReady && caps.create && resourceName !== 'legacy-library'"
          variant="primary"
          icon="PlusSolid"
          :text="createLabel"
          @click="creating = true"
        />
      </NavbarItems>
    </template>

    <ShellCompanyBar @ready="onScopeReady" />

    <p v-if="scopeReady && notice" class="mb-4 text-sm text-neutral-700">
      {{ notice }}
    </p>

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
        :button-text="caps.create && resourceName !== 'legacy-library' ? createLabel : undefined"
        @click="caps.create && resourceName !== 'legacy-library' && (creating = true)"
      />
    </div>

    <form
      v-if="scopeReady && !permissionDenied && resourceName === 'legacy-library' && caps.create"
      class="mb-4 flex flex-wrap items-center gap-3"
      @submit.prevent="uploadLibrary"
    >
      <input ref="libraryFile" type="file" required class="text-sm" />
      <IButton type="submit" variant="primary" :disabled="uploading" :text="uploading ? 'در حال بارگذاری…' : 'بارگذاری فایل'" />
      <p v-if="uploadError" class="text-sm text-danger-600">{{ uploadError }}</p>
    </form>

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
  notice: { type: String, default: '' },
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
const uploading = ref(false)
const uploadError = ref('')
const libraryFile = ref(null)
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

async function uploadLibrary() {
  uploadError.value = ''
  const file = libraryFile.value?.files?.[0]
  if (!file) {
    uploadError.value = 'برای بارگذاری کتابخانه فایل را انتخاب کنید.'
    return
  }
  uploading.value = true
  try {
    const body = new FormData()
    body.append('file', file)
    body.append('idempotency_key', `lib-${Date.now()}`)
    await Innoclapps.request().post('/aibridge/library/upload', body)
    if (libraryFile.value) libraryFile.value.value = ''
    tableEmpty.value = false
    tableLoaded.value = false
    tableKey.value += 1
  } catch (error) {
    const data = error?.response?.data
    const first = data?.errors ? Object.values(data.errors).flat()[0] : null
    uploadError.value = first || data?.message || 'بارگذاری فایل انجام نشد.'
  } finally {
    uploading.value = false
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
