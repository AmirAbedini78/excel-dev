<template>
  <MainLayout>
    <template #actions>
      <NavbarSeparator class="hidden lg:block" />

      <div class="flex items-center space-x-3 lg:space-x-5">
        <IDropdownMinimal placement="bottom-end" horizontal>
          <IDropdownItem
            icon="PencilAlt"
            :text="$t('core::dashboard.edit_current')"
            @click="redirectToEdit(dashboard)"
          />

          <IDropdownItem
            icon="Plus"
            :text="$t('core::dashboard.new_dashboard')"
            @click="$dialog.show('newDashboard')"
          />

          <IDropdownItem
            icon="Trash"
            :text="$t('core::dashboard.delete_current')"
            @click="$confirm(() => destroy(dashboard))"
          />
        </IDropdownMinimal>

        <IDropdown placement="bottom-end">
          <IDropdownButton
            :icon="dashboard.is_default ? 'Star' : undefined"
            :class="[
              'max-w-72 sm:max-w-[13rem]',
              !componentReady ? 'pointer-events-none blur' : '',
            ]"
            :active="dashboard.is_default || userDashboards.length === 0"
            basic
          >
            <span
              class="truncate"
              v-text="componentReady ? displayDashboardName(dashboard.name) : $t('core::dashboard.dashboard')"
            />
          </IDropdownButton>

          <IDropdownMenu>
            <IDropdownItem
              v-for="userDashboard in userDashboards"
              :key="userDashboard.id"
              :text="displayDashboardName(userDashboard.name)"
              :active="userDashboard.id === dashboard.id"
              @click="setActiveDashboard(userDashboard)"
            />
          </IDropdownMenu>
        </IDropdown>
      </div>
    </template>

    <div
      v-if="!componentReady"
      class="before:box-inherit after:box-inherit columns-1 gap-x-6 lg:columns-2"
    >
      <CardPlaceholder v-once class="mb-5" pulse />

      <CardPlaceholder v-once class="mb-5" size="lg" pulse />

      <CardPlaceholder v-once class="mb-5" pulse />

      <CardPlaceholder v-once class="mb-5" pulse />

      <CardPlaceholder v-once class="mb-5" size="lg" pulse />

      <CardPlaceholder v-once class="mb-5" size="lg" pulse />

      <CardPlaceholder v-once class="mb-5" pulse />

      <CardPlaceholder v-once class="mb-5" pulse />
    </div>

    <div
      ref="insightsGrid"
      class="dashboard-insights-grid"
      :class="{ 'select-none': draggingIndex !== null }"
    >
      <div
        v-for="(element, index) in mutableCards"
        :key="element.uriKey"
        class="min-w-0"
        :data-insight-index="index"
        :class="{
          'opacity-60': draggingIndex === index,
          'ring-2 ring-primary-500 rounded-lg': dropIndex === index && draggingIndex !== index,
        }"
      >
        <div class="relative">
          <button
            type="button"
            class="absolute left-3 top-5 z-10 ml-px mt-0.5 inline-flex touch-none cursor-grab items-center justify-center text-neutral-500 active:cursor-grabbing dark:text-neutral-300 sm:left-1"
            data-sortable-handle="insights"
            :aria-label="$t('core::app.move_card', { name: element.name || element.uriKey })"
            :disabled="savingCards"
            @pointerdown="startCardDrag($event, index)"
            @pointermove="previewCardDrop"
            @pointerup="finishCardDrag"
            @lostpointercapture="clearCardDrag"
            @keydown="onCardHandleKeydown($event, index)"
          >
            <Icon icon="Selector" class="size-4" />
          </button>

          <component :is="element.component" :card="element" />
        </div>
      </div>
    </div>

    <IModal
      id="newDashboard"
      size="sm"
      :ok-text="$t('core::app.create')"
      :ok-disabled="form.busy"
      :title="$t('core::dashboard.create')"
      form
      @submit="create"
      @shown="() => $refs.inputNameRef.focus()"
    >
      <IFormGroup
        label-for="dashboard-name"
        :label="$t('core::dashboard.name')"
        required
      >
        <IFormInput
          id="dashboard-name"
          ref="inputNameRef"
          v-model="form.name"
        />

        <IFormError :error="form.getError('name')" />
      </IFormGroup>
    </IModal>
  </MainLayout>
</template>

<script setup>
import { computed, nextTick, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import { useStore } from 'vuex'
import filter from 'lodash/filter'
import find from 'lodash/find'
import findIndex from 'lodash/findIndex'
import orderBy from 'lodash/orderBy'
import sortBy from 'lodash/sortBy'

import CardPlaceholder from '@/Core/components/Cards/CardPlaceholder.vue'
import { useApp } from '@/Core/composables/useApp'
import { useCards } from '@/Core/composables/useCards'
import { useForm } from '@/Core/composables/useForm'

const { t } = useI18n()
const router = useRouter()
const store = useStore()

const { currentUser } = useApp()
const { cards, fetchCards, applyUserConfig } = useCards()

const { form } = useForm({
  name: '',
})

const mutableCards = ref([])
const dashboard = ref({})
const insightsGrid = ref(null)
const draggingIndex = ref(null)
const dropIndex = ref(null)
const savingCards = ref(false)

let dragPointerId = null

const componentReady = computed(() => cards.value.length > 0)

const enabledAndSortedCards = computed(() =>
  sortBy(filter(applyUserConfig(cards.value, dashboard.value), 'enabled'), [
    'order',
    'asc',
  ])
)

const userDashboards = computed(
  () =>
    orderBy(
      currentUser.value.dashboards,
      ['is_default', 'name'],
      ['desc', 'asc']
    ) || []
)

const defaultDashboard = computed(
  () =>
    find(userDashboards.value, ['is_default', true]) || userDashboards.value[0]
)

function displayDashboardName(name) {
  const translatedDefault = t('core::app.application_dashboard')
  if (!name || name === 'Application dashboard' || name === translatedDefault) {
    return translatedDefault
  }

  return name
}

function redirectToEdit(dashboard) {
  router.push({
    name: 'edit-dashboard',
    params: {
      id: dashboard.id,
    },
  })
}

function create() {
  form.post('/dashboards').then(dashboard => {
    Innoclapps.success(t('core::dashboard.created'))
    store.commit('users/ADD_DASHBOARD', dashboard)
    redirectToEdit(dashboard)
  })
}

function setActiveDashboard(activeDashboard) {
  clearCardDrag()
  dashboard.value = activeDashboard
  nextTick(() => (mutableCards.value = enabledAndSortedCards.value))
}

function slotIndexAt(x, y) {
  const slots = insightsGrid.value?.querySelectorAll('[data-insight-index]') || []

  for (const slot of slots) {
    const index = Number(slot.dataset.insightIndex)

    const rect = slot.getBoundingClientRect()

    if (x >= rect.left && x <= rect.right && y >= rect.top && y <= rect.bottom) {
      return index
    }
  }

  return null
}

function startCardDrag(event, index) {
  if (event.button !== 0 || !event.isPrimary || savingCards.value) return

  event.currentTarget.setPointerCapture(event.pointerId)
  dragPointerId = event.pointerId
  draggingIndex.value = index
}

function previewCardDrop(event) {
  if (event.pointerId === dragPointerId) {
    dropIndex.value = slotIndexAt(event.clientX, event.clientY)
  }
}

function clearCardDrag() {
  dragPointerId = null
  draggingIndex.value = null
  dropIndex.value = null
}

async function persistCardOrder(previous, dashboardId) {
  savingCards.value = true

  try {
    const { data } = await saveCardsOrder(dashboardId)
    store.commit('users/UPDATE_DASHBOARD', data)
    if (dashboard.value.id === dashboardId) setActiveDashboard(data)
  } catch {
    if (dashboard.value.id === dashboardId) mutableCards.value = previous
  } finally {
    savingCards.value = false
  }
}

async function moveCardByKeyboard(index, delta) {
  if (savingCards.value || delta === 0) return

  const target = index + delta
  if (target < 0 || target >= mutableCards.value.length) return

  const previous = mutableCards.value
  const dashboardId = dashboard.value.id
  const reordered = previous.slice()
  const [card] = reordered.splice(index, 1)
  reordered.splice(target, 0, card)
  mutableCards.value = reordered
  await persistCardOrder(previous, dashboardId)
  await nextTick()
  insightsGrid.value
    ?.querySelector(`[data-insight-index="${target}"] [data-sortable-handle="insights"]`)
    ?.focus()
}

function onCardHandleKeydown(event, index) {
  if (savingCards.value || draggingIndex.value !== null) return

  const rtl = document.documentElement.getAttribute('dir') === 'rtl'
  let delta = 0

  if (event.key === 'ArrowUp') {
    delta = -1
  } else if (event.key === 'ArrowDown') {
    delta = 1
  } else if (event.key === 'ArrowLeft') {
    delta = rtl ? 1 : -1
  } else if (event.key === 'ArrowRight') {
    delta = rtl ? -1 : 1
  } else if (event.key === 'Home') {
    event.preventDefault()
    moveCardByKeyboard(index, -index)
    return
  } else if (event.key === 'End') {
    event.preventDefault()
    moveCardByKeyboard(index, mutableCards.value.length - 1 - index)
    return
  } else {
    return
  }

  event.preventDefault()
  moveCardByKeyboard(index, delta)
}

async function finishCardDrag(event) {
  if (event.pointerId !== dragPointerId) return

  const source = draggingIndex.value
  const target = slotIndexAt(event.clientX, event.clientY)
  clearCardDrag()
  if (target === null || target === source) return

  const previous = mutableCards.value
  const dashboardId = dashboard.value.id
  const reordered = previous.slice()
  const [card] = reordered.splice(source, 1)
  reordered.splice(target, 0, card)
  mutableCards.value = reordered
  await persistCardOrder(previous, dashboardId)
}

function saveCardsOrder(dashboardId) {
  let cardsWithConfig = applyUserConfig(cards.value, dashboard.value)

  let payload = cardsWithConfig.map(originalCard => {
    let index = findIndex(mutableCards.value, ['uriKey', originalCard.uriKey])

    return {
      key: originalCard.uriKey,
      enabled: originalCard.enabled,
      order: index === -1 ? originalCard.order : index + 1,
    }
  })

  return Innoclapps.request().put(`/dashboards/${dashboardId}`, { cards: payload })
}

async function destroy(dashboard) {
  await Innoclapps.request().delete(`/dashboards/${dashboard.id}`)

  Innoclapps.success(t('core::dashboard.deleted'))
  store.commit('users/REMOVE_DASHBOARD', dashboard.id)
  setActiveDashboard(defaultDashboard.value)
}

onMounted(() => {
  fetchCards().then(() => {
    nextTick(() => {
      setActiveDashboard(defaultDashboard.value)
    })
  })
})
</script>

<style>
/* Row-major grid. Pointer hit-testing uses element rects, so RTL does not invert the drop slot. */
.dashboard-insights-grid {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 1.25rem 1.5rem;
  align-items: start;
}

@media (min-width: 1024px) {
  .dashboard-insights-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
</style>
