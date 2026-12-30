<template>
  <MainLayout>
    <ShellCompanyBar @ready="onScopeReady" />

    <div class="mx-auto max-w-7xl">
      <h1 class="mb-4 text-xl font-semibold">{{ title }}</h1>
      <IAlert v-if="error" variant="danger" class="mb-4">
        <IAlertBody>{{ error }}</IAlertBody>
      </IAlert>
      <p v-if="loading && !data" class="text-sm">در حال خواندن…</p>

      <template v-if="data">
        <!-- Calendar -->
        <ICard v-if="page === 'calendar'">
          <ICardBody>
            <div class="mb-4 flex items-center justify-between">
              <IButton basic text="ماه قبل" @click="shiftMonth(-1)" />
              <h2 class="text-lg font-semibold">{{ faTitle(data.title) }}</h2>
              <IButton basic text="ماه بعد" @click="shiftMonth(1)" />
            </div>
            <div class="grid grid-cols-7 gap-1 text-sm">
              <div v-for="d in weekdays" :key="d" class="py-1 text-center font-medium text-neutral-500">{{ d }}</div>
              <div v-for="n in data.offset" :key="`o${n}`" />
              <div
                v-for="day in data.days"
                :key="day.date"
                class="min-h-20 rounded-md border p-1"
                :class="day.today ? 'border-primary-500 bg-primary-50 dark:bg-primary-900/30' : 'border-neutral-200 dark:border-neutral-700'"
              >
                <div class="text-xs font-semibold">{{ fa(day.day) }}</div>
                <RouterLink
                  v-for="ev in day.events"
                  :key="`${ev.source}${ev.id}`"
                  :to="`/${ev.source === 'daily' ? 'daily-plans' : 'monthly-plans'}/${ev.id}`"
                  class="mt-1 block truncate rounded px-1 text-xs"
                  :class="ev.source === 'daily' ? 'bg-info-100 text-info-800' : 'bg-warning-100 text-warning-800'"
                  :title="`${ev.title} — ${ev.status || ''}`"
                >
                  {{ ev.title }}
                </RouterLink>
              </div>
            </div>
            <div class="mt-4 flex gap-4 text-sm">
              <ILink to="/daily-plans" text="برنامه روزانه" />
              <ILink to="/monthly-plans" text="برنامه ماهانه" />
            </div>
          </ICardBody>
        </ICard>

        <!-- Kanban -->
        <div v-else-if="page === 'kanban'" class="flex gap-3 overflow-x-auto pb-4">
          <section
            v-for="col in data.columns"
            :key="col.status"
            class="w-64 shrink-0 rounded-lg bg-neutral-100 p-2 dark:bg-neutral-800"
            @dragover.prevent
            @drop.prevent="drop(col.status)"
          >
            <h2 class="mb-2 px-1 text-sm font-semibold">{{ col.status }} ({{ fa(col.cards.length) }})</h2>
            <article
              v-for="card in col.cards"
              :key="card.id"
              :draggable="data.can"
              class="mb-2 rounded-md border border-neutral-200 bg-white p-2 text-sm dark:border-neutral-700 dark:bg-neutral-900"
              @dragstart="dragging = card"
            >
              <ILink :to="`/monthly-plans/${card.id}`" :text="card.work_type || '—'" />
              <p class="text-xs text-neutral-500">{{ [card.month_name, card.season, displayPlanDate(card.deadline)].filter(Boolean).join(' · ') }}</p>
              <select
                v-if="data.can"
                :value="col.status"
                aria-label="وضعیت"
                class="mt-2 w-full rounded border border-neutral-300 bg-transparent px-1 py-1 text-xs"
                :disabled="busy"
                @change="act('move', { id: card.id, status: $event.target.value })"
              >
                <option v-if="!data.statuses.includes(col.status)" :value="col.status">{{ col.status }}</option>
                <option v-for="s in data.statuses" :key="s" :value="s">{{ s }}</option>
              </select>
            </article>
          </section>
        </div>

        <!-- Choices -->
        <div v-else-if="page === 'choices'" class="grid gap-4 lg:grid-cols-2">
          <ICard v-for="set in data.sets" :key="set.key">
            <ICardBody>
              <h2 class="font-semibold">{{ set.title }}</h2>
              <p class="mb-3 text-sm text-neutral-500">{{ set.description }}</p>
              <ul v-if="set.values.length" class="mb-3 divide-y divide-neutral-200 dark:divide-neutral-700">
                <li v-for="v in set.values" :key="v.id" class="flex items-center justify-between gap-2 py-1 text-sm">
                  <span :class="{ 'line-through opacity-50': !v.active }">{{ v.value }}</span>
                  <span class="flex gap-1">
                    <IButton basic small text="↑" aria-label="بالا" :disabled="busy" @click="act('up', { id: v.id })" />
                    <IButton basic small text="↓" aria-label="پایین" :disabled="busy" @click="act('down', { id: v.id })" />
                    <IButton basic small :text="v.active ? 'غیرفعال' : 'فعال'" :disabled="busy" @click="act('toggle', { id: v.id, active: !v.active })" />
                  </span>
                </li>
              </ul>
              <p v-else class="mb-3 text-sm">پیش‌فرض: {{ set.defaults.join('، ') }}</p>
              <form class="flex flex-wrap gap-2" @submit.prevent="addChoice(set.key)">
                <input v-model="drafts[set.key]" :class="inputClass" class="flex-1" placeholder="مقدار جدید" aria-label="مقدار جدید" />
                <IButton type="submit" variant="primary" text="افزودن" :disabled="busy || !drafts[set.key]" />
                <IButton basic text="بازگردانی پیش‌فرض" :disabled="busy" @click="act('restore', { set_key: set.key })" />
              </form>
            </ICardBody>
          </ICard>
        </div>

        <!-- Shares -->
        <div v-else-if="page === 'shares'" class="space-y-4">
          <ICard>
            <ICardBody>
              <h2 class="mb-2 font-semibold">کد اشتراک این فضای کاری</h2>
              <code v-if="data.code" dir="ltr">{{ data.code }}</code>
              <IButton v-else-if="data.can" basic text="ساخت کد اشتراک" :disabled="busy" @click="act('code')" />
              <p v-else class="text-sm">کدی ساخته نشده است.</p>
            </ICardBody>
          </ICard>
          <ICard v-if="data.can">
            <ICardBody>
              <h2 class="mb-3 font-semibold">اشتراک شرکت فعال</h2>
              <form class="space-y-3" @submit.prevent="act('create', share)">
                <select v-if="data.targets.length" v-model="share.target" :class="inputClass" aria-label="فضای کاری مقصد">
                  <option :value="0">با کد اشتراک</option>
                  <option v-for="t in data.targets" :key="t.id" :value="t.id">{{ t.name }}</option>
                </select>
                <input v-if="!share.target" v-model="share.code" :class="inputClass" dir="ltr" placeholder="کد اشتراک مقصد" aria-label="کد اشتراک مقصد" />
                <div class="flex gap-4 text-sm">
                  <label><input v-model="share.daily" type="checkbox" /> برنامه روزانه</label>
                  <label><input v-model="share.monthly" type="checkbox" /> برنامه ماهانه</label>
                  <label><input v-model="share.phonebook" type="checkbox" /> دفترچه تلفن</label>
                </div>
                <IButton type="submit" variant="primary" text="اشتراک‌گذاری" :disabled="busy" />
              </form>
            </ICardBody>
          </ICard>
          <ICard>
            <ICardBody>
              <h2 class="mb-2 font-semibold">اشتراک‌های ارسالی</h2>
              <p v-if="!data.outgoing.length" class="text-sm text-neutral-500">اشتراکی ثبت نشده است.</p>
              <div v-for="s in data.outgoing" :key="s.id" class="flex items-center justify-between border-b border-neutral-200 py-2 text-sm">
                <span>{{ s.target }} — {{ shareKinds(s) }}</span>
                <IButton v-if="data.can" basic small confirmable confirm-text="مطمئن هستید؟" text="لغو" @click="act('revoke', { id: s.id })" />
              </div>
            </ICardBody>
          </ICard>
          <ICard>
            <ICardBody>
              <h2 class="mb-2 font-semibold">اشتراک‌های دریافتی</h2>
              <p v-if="!data.incoming.length" class="text-sm text-neutral-500">اشتراکی دریافت نشده است.</p>
              <div v-for="s in data.incoming" :key="s.id" class="mb-3 text-sm">
                <div class="flex items-center justify-between">
                  <strong>{{ s.source }} / {{ s.company }}</strong>
                  <IButton v-if="data.can" basic small confirmable confirm-text="مطمئن هستید؟" text="توقف دریافت" @click="act('reject', { id: s.id })" />
                </div>
                <ul class="list-inside list-disc">
                  <li v-for="(r, i) in [...s.daily, ...s.monthly]" :key="i">{{ displayPlanDate(r.date) }} — {{ r.title }} ({{ r.status }})</li>
                </ul>
                <p v-if="s.phonebook">مخاطبان دفترچه تلفن: {{ fa(s.phonebook) }}</p>
              </div>
            </ICardBody>
          </ICard>
        </div>

        <!-- Performance -->
        <ICard v-else-if="page === 'performance'">
          <ICardBody>
            <dl class="mb-4 grid gap-3 sm:grid-cols-3">
              <div v-for="[label, value] in performanceRows" :key="label">
                <dt class="text-sm text-neutral-500">{{ label }}</dt>
                <dd class="font-medium">{{ value ?? '—' }}</dd>
              </div>
            </dl>
            <div class="flex gap-2">
              <IButton variant="primary" text="گرم‌کردن کش" :disabled="busy" @click="act('warm')" />
              <IButton basic confirmable confirm-text="مطمئن هستید؟" text="پاک‌کردن کش" :disabled="busy" @click="act('clear')" />
            </div>
          </ICardBody>
        </ICard>

        <!-- Modules -->
        <div v-else-if="page === 'modules'" class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
          <ICard v-for="m in data.modules" :key="m.key">
            <ICardBody>
              <div class="flex items-start justify-between gap-2">
                <h2 class="font-semibold">{{ m.title }}</h2>
                <span class="shrink-0 text-xs" :class="m.enabled ? 'text-success-600' : 'text-neutral-500'">
                  {{ m.enabled ? 'فعال' : m.implemented ? 'غیرفعال' : 'برنامه‌ریزی‌شده' }}
                </span>
              </div>
              <p class="my-2 text-sm text-neutral-500">{{ m.description }}</p>
              <p v-if="m.depends.length" class="mb-2 text-xs">وابسته به: {{ m.depends.map(moduleTitle).join('، ') }}</p>
              <IButton
                v-if="data.can && m.implemented && !m.locked"
                small
                :variant="m.enabled_raw ? 'secondary' : 'primary'"
                :text="m.enabled_raw ? 'غیرفعال‌سازی' : 'فعال‌سازی'"
                :disabled="busy"
                @click="act('toggle', { key: m.key, enabled: !m.enabled_raw })"
              />
            </ICardBody>
          </ICard>
        </div>

        <!-- Profile -->
        <ICard v-else-if="page === 'profile'">
          <ICardBody>
            <form class="max-w-md space-y-3" @submit.prevent="act('save', profile)">
              <label class="block text-sm">
                پروفایل
                <select v-model="profile.profile_code" :class="inputClass" class="mt-1 w-full" :disabled="!data.can">
                  <option v-for="(label, code) in data.profiles" :key="code" :value="code">{{ label }}</option>
                </select>
              </label>
              <label class="block text-sm">
                واحد نمایش
                <select v-model="profile.display_currency" :class="inputClass" class="mt-1 w-full" :disabled="!data.can">
                  <option value="IRR">ریال</option>
                  <option value="TOMAN">تومان</option>
                </select>
              </label>
              <p class="text-sm text-neutral-500">ارز عملیاتی دفترکل ریال است. تومان فقط برای نمایش است.</p>
              <IButton v-if="data.can" type="submit" variant="primary" text="ذخیره" :disabled="busy" />
            </form>
          </ICardBody>
        </ICard>

        <!-- Enterprise hub -->
        <div v-else-if="page === 'enterprise'">
          <p v-if="!data.groups.length" class="text-sm">به هیچ ماژول سازمانی دسترسی ندارید.</p>
          <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <ICard v-for="g in data.groups" :key="g.key">
              <ICardBody>
                <div class="mb-2 flex items-center justify-between">
                  <h2 class="font-semibold">{{ g.title }}</h2>
                  <span class="text-xs" :class="g.enabled ? 'text-success-600' : 'text-neutral-500'">{{ g.enabled ? 'فعال' : 'غیرفعال' }}</span>
                </div>
                <ul class="space-y-1 text-sm">
                  <li v-for="item in g.items" :key="item.path">
                    <ILink :to="item.path" :text="item.label" />
                  </li>
                </ul>
              </ICardBody>
            </ICard>
          </div>
        </div>
      </template>
    </div>
  </MainLayout>
</template>

<script setup>
import { computed, reactive, ref } from 'vue'

import ShellCompanyBar from '@/AiBridge/components/ShellCompanyBar.vue'
import { displayDate, faDigits } from '@/Core/utils/jalali'

const props = defineProps({
  page: { type: String, required: true },
  title: { type: String, required: true },
})

const inputClass = 'rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-600 dark:bg-neutral-900'
const weekdays = ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه']

const data = ref(null)
const loading = ref(false)
const busy = ref(false)
const error = ref('')
const month = ref({})
const dragging = ref(null)
const drafts = reactive({})
const share = reactive({ code: '', target: 0, daily: true, monthly: true, phonebook: false })
const profile = reactive({ profile_code: 'hybrid', display_currency: 'IRR' })

const fa = n => Number(n || 0).toLocaleString('fa-IR')
const faTitle = title => faDigits(title || '')
const displayPlanDate = value => displayDate(value) || value || ''

const performanceRows = computed(() => {
  const d = data.value || {}
  return [
    ['نوع کش', d.backend],
    ['تعداد ورودی', fa(d.entries)],
    ['حجم (بایت)', fa(d.bytes)],
    ['منقضی', fa(d.expired)],
    ['نسخه ساختار', d.schema],
    ['OPcache', d.opcache ? 'فعال' : 'غیرفعال'],
    ['PHP', d.php],
  ]
})

function messageOf(err) {
  const body = err?.response?.data
  return (body?.errors && Object.values(body.errors).flat()[0]) || body?.message || 'درخواست ناموفق بود.'
}

async function load() {
  loading.value = true
  try {
    const response = await Innoclapps.request(`/aibridge/workbench/${props.page}`, { params: month.value })
    data.value = response.data
    if (props.page === 'profile') {
      profile.profile_code = response.data.profile.profile_code
      profile.display_currency = response.data.profile.display_currency
    }
  } catch (err) {
    data.value = null
    error.value = messageOf(err)
  } finally {
    loading.value = false
  }
}

async function act(action, payload = {}) {
  busy.value = true
  error.value = ''
  try {
    await Innoclapps.request().post(`/aibridge/workbench/${props.page}/${action}`, { ...payload })
    Innoclapps.success('انجام شد.')
    await load()
    return true
  } catch (err) {
    error.value = messageOf(err)
    return false
  } finally {
    busy.value = false
  }
}

function shiftMonth(delta) {
  let year = data.value.year
  let m = data.value.month + delta
  if (m < 1) [year, m] = [year - 1, 12]
  if (m > 12) [year, m] = [year + 1, 1]
  month.value = { year, month: m }
  load()
}

function drop(status) {
  const card = dragging.value
  dragging.value = null
  if (card && data.value.can && card.status !== status && data.value.statuses.includes(status)) {
    act('move', { id: card.id, status })
  }
}

async function addChoice(key) {
  if (await act('add', { set_key: key, value: drafts[key] })) drafts[key] = ''
}

function shareKinds(s) {
  return [s.daily && 'روزانه', s.monthly && 'ماهانه', s.phonebook && 'دفترچه تلفن'].filter(Boolean).join('، ')
}

function moduleTitle(key) {
  return data.value.modules.find(m => m.key === key)?.title || key
}

function onScopeReady(ready) {
  data.value = null
  error.value = ''
  if (ready) load()
}
</script>
