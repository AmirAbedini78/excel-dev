<template>
  <BaseDatePicker
    v-if="!useJalaliCalendar"
    v-model.string="localValue"
    :mode="mode"
    :is-required="required"
    :rules="parsedRules"
    :min-date="minDate === 'now' ? dateNow : minDate"
    :is-date="isDate"
    :is-date-time="isDateTime"
  >
    <template #default="slotProps">
      <slot
        v-bind="{
          ...slotProps,
          inputValue: localizedValue,
        }"
      >
        <div class="relative rounded-lg shadow-sm">
          <div
            v-if="withIcon"
            class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
          >
            <Icon
              icon="Calendar"
              class="size-5 text-neutral-500 dark:text-neutral-300"
            />
          </div>

          <IFormInput
            :id="id"
            autocomplete="off"
            :class="withIcon ? 'pl-10 sm:pl-11' : ''"
            :model-value="inputDisplay"
            :placeholder="placeholder || (isDate ? '۱۴۰۵/۱۰/۰۷' : '')"
            :disabled="disabled"
            :name="name"
            :readonly="!isDate"
            dir="ltr"
            v-on="isDate ? typedInputEvents(slotProps.inputEvents) : slotProps.inputEvents"
            @update:model-value="onTypedInput"
            @blur="commitTypedInput"
            @keydown.enter.prevent="commitTypedInput"
          />

          <IButton
            v-if="clearable"
            v-show="Boolean(localValue)"
            class="absolute right-1.5 top-1.5 sm:top-1"
            icon="XSolid"
            basic
            small
            @click="clearValues"
          />
        </div>
        <p v-if="typedError" class="mt-1 text-sm text-danger-600">{{ typedError }}</p>
      </slot>
    </template>
  </BaseDatePicker>

  <div v-else ref="jalaliRoot" class="relative">
    <slot :input-value="localizedValue">
      <div class="relative rounded-lg shadow-sm">
        <div
          v-if="withIcon"
          class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
        >
          <Icon
            icon="Calendar"
            class="size-5 text-neutral-500 dark:text-neutral-300"
          />
        </div>

        <IFormInput
          :id="id"
          autocomplete="off"
          :class="withIcon ? 'pl-10 sm:pl-11' : ''"
          :model-value="inputDisplay"
          :placeholder="placeholder || '۱۴۰۵/۱۰/۰۷'"
          :disabled="disabled"
          :name="name"
          dir="ltr"
          @update:model-value="onTypedInput"
          @focus="openCalendar"
          @blur="onJalaliBlur"
          @keydown.enter.prevent="commitTypedInput"
          @keydown.escape.prevent="closeCalendar"
        />

        <IButton
          v-if="clearable"
          v-show="Boolean(localValue)"
          class="absolute right-1.5 top-1.5 sm:top-1"
          icon="XSolid"
          basic
          small
          @click="clearValues"
        />
      </div>
      <p v-if="typedError" class="mt-1 text-sm text-danger-600">{{ typedError }}</p>
    </slot>

    <Teleport to="body">
      <div
        v-if="calendarOpen"
        ref="calendarPopover"
        class="fixed"
        :style="{ ...popoverStyle, zIndex: 2000 }"
      >
        <JalaliCalendar
          :model-value="localValue || ''"
          :min-date="minDate === 'now' ? tehranTodayGregorian() : minDate"
          @select="onJalaliSelect"
        />
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'

import { useDates } from '@/Core/composables/useDates'
import { isBlank } from '@/Core/utils'
import {
  parseOperatorDate,
  tehranTodayGregorian,
  usesJalaliDisplay,
} from '@/Core/utils/jalali'

import BaseDatePicker from './BaseDatePicker.vue'
import JalaliCalendar from './JalaliCalendar.vue'

const props = defineProps({
  modelValue: String,
  withIcon: { default: true, type: Boolean },
  id: String,
  name: String,
  placeholder: String,
  disabled: Boolean,
  required: Boolean,
  clearable: Boolean,
  minDate: [Date, String],
  minutesInterval: { type: Number, default: 5 },
  mode: {
    type: String,
    default: 'date',
    validator: value => ['date', 'dateTime'].includes(value),
  },
})

const emit = defineEmits(['update:modelValue', 'input'])

const dateNow = new Date()

const { DateTime, localizedDate, localizedDateTime, onDifferentDay } =
  useDates()

const localValue = ref(null)
const typedValue = ref(null)
const typedError = ref('')
const calendarOpen = ref(false)
const jalaliRoot = ref(null)
const calendarPopover = ref(null)
const popoverStyle = ref({ top: '0px', left: '0px' })

const isDateTime = computed(() => props.mode.toLowerCase() === 'datetime')
const isDate = computed(() => props.mode.toLowerCase() === 'date')
const useJalaliCalendar = computed(() => isDate.value && usesJalaliDisplay())

const parsedRules = computed(() => {
  if (!isDateTime.value) {
    return undefined
  }

  if (props.minDate === 'now') {
    return {
      hours: function (h, { isValid, date }) {
        if (!isValid) return false // not valid
        if (onDifferentDay(date, dateNow)) return true

        return h >= dateNow.getHours()
      },
      minutes: function (m, { isValid, date }) {
        if (!isValid) return false // not valid
        if (m % props.minutesInterval !== 0) return false
        if (onDifferentDay(date, dateNow)) return true

        return m > dateNow.getMinutes() || date.getHours() > dateNow.getHours()
      },
    }
  }

  return {
    minutes: { interval: props.minutesInterval },
  }
})

const localizedValue = computed(() =>
  localValue.value ? localizeValue(localValue.value) : ''
)

const inputDisplay = computed(() =>
  typedValue.value !== null ? typedValue.value : localizedValue.value
)

watch(localValue, newVal => {
  if (typedValue.value === null) {
    typedError.value = ''
  }
  if (isBlank(newVal)) {
    return emitEmptyValChangeEvent()
  }

  if (isDate.value) {
    emitValChangeEvent(newVal)
  } else if (isDateTime.value) {
    emitValChangeEvent(
      DateTime.fromFormat(newVal, 'yyyy-MM-dd HH:mm:ss').toUTC().toISO()
    )
  } else {
    // TODO time, not yet used
    emitValChangeEvent(newVal)
  }
})

watch(
  () => props.modelValue,
  newVal => {
    if (isEqualToLocalValue(newVal)) return

    setLocalValueFromModelValue(newVal)
  },
  { immediate: true, deep: true }
)

function typedInputEvents(events) {
  const next = { ...(events || {}) }
  delete next.input
  delete next.change
  return next
}

function onTypedInput(value) {
  if (!isDate.value) return
  typedValue.value = value
  typedError.value = ''
  const canonical = parseOperatorDate(String(value || '').trim())
  if (canonical) {
    localValue.value = canonical
  }
}

function commitTypedInput() {
  if (!isDate.value || typedValue.value === null) return
  const raw = String(typedValue.value || '').trim()
  typedValue.value = null
  if (raw === '') {
    localValue.value = null
    return
  }
  const canonical = parseOperatorDate(raw)
  if (!canonical) {
    typedError.value = 'تاریخ معتبر نیست.'
    return
  }
  localValue.value = canonical
}

function localizeValue(value) {
  if (isDate.value) {
    return localizedDate(DateTime.fromFormat(value, 'yyyy-MM-dd').toISODate())
  } else if (isDateTime.value) {
    return localizedDateTime(
      DateTime.fromFormat(value, 'yyyy-MM-dd HH:mm:ss').toISO()
    )
  } else {
    // TODO time, not yet used
    return value
  }
}

function setLocalValueFromModelValue(value) {
  if (isDateTime.value) {
    localValue.value = DateTime.fromISO(value).toFormat('yyyy-MM-dd HH:mm:ss')
  } else if (isDate.value) {
    localValue.value = value
  } else {
    // TODO time, not yet used
    localValue.value = value
  }

  return
}

function isEqualToLocalValue(value) {
  if (
    (isBlank(value) && isBlank(localValue.value)) ||
    value == localValue.value
  ) {
    return true
  }

  if ((!localValue.value && value) || (!value && localValue.value)) {
    return false
  }

  if (isDateTime.value) {
    return (
      DateTime.fromFormat(value, 'yyyy-MM-dd HH:mm:ss', {
        zone: 'utc',
      })
        .toLocal()
        .toFormat('yyyy-MM-dd HH:mm:ss') === localValue.value
    )
  } else if (isDate.value) {
    return value === localValue.value
  } else {
    // TODO time, not yet used
  }
}

function clearValues() {
  typedValue.value = null
  typedError.value = ''
  localValue.value = null
}

function emitValChangeEvent(value) {
  emit('update:modelValue', value)
  emit('input', value)
}

function emitEmptyValChangeEvent() {
  emitValChangeEvent(null)
}

function placePopover() {
  const rect = jalaliRoot.value?.getBoundingClientRect()
  if (!rect) return
  const width = 288
  const left = Math.min(Math.max(8, rect.left), window.innerWidth - width - 8)
  const top = Math.min(rect.bottom + 4, window.innerHeight - 8)
  popoverStyle.value = { top: `${top}px`, left: `${left}px` }
}

function openCalendar() {
  if (props.disabled) return
  placePopover()
  calendarOpen.value = true
}

function closeCalendar() {
  calendarOpen.value = false
}

function onJalaliBlur() {
  commitTypedInput()
  window.setTimeout(() => {
    const active = document.activeElement
    if (
      !jalaliRoot.value?.contains(active) &&
      !calendarPopover.value?.contains(active)
    ) {
      closeCalendar()
    }
  }, 150)
}

function onJalaliSelect(ymd) {
  typedValue.value = null
  typedError.value = ''
  localValue.value = ymd
  closeCalendar()
}

function onDocumentPointerDown(event) {
  if (!calendarOpen.value) return
  const inRoot = jalaliRoot.value?.contains(event.target)
  const inPopover = calendarPopover.value?.contains(event.target)
  if (!inRoot && !inPopover) {
    closeCalendar()
  }
}

function onWindowReposition() {
  if (calendarOpen.value) placePopover()
}

onMounted(() => {
  document.addEventListener('pointerdown', onDocumentPointerDown)
  window.addEventListener('resize', onWindowReposition)
  window.addEventListener('scroll', onWindowReposition, true)
})

onBeforeUnmount(() => {
  document.removeEventListener('pointerdown', onDocumentPointerDown)
  window.removeEventListener('resize', onWindowReposition)
  window.removeEventListener('scroll', onWindowReposition, true)
})
</script>
