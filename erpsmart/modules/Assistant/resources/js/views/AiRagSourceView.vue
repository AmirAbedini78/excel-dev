<template>
  <SorResourceView
    resource-name="ai-rag-sources"
    index-route="assistant-ai-rag-source-index"
    title-fallback="منبع بازیابی"
    :fields="fields"
  >
    <ICard>
      <ICardBody>
        <p class="text-sm">این فهرست فقط فراداده منابع بازیابی اسناد است و پاسخ مدل زبانی یا واقعیت زنده ERP محسوب نمی‌شود. استناد سند DOCUMENT_EVIDENCE است و مانده از RAG خوانده نمی‌شود.</p>
      </ICardBody>
    </ICard>
  </SorResourceView>
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'title', label: 'عنوان' },
  { key: 'source_type', label: 'نوع' },
  { key: 'status', label: 'وضعیت' }
]
</script>
