<template>
  <div
    class="jalali-calendar z-50 w-72 rounded-lg border border-neutral-200 bg-white p-3 shadow-lg dark:border-neutral-600 dark:bg-neutral-900"
    dir="rtl"
    role="dialog"
    aria-label="تقویم جلالی"
    @mousedown.prevent
  >
    <div class="mb-2 flex items-center justify-between gap-2">
      <button
        type="button"
        class="rounded px-2 py-1 text-sm text-neutral-600 hover:bg-neutral-100 dark:text-neutral-300 dark:hover:bg-neutral-800"
        aria-label="ماه قبل"
        @click="shift(-1)"
      >
        ماه قبل
      </button>
      <div class="text-sm font-semibold text-neutral-800 dark:text-neutral-100">
        {{ header }}
      </div>
      <button
        type="button"
        class="rounded px-2 py-1 text-sm text-neutral-600 hover:bg-neutral-100 dark:text-neutral-300 dark:hover:bg-neutral-800"
        aria-label="ماه بعد"
        @click="shift(1)"
      >
        ماه بعد
      </button>
    </div>

    <div class="grid grid-cols-7 gap-1 text-center text-xs text-neutral-500">
      <div v-for="day in weekdays" :key="day" class="py-1 font-medium">{{ day }}</div>
      <template v-for="(cell, index) in cells" :key="cell ? cell.ymd : `e${index}`">
        <div v-if="!cell" />
        <button
          v-else
          type="button"
          class="rounded py-1.5 text-sm"
          :class="dayClass(cell)"
          :disabled="isDisabled(cell.ymd)"
          :aria-label="dayAria(cell)"
          :aria-current="cell.ymd === today ? 'date' : undefined"
          @click="pick(cell)"
        >
          {{ faDigits(cell.day) }}
        </button>
      </template>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'

import {
  JALALI_WEEKDAYS,
  faDigits,
  gregorianFromJalali,
  jalaliHeader,
  jalaliMonthCells,
  jalaliPartsFromGregorian,
  shiftJalaliMonth,
  tehranTodayGregorian,
} from '@/Core/utils/jalali'

const props = defineProps({
  modelValue: { type: String, default: '' },
  minDate: { type: [String, Date], default: null },
})

const emit = defineEmits(['select'])

const weekdays = JALALI_WEEKDAYS
const today = tehranTodayGregorian()
const view = ref(initialView())

const header = computed(() => jalaliHeader(view.value.jy, view.value.jm))
const cells = computed(() => jalaliMonthCells(view.value.jy, view.value.jm))

watch(
  () => props.modelValue,
  value => {
    const parts = jalaliPartsFromGregorian(value)
    if (parts) view.value = { jy: parts.jy, jm: parts.jm }
  }
)

function initialView() {
  const parts = jalaliPartsFromGregorian(props.modelValue) || jalaliPartsFromGregorian(today)
  return parts ? { jy: parts.jy, jm: parts.jm } : { jy: 1405, jm: 1 }
}

function shift(delta) {
  view.value = shiftJalaliMonth(view.value.jy, view.value.jm, delta)
}

function minCanonical() {
  if (!props.minDate) return ''
  if (props.minDate instanceof Date) {
    const y = props.minDate.getFullYear()
    const m = String(props.minDate.getMonth() + 1).padStart(2, '0')
    const d = String(props.minDate.getDate()).padStart(2, '0')
    return `${y}-${m}-${d}`
  }
  return String(props.minDate).slice(0, 10)
}

function isDisabled(ymd) {
  const min = minCanonical()
  return Boolean(min && ymd && ymd < min)
}

function pick(cell) {
  if (!cell?.ymd || isDisabled(cell.ymd)) return
  emit('select', cell.ymd)
}

function dayClass(cell) {
  const selected = props.modelValue && cell.ymd === props.modelValue
  const isToday = cell.ymd === today
  if (selected) {
    return 'bg-primary-600 font-semibold text-white'
  }
  if (isToday) {
    return 'border border-primary-500 bg-primary-50 font-semibold text-primary-800 dark:bg-primary-900/40 dark:text-primary-100'
  }
  return 'text-neutral-800 hover:bg-neutral-100 dark:text-neutral-100 dark:hover:bg-neutral-800'
}

function dayAria(cell) {
  const ymd = cell.ymd || gregorianFromJalali(view.value.jy, view.value.jm, cell.day)
  const parts = jalaliPartsFromGregorian(ymd)
  if (!parts) return faDigits(cell.day)
  return `${faDigits(parts.jd)} ${jalaliHeader(parts.jy, parts.jm)}`
}
</script>
