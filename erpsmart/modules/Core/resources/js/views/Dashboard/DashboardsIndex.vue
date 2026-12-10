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
              v-text="componentReady ? dashboard.name : 'Dashboard'"
            />
          </IDropdownButton>

          <IDropdownMenu>
            <IDropdownItem
              v-for="userDashboard in userDashboards"
              :key="userDashboard.id"
              :text="userDashboard.name"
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
      @dragover.prevent
      @drop="onInsightDrop"
    >
      <div
        v-for="(element, index) in mutableCards"
        :key="element.uriKey"
        class="min-w-0"
        :data-insight-index="index"
        :class="draggingIndex === index ? 'opacity-60' : ''"
      >
        <div class="relative">
          <button
            type="button"
            draggable="true"
            class="absolute left-3 top-5 z-10 ml-px mt-0.5 inline-flex cursor-grab items-center justify-center text-neutral-500 active:cursor-grabbing dark:text-neutral-300 sm:left-1"
            data-sortable-handle="insights"
            :aria-label="'جابجایی ' + (element.name || element.uriKey)"
            @dragstart="onInsightDragStart($event, index)"
            @dragend="onInsightDragEnd"
            @pointerdown="startCardDrag($event, index)"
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

let cardDrag = null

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
  dashboard.value = activeDashboard
  nextTick(() => (mutableCards.value = enabledAndSortedCards.value))
}

function slotIndexAt(x, y, ignoreIndex) {
  const slots = insightsGrid.value?.querySelectorAll('[data-insight-index]') || []

  for (const slot of slots) {
    const index = Number(slot.dataset.insightIndex)

    if (index === ignoreIndex) {
      continue
    }

    const rect = slot.getBoundingClientRect()

    if (x >= rect.left && x <= rect.right && y >= rect.top && y <= rect.bottom) {
      return index
    }
  }

  return null
}

function moveDraggedCard(target) {
  if (!cardDrag || target === null || target === cardDrag.current) {
    return
  }

  const next = mutableCards.value.slice()
  const [item] = next.splice(cardDrag.current, 1)

  next.splice(target, 0, item)
  mutableCards.value = next
  cardDrag.current = target
  cardDrag.moved = true
  draggingIndex.value = target
}

function onInsightDragStart(event, index) {
  if (!cardDrag) {
    cardDrag = { from: index, current: index, moved: false }
  }

  draggingIndex.value = cardDrag.current
  event.dataTransfer.effectAllowed = 'move'
  event.dataTransfer.setData('text/plain', String(cardDrag.current))
}

function onInsightDrop(event) {
  const slot = event.target?.closest?.('[data-insight-index]')

  if (!slot || !cardDrag) {
    return
  }

  const target = Number(slot.dataset.insightIndex)

  if (!Number.isNaN(target)) {
    moveDraggedCard(target)
  }

  finishCardDrag()
}

function onInsightDragEnd() {
  finishCardDrag()
}

function onCardPointerMove(event) {
  if (!cardDrag || event.pointerType === undefined && event.buttons === 0) {
    return
  }

  moveDraggedCard(slotIndexAt(event.clientX, event.clientY, cardDrag.current))
}

function finishCardDrag() {
  if (!cardDrag) {
    return
  }

  const moved = cardDrag.moved === true

  cardDrag = null
  draggingIndex.value = null
  document.body.style.userSelect = ''
  window.removeEventListener('pointermove', onCardPointerMove)
  window.removeEventListener('pointerup', queueFinishCardDrag)
  window.removeEventListener('pointercancel', queueFinishCardDrag)

  if (moved) {
    saveCardsOrder()
  }
}

function startCardDrag(event, index) {
  if (event.button !== undefined && event.button !== 0) {
    return
  }

  cardDrag = { from: index, current: index, moved: false }
  draggingIndex.value = index
  document.body.style.userSelect = 'none'
  window.addEventListener('pointermove', onCardPointerMove)
  window.addEventListener('pointerup', queueFinishCardDrag)
  window.addEventListener('pointercancel', queueFinishCardDrag)
}

function queueFinishCardDrag() {
  setTimeout(finishCardDrag, 0)
}

function saveCardsOrder() {
  let cardsWithConfig = applyUserConfig(cards.value, dashboard.value)

  let payload = cardsWithConfig.map(originalCard => {
    let index = findIndex(mutableCards.value, ['uriKey', originalCard.uriKey])

    return {
      key: originalCard.uriKey,
      enabled: originalCard.enabled,
      order: index === -1 ? originalCard.order : index + 1,
    }
  })

  Innoclapps.request()
    .put(`/dashboards/${dashboard.value.id}`, {
      cards: payload,
    })
    .then(({ data }) => {
      setActiveDashboard(data)
      store.commit('users/UPDATE_DASHBOARD', data)
    })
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
