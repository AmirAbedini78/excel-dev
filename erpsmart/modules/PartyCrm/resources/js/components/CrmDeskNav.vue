<template>
  <nav class="mb-4 flex flex-wrap gap-2 text-sm" dir="rtl">
    <RouterLink
      v-for="item in items"
      :key="item.to"
      :to="item.to"
      class="rounded-md border px-3 py-1"
      :class="isActive(item.to) ? 'border-primary-500 bg-primary-50 font-medium' : 'border-neutral-200'"
    >
      {{ item.label }}
    </RouterLink>
  </nav>
</template>

<script setup>
import { useRoute } from 'vue-router'

const items = [
  { to: '/crm-customers', label: 'مشتریان دفتر' },
  { to: '/crm-pipeline', label: 'خط لوله' },
  { to: '/crm-followups', label: 'صف پیگیری' },
]

const route = useRoute()

function isActive(path) {
  if (path === '/crm-customers') {
    return route.path === path || route.path.startsWith('/crm-customers/')
  }
  return route.path === path
}
</script>
