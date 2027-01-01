<template>
  <div
    class="relative rounded-lg text-neutral-400 focus-within:text-neutral-700 dark:focus-within:text-neutral-200"
  >
    <div
      class="search-glyph pointer-events-none absolute inset-y-0 flex items-center"
    >
      <Icon icon="MagnifyingGlassSolid" class="size-5" />
    </div>

    <IFormInput
      v-bind="$attrs"
      v-model="model"
      class="search-field"
      type="search"
      :placeholder="placeholder || $t('core::app.search')"
      debounce
      @click="$emit('click', $event)"
    />
  </div>
</template>

<script setup>
defineOptions({ inheritAttrs: false })

defineProps({
  placeholder: String,
})

defineEmits(['click'])

const model = defineModel()
</script>

<style>
.search-glyph {
  inset-inline-start: 0;
  padding-inline-start: 0.75rem;
}

.search-field {
  padding-inline-start: 2.75rem !important;
  padding-inline-end: 0.75rem !important;
}
</style>
