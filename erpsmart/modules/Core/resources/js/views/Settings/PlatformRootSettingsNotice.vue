<template>
  <IAlert class="mb-6" variant="warning">
    <IAlertBody>
      <p class="mb-2 font-medium text-neutral-800 dark:text-neutral-100">
        {{ heading }}
      </p>
      <p class="mb-2 text-sm text-neutral-700 dark:text-neutral-300">
        {{ PLATFORM_ROOT_ONLY_BOUNDARY_MARKER }}.
        ورود روزانه محصول از
        <code class="select-all rounded bg-neutral-100 px-1 dark:bg-neutral-700"
          >http://127.0.0.1:8088/login</code
        >
        (ErpSmart) است — نه
        <code class="select-all rounded bg-neutral-100 px-1 dark:bg-neutral-700"
          >index.php?page=google_start</code
        >
        روی ریشه.
      </p>
      <p
        v-if="variant === 'google'"
        class="mb-2 text-sm text-neutral-700 dark:text-neutral-300"
      >
        این صفحه برای یکپارچه‌سازی Google/Gmail در CRM پوسته است (callback روی
        همین میزبان). این فرم
        <strong>ورود Google ریشه excel-dev</strong>
        و
        <strong>Google OAuth زیرساخت</strong>
        در
        <code class="select-all rounded bg-neutral-100 px-1 dark:bg-neutral-700"
          >index.php?page=settings</code
        >
        را جایگزین نمی‌کند.
      </p>
      <p v-else class="mb-2 text-sm text-neutral-700 dark:text-neutral-300">
        SMTP سراسری، پیامک قاصدک و OAuth Google زیرساخت فقط در
        <code class="select-all rounded bg-neutral-100 px-1 dark:bg-neutral-700"
          >index.php?page=settings</code
        >
        (مدیر کل پلتفرم workspace ریشه) ویرایش می‌شوند — نه در این تنظیمات
        ErpSmart. حساب‌های IMAP/SMTP MailClient و قالب‌های mailable مسیر جدا
        دارند.
      </p>
      <p class="text-sm text-neutral-600 dark:text-neutral-400">
        پورت ۸۰۸۸ فقط
        <code class="rounded bg-neutral-100 px-1 dark:bg-neutral-700"
          >erpsmart/public</code
        >
        را سرو می‌کند و
        <code class="rounded bg-neutral-100 px-1 dark:bg-neutral-700"
          >index.php</code
        >
        ریشه را باز نمی‌کند. جزئیات:
        <code class="select-all rounded bg-neutral-100 px-1 dark:bg-neutral-700"
          >{{ PLATFORM_SETTINGS_RUNBOOK_PATH }}</code
        >
        (مخزن؛ از UI خودکار باز نمی‌شود).
      </p>
    </IAlertBody>
  </IAlert>
</template>

<script setup>
import {
  PLATFORM_ROOT_ONLY_BOUNDARY_MARKER,
  PLATFORM_SETTINGS_RUNBOOK_PATH,
} from './platformSettingsRunbook.js'

defineProps({
  variant: {
    type: String,
    default: 'general',
  },
  heading: {
    type: String,
    default: 'تنظیمات پوسته ErpSmart ≠ تنظیمات پلتفرم ریشه excel-dev',
  },
})
</script>