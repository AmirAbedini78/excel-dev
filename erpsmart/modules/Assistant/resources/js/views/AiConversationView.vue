<template>
  <SorResourceView
    resource-name="ai-conversations"
    index-route="assistant-ai-conversation-index"
    title-fallback="گفتگوی دستیار"
    :fields="fields"
  >
    <ICard>
      <ICardBody>
        <p class="text-sm">
          فقط گفتگوهای کاربر نگاشت‌شده نمایش داده می‌شود. ادامه گفتگو از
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
  { key: 'title', label: 'عنوان' },
  { key: 'status', label: 'وضعیت' }
]
</script>
