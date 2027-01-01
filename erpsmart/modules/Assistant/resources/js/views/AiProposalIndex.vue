<template>
  <SorResourceIndex
    resource-name="ai-proposals"
    empty-title="صندوق پیشنهاد"
    empty-description="برای این شرکت رکوردی در هسته اکسل‌دو نیست. ایجاد و ویرایش از این صفحه انجام نمی‌شود."
    notice="تأیید اجرا نیست. در پوسته ErpSmart تأیید فقط وضعیت پیشنهاد را به approved می‌برد؛ اثر دامنه (دفتر، انبار، خزانه) فقط با دکمهٔ جداگانهٔ اجرا و پس از تأیید اعمال می‌شود."
  />
</template>

<script setup>
import SorResourceIndex from '@/AiBridge/components/SorResourceIndex.vue'
</script>
