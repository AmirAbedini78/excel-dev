<template>
  <MainLayout>
    <ShellCompanyBar @ready="onScopeReady" />
    <p v-if="error" class="mb-4 text-sm text-danger-600">{{ error }}</p>
    <ICard class="mb-6">
      <ICardBody>
        <h2 class="text-lg font-semibold">{{ conversation.title || 'گفتگوی دستیار' }}</h2>
        <p class="mt-2 text-sm text-neutral-500">وضعیت: {{ conversation.status || '—' }}</p>
        <p class="mt-2 text-sm">
          ادامه گفتگو از
          <RouterLink to="/assistant" class="text-primary-600">صفحه دستیار هوشمند</RouterLink>
          است. این صفحه تاریخچه خواندنی همان کاربر نگاشت‌شده را نشان می‌دهد.
        </p>
      </ICardBody>
    </ICard>
    <ICard>
      <ICardBody>
        <h3 class="mb-3 font-semibold">پیام‌ها</h3>
        <p v-if="!messages.length" class="text-sm text-neutral-500">پیامی برای این گفتگو نیست.</p>
        <article v-for="row in messages" :key="row.job_id" class="mb-4 rounded-md bg-neutral-100 p-3 dark:bg-neutral-800">
          <p class="text-xs text-neutral-500">کار #{{ row.job_id }} — {{ row.status }}</p>
          <p class="whitespace-pre-wrap">{{ row.prompt }}</p>
          <p v-if="row.result_text" class="mt-2 whitespace-pre-wrap">{{ row.result_text }}</p>
          <p v-else-if="row.error_text" class="mt-2 whitespace-pre-wrap text-danger-600">{{ row.error_text }}</p>
        </article>
      </ICardBody>
    </ICard>
  </MainLayout>
</template>

<script setup>
import { ref } from 'vue'
import { useRoute } from 'vue-router'

import ShellCompanyBar from '@/AiBridge/components/ShellCompanyBar.vue'
import { useShellScope } from '@/AiBridge/composables/useShellScope'

const route = useRoute()
const { loadScope, scopeParams } = useShellScope()
const conversation = ref({})
const messages = ref([])
const error = ref('')

async function onScopeReady(ready) {
  if (!ready) {
    return
  }
  await loadScope()
  try {
    const { data } = await Innoclapps.request('/aibridge/assistant/conversations/' + route.params.id, {
      params: scopeParams(),
    })
    conversation.value = data.conversation || {}
    messages.value = data.messages || []
  } catch (err) {
    error.value = err?.response?.data?.error || 'خواندن تاریخچه گفتگو ناموفق بود.'
  }
}
</script>
