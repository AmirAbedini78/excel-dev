<template>
  <MainLayout>
    <ShellCompanyBar @ready="onScopeReady" />

    <IOverlay v-if="!tableLoaded && scopeReady" show />

    <div v-if="scopeReady && shouldShowEmptyState" class="m-auto mt-8 max-w-5xl">
      <IEmptyState
        :title="emptyTitle"
        :description="emptyDescription"
      />
    </div>

    <div v-if="scopeReady && (!tableLoaded || !tableEmpty)">
      <ResourceTable
        :key="tableKey"
        :resource-name="resourceName"
        @loaded="handleTableLoaded"
      />
    </div>

    <RouterView @updated="reloadTable" />
  </MainLayout>
</template>

<script setup>
import { computed, ref } from 'vue'

import { useTable } from '@/Core/composables/useTable'

import ShellCompanyBar from './ShellCompanyBar.vue'

const props = defineProps({
  resourceName: { type: String, required: true },
  emptyTitle: { type: String, required: true },
  emptyDescription: { type: String, required: true },
})

const { reloadTable } = useTable(props.resourceName)

const tableEmpty = ref(false)
const tableLoaded = ref(false)
const scopeReady = ref(false)
const tableKey = ref(0)

const shouldShowEmptyState = computed(() => tableEmpty.value && tableLoaded.value)

function handleTableLoaded(e) {
  tableEmpty.value = e.isPreEmpty
  tableLoaded.value = true
}

function onScopeReady(ready) {
  scopeReady.value = Boolean(ready)
  tableLoaded.value = false
  tableEmpty.value = false
  if (!scopeReady.value) {
    tableEmpty.value = true
    return
  }

  // Remounting loads the table for the newly persisted company scope.
  tableKey.value += 1
}
</script>
