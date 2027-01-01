<template>
  <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
    <label class="flex flex-col gap-1 text-sm">
      <span>شرکت نگاشت‌شده</span>
      <select
        class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-600 dark:bg-neutral-900"
        :value="selected"
        :disabled="loading"
        @change="onChoose($event.target.value)"
      >
        <option value="">انتخاب شرکت</option>
        <option
          v-for="row in usable"
          :key="`${row.workspace_id}:${row.company_id}`"
          :value="`${row.workspace_id}:${row.company_id}`"
        >
          {{ row.workspace_name }} / {{ row.company_name }}
        </option>
      </select>
    </label>
    <p v-if="scopeError" class="text-sm text-danger-600">{{ scopeError }}</p>
    <p v-else-if="!selected && !loading" class="text-sm">
      برای دیدن رکوردها یک شرکت نگاشت‌شده انتخاب کنید.
    </p>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'

import { shellErrorMessage } from '../composables/shellPermission'
import { useShellScope } from '../composables/useShellScope'

const emit = defineEmits(['ready'])

const loading = ref(true)
const { bindings, workspaceId, companyId, moneyDisplay, scopeError, persisted, loadScope, choose, setMoneyContext } = useShellScope()

const usable = computed(() => bindings.value.filter(row => row.usable))
const selected = computed(() =>
  workspaceId.value && companyId.value ? `${workspaceId.value}:${companyId.value}` : ''
)

async function persist() {
  if (!workspaceId.value || !companyId.value) {
    emit('ready', false)
    return
  }

  const key = `${workspaceId.value}:${companyId.value}`
  if (persisted.value !== key) {
    const { data } = await Innoclapps.request().put('/aibridge/scope', {
      workspace_id: Number(workspaceId.value),
      company_id: Number(companyId.value),
    })
    persisted.value = key
    if (data?.money) {
      setMoneyContext(data.money)
    }
  }
  emit('ready', true, {
    workspace_id: Number(workspaceId.value),
    company_id: Number(companyId.value),
  })
}

async function boot() {
  loading.value = true
  try {
    await loadScope()
    await persist()
  } catch (error) {
    scopeError.value = shellErrorMessage(error?.response?.data?.error, 'خواندن نگاشت شرکت ناموفق بود.')
    emit('ready', false)
  } finally {
    loading.value = false
  }
}

async function onChoose(value) {
  choose(value)
  loading.value = true
  try {
    await persist()
  } finally {
    loading.value = false
  }
}

onMounted(boot)
</script>
