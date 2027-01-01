<template>
  <MainLayout>
    <div class="mx-auto max-w-6xl px-2" dir="rtl">
      <ICard class="mb-6">
        <ICardBody>
          <h1 class="mb-2 text-xl font-semibold">دسترسی اعضای محیط کاری</h1>
          <p class="mb-4 text-sm text-neutral-600">
            این صفحه اعضای فضای کاری ریشه را مدیریت می‌کند، نه کاربران CRM ErpSmart.
            جداول کاربر ادغام نمی‌شوند و نگاشت هویت جدا می‌ماند.
          </p>

          <p v-if="forbidden" class="text-sm text-danger-600">برای مدیریت دسترسی اعضای محیط کاری مجوز مدیر لازم است.</p>
          <p v-else-if="unmapped" class="text-sm text-danger-600">{{ unmappedMessage }}</p>
          <p v-else-if="error" class="mb-4 text-sm text-danger-600">{{ error }}</p>
          <p v-else-if="loading">در حال خواندن اعضای محیط کاری…</p>
          <p v-if="notice" class="mb-4 text-sm text-success-600">{{ notice }}</p>

          <div v-if="!forbidden && !unmapped && !loading && !loadFailed">
            <p class="mb-3 text-sm">
              محیط کاری: <strong>{{ workspace.name || '—' }}</strong>
              <span v-if="workspace.is_main" class="mr-2 text-danger-600">{{ mainLockedMessage }}</span>
            </p>

            <form
              v-if="canManage && !workspace.is_main"
              class="mb-6 grid gap-3 sm:grid-cols-2"
              @submit.prevent="addMember"
            >
              <label class="flex flex-col gap-1 text-sm">
                <span>نام</span>
                <input v-model="invite.name" class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-600 dark:bg-neutral-900" required>
              </label>
              <label class="flex flex-col gap-1 text-sm">
                <span>ایمیل</span>
                <input v-model="invite.email" type="email" dir="ltr" class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-600 dark:bg-neutral-900" required>
              </label>
              <label class="flex flex-col gap-1 text-sm">
                <span>رمز اولیه برای کاربر جدید</span>
                <input v-model="invite.password" type="password" minlength="8" class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-600 dark:bg-neutral-900">
              </label>
              <label class="flex flex-col gap-1 text-sm">
                <span>نقش</span>
                <select v-model="invite.role_id" class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-600 dark:bg-neutral-900">
                  <option value="">انتخاب نقش</option>
                  <option v-for="role in roles" :key="role.id" :value="String(role.id)">{{ role.name }}</option>
                </select>
              </label>
              <div class="sm:col-span-2">
                <IButton type="submit" variant="primary" text="افزودن/دعوت کاربر" :disabled="saving" />
              </div>
            </form>

            <p v-if="empty" class="text-sm text-neutral-500">{{ emptyMessage }}</p>
            <div v-else class="mb-6 overflow-x-auto">
              <table class="w-full min-w-[20rem] text-sm">
                <thead>
                  <tr>
                    <th class="border-b border-neutral-200 px-2 py-2 text-start font-medium">نام</th>
                    <th class="border-b border-neutral-200 px-2 py-2 text-start font-medium">ایمیل</th>
                    <th class="border-b border-neutral-200 px-2 py-2 text-start font-medium">نقش</th>
                    <th class="border-b border-neutral-200 px-2 py-2 text-start font-medium">وضعیت</th>
                    <th class="border-b border-neutral-200 px-2 py-2 text-start font-medium">عضویت</th>
                    <th class="border-b border-neutral-200 px-2 py-2 text-start font-medium">عملیات</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="row in members" :key="row.id">
                    <td class="border-b border-neutral-100 px-2 py-2">{{ row.name }}</td>
                    <td class="border-b border-neutral-100 px-2 py-2" dir="ltr">{{ row.email }}</td>
                    <td class="border-b border-neutral-100 px-2 py-2">{{ row.role_name || '—' }}</td>
                    <td class="border-b border-neutral-100 px-2 py-2">{{ statusLabel(row.status) }}</td>
                    <td class="border-b border-neutral-100 px-2 py-2">{{ joinedAtDisplay(row) }}</td>
                    <td class="border-b border-neutral-100 px-2 py-2">
                      <div v-if="canManage" class="flex flex-col gap-2 sm:flex-row">
                        <select
                          v-model="roleDraft[row.id]"
                          class="rounded-md border border-neutral-300 bg-white px-2 py-1 dark:border-neutral-600 dark:bg-neutral-900"
                          :disabled="workspace.is_main && !row.is_self"
                        >
                          <option v-for="role in roles" :key="role.id" :value="String(role.id)">{{ role.name }}</option>
                        </select>
                        <IButton
                          basic
                          small
                          text="ذخیره"
                          :disabled="saving || (workspace.is_main && !row.is_self)"
                          @click="updateMember(row)"
                        />
                        <IButton
                          basic
                          small
                          text="حذف عضویت"
                          :disabled="saving || workspace.is_main || row.is_self"
                          @click="removeMember(row)"
                        />
                      </div>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <section v-if="canManage" class="mt-4">
              <h2 class="mb-2 text-lg font-semibold">نقش و مجوز</h2>
              <form class="mb-4 grid gap-3 sm:grid-cols-2" @submit.prevent="createRole">
                <label class="flex flex-col gap-1 text-sm">
                  <span>نام نقش</span>
                  <input v-model="newRole.name" class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-600 dark:bg-neutral-900" required>
                </label>
                <label class="flex flex-col gap-1 text-sm">
                  <span>کلید نقش</span>
                  <input v-model="newRole.role_key" dir="ltr" class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-600 dark:bg-neutral-900" required>
                </label>
                <div class="sm:col-span-2">
                  <IButton type="submit" variant="primary" text="ساخت نقش سفارشی" :disabled="saving" />
                </div>
              </form>

              <article v-for="role in roles" :key="role.id" class="mb-4 rounded-md border border-neutral-200 p-3 dark:border-neutral-700">
                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                  <h3 class="font-medium">{{ role.name }} <small v-if="role.is_system">سیستمی</small></h3>
                  <IButton small variant="primary" text="ذخیره دسترسی‌ها" :disabled="saving" @click="saveRole(role)" />
                </div>
                <div class="grid gap-1 sm:grid-cols-2">
                  <template v-for="group in permissionGroups" :key="role.id + '-' + group">
                    <div class="sm:col-span-2 mt-2 text-xs font-semibold text-neutral-500">{{ group }}</div>
                    <label
                      v-for="perm in permissionsByGroup[group]"
                      :key="role.id + '-' + perm.permission_key"
                      class="flex items-start gap-2 text-sm"
                    >
                      <input
                        type="checkbox"
                        :checked="roleHas(role, perm.permission_key)"
                        :disabled="role.role_key === 'owner'"
                        @change="togglePerm(role, perm.permission_key, $event.target.checked)"
                      >
                      <span>{{ perm.title }}</span>
                    </label>
                  </template>
                </div>
              </article>
            </section>
          </div>
        </ICardBody>
      </ICard>
    </div>
  </MainLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { faDigits } from '@/Core/utils/jalali'

const loading = ref(true)
const saving = ref(false)
const forbidden = ref(false)
const unmapped = ref(false)
const loadFailed = ref(false)
const error = ref('')
const notice = ref('')
const empty = ref(false)
const emptyMessage = ref('هنوز عضوی در این محیط کاری ثبت نشده است.')
const unmappedMessage = ref('برای دیدن اعضای محیط کاری باید به یک فضای کاری و شرکت نگاشت‌شده وصل باشید. فضای کاری پیش‌فرض انتخاب نمی‌شود.')
const mainLockedMessage = ref('')
const workspace = ref({})
const members = ref([])
const roles = ref([])
const permissions = ref([])
const canManage = ref(false)
const scope = reactive({ workspace_id: 0, company_id: 0 })
const invite = reactive({ name: '', email: '', password: '', role_id: '' })
const newRole = reactive({ name: '', role_key: '' })
const roleDraft = reactive({})
const permDraft = reactive({})

const permissionGroups = computed(() => [...new Set(permissions.value.map(row => row.group_key))])
const permissionsByGroup = computed(() => {
  const out = {}
  for (const perm of permissions.value) {
    if (!out[perm.group_key]) out[perm.group_key] = []
    out[perm.group_key].push(perm)
  }
  return out
})

function statusLabel(status) {
  if (status === 'active') return 'فعال'
  if (status === 'removed') return 'حذف‌شده'
  return status || '—'
}

function joinedAtDisplay(row) {
  const jalali = row?.joined_at_jalali
  if (!jalali) return '—'
  return faDigits(jalali)
}

function messageFrom(err, fallback) {
  return err?.response?.data?.message || err?.response?.data?.error || fallback
}

function applyPayload(data) {
  workspace.value = data.workspace || {}
  members.value = Array.isArray(data.members) ? data.members : []
  roles.value = Array.isArray(data.roles) ? data.roles : []
  permissions.value = Array.isArray(data.permissions) ? data.permissions : []
  canManage.value = Boolean(data.actor?.can_manage)
  empty.value = Boolean(data.empty) || members.value.length === 0
  emptyMessage.value = data.empty_message || 'هنوز عضوی در این محیط کاری ثبت نشده است.'
  mainLockedMessage.value = data.main_locked_message || ''
  for (const row of members.value) {
    roleDraft[row.id] = String(row.role_id || '')
  }
  for (const role of roles.value) {
    permDraft[role.id] = Array.isArray(role.permissions) ? [...role.permissions] : []
  }
}

function roleHas(role, key) {
  return (permDraft[role.id] || []).includes(key)
}

function togglePerm(role, key, checked) {
  const current = new Set(permDraft[role.id] || [])
  if (checked) current.add(key)
  else current.delete(key)
  permDraft[role.id] = [...current]
}

function scoped(extra = {}) {
  return {
    workspace_id: scope.workspace_id,
    company_id: scope.company_id,
    ...extra,
  }
}

async function load() {
  loading.value = true
  error.value = ''
  notice.value = ''
  forbidden.value = false
  unmapped.value = false
  loadFailed.value = false
  try {
    const { data: scopeData } = await Innoclapps.request('/aibridge/scope')
    scope.workspace_id = Number(scopeData.workspace_id || 0)
    scope.company_id = Number(scopeData.company_id || 0)
    if (scope.workspace_id < 1 || scope.company_id < 1) {
      unmapped.value = true
      return
    }
    const { data } = await Innoclapps.request('/aibridge/workspace-access', {
      params: scoped(),
    })
    applyPayload(data)
  } catch (err) {
    if (err?.response?.status === 403) {
      const code = err?.response?.data?.error
      if (code === 'scope_unmapped' || code === 'scope_required' || code === 'membership_revoked') {
        unmapped.value = true
        unmappedMessage.value = messageFrom(err, unmappedMessage.value)
        return
      }
      forbidden.value = true
      return
    }
    if (err?.response?.status === 422 && ['scope_required', 'scope_unmapped'].includes(err?.response?.data?.error)) {
      unmapped.value = true
      unmappedMessage.value = messageFrom(err, unmappedMessage.value)
      return
    }
    loadFailed.value = true
    error.value = messageFrom(err, 'خواندن دسترسی اعضای محیط کاری ناموفق بود.')
  } finally {
    loading.value = false
  }
}

async function addMember() {
  error.value = ''
  notice.value = ''
  saving.value = true
  try {
    const { data } = await Innoclapps.request().post('/aibridge/workspace-access/members', scoped({
      name: invite.name,
      email: invite.email,
      password: invite.password,
      role_id: Number(invite.role_id),
    }))
    invite.name = ''
    invite.email = ''
    invite.password = ''
    invite.role_id = ''
    applyPayload(data)
    notice.value = data.message || 'کاربر اضافه شد.'
  } catch (err) {
    error.value = messageFrom(err, 'افزودن کاربر ناموفق بود.')
  } finally {
    saving.value = false
  }
}

async function updateMember(row) {
  error.value = ''
  notice.value = ''
  saving.value = true
  try {
    const { data } = await Innoclapps.request().post(`/aibridge/workspace-access/members/${row.id}`, scoped({
      role_id: Number(roleDraft[row.id]),
    }))
    applyPayload(data)
    notice.value = data.message || 'نقش ذخیره شد.'
  } catch (err) {
    error.value = messageFrom(err, 'تغییر نقش ناموفق بود.')
  } finally {
    saving.value = false
  }
}

async function removeMember(row) {
  error.value = ''
  notice.value = ''
  saving.value = true
  try {
    const { data } = await Innoclapps.request().post(`/aibridge/workspace-access/members/${row.id}/remove`, scoped())
    applyPayload(data)
    notice.value = data.message || 'عضویت حذف شد.'
  } catch (err) {
    error.value = messageFrom(err, 'حذف عضویت ناموفق بود.')
  } finally {
    saving.value = false
  }
}

async function createRole() {
  error.value = ''
  notice.value = ''
  saving.value = true
  try {
    const { data } = await Innoclapps.request().post('/aibridge/workspace-access/roles', scoped({
      name: newRole.name,
      role_key: newRole.role_key,
    }))
    newRole.name = ''
    newRole.role_key = ''
    applyPayload(data)
    notice.value = data.message || 'نقش ساخته شد.'
  } catch (err) {
    error.value = messageFrom(err, 'ساخت نقش ناموفق بود.')
  } finally {
    saving.value = false
  }
}

async function saveRole(role) {
  error.value = ''
  notice.value = ''
  saving.value = true
  try {
    const { data } = await Innoclapps.request().post('/aibridge/workspace-access/roles', scoped({
      role_id: role.id,
      permissions: permDraft[role.id] || [],
    }))
    applyPayload(data)
    notice.value = data.message || 'دسترسی‌های نقش ذخیره شد.'
  } catch (err) {
    error.value = messageFrom(err, 'ذخیره دسترسی نقش ناموفق بود.')
  } finally {
    saving.value = false
  }
}

onMounted(load)
</script>
