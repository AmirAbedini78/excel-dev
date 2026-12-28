<template>
  <SorResourceView
    resource-name="ai-jobs"
    index-route="assistant-ai-job-index"
    title-fallback="کار دستیار"
    :fields="fields"
  >
    <ICard>
      <ICardBody>
        <p class="text-sm">
          این صفحه فقط وضعیت کارهای کاربر نگاشت‌شده را نشان می‌دهد. اجرای درخواست جدید از
          <RouterLink to="/assistant" class="text-primary-600">صفحه دستیار هوشمند</RouterLink>
          و از مسیر موتور میزبان انجام می‌شود.
        </p>
      </ICardBody>
    </ICard>
  </SorResourceView>
</template>

<script setup>
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'

const fields = [
  { key: 'job_type', label: 'نوع' },
  { key: 'status', label: 'وضعیت' },
  { key: 'required_capability', label: 'قابلیت' }
]
</script>
