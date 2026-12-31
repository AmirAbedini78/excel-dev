<template>
  <MainLayout>
    <div class="mx-auto max-w-6xl" dir="rtl">
      <ICard class="mb-6">
        <ICardBody>
          <h1 class="mb-2 text-xl font-semibold">نگاشت هویت</h1>
          <p class="mb-4 text-sm text-neutral-600">
            هر ردیف کاربر ErpSmart را به بازیگر ریشه، فضای کاری و شرکت وصل می‌کند.
            جداول کاربر ادغام نمی‌شوند و شرکت پیش‌فرض انتخاب نمی‌شود.
          </p>

          <p v-if="forbidden" class="text-sm text-danger-600">برای مدیریت نگاشت هویت مجوز مدیر لازم است.</p>
          <p v-else-if="error" class="mb-4 text-sm text-danger-600">{{ error }}</p>
          <p v-else-if="loading">در حال خواندن نگاشت…</p>

          <form v-if="!forbidden && !loading && !loadFailed" class="mb-6 grid gap-3 sm:grid-cols-2" @submit.prevent="createMapping">
            <label class="flex flex-col gap-1 text-sm">
              <span>کاربر ErpSmart</span>
              <select v-model="form.erpsmart_user_id" class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-600 dark:bg-neutral-900">
                <option value="">انتخاب کاربر ErpSmart</option>
                <option v-for="user in erpsmartUsers" :key="user.id" :value="String(user.id)">
                  {{ user.name }} — {{ user.email }}
                </option>
              </select>
            </label>
            <label class="flex flex-col gap-1 text-sm">
              <span>بازیگر ریشه</span>
              <select v-model="form.excel_user_id" class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-600 dark:bg-neutral-900">
                <option value="">انتخاب بازیگر ریشه</option>
                <option v-for="user in activeExcelUsers" :key="user.id" :value="String(user.id)">
                  {{ user.name }} — {{ user.email }}
                </option>
              </select>
            </label>
            <label class="flex flex-col gap-1 text-sm">
              <span>فضای کاری</span>
              <select v-model="form.workspace_id" class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-600 dark:bg-neutral-900" @change="form.company_id = ''">
                <option value="">انتخاب فضای کاری</option>
                <option v-for="workspace in activeWorkspaces" :key="workspace.id" :value="String(workspace.id)">
                  {{ workspace.name }}
                </option>
              </select>
            </label>
            <label class="flex flex-col gap-1 text-sm">
              <span>شرکت</span>
              <select v-model="form.company_id" class="rounded-md border border-neutral-300 bg-white px-3 py-2 dark:border-neutral-600 dark:bg-neutral-900" :disabled="!form.workspace_id">
                <option value="">انتخاب شرکت</option>
                <option v-for="company in companiesForWorkspace" :key="company.id" :value="String(company.id)">
                  {{ company.name }}
                </option>
              </select>
            </label>
            <div class="sm:col-span-2">
              <IButton type="submit" variant="primary" text="ثبت نگاشت" :disabled="saving" />
            </div>
          </form>

          <p v-if="!forbidden && !loading && !loadFailed && empty" class="text-sm text-neutral-500">{{ emptyMessage }}</p>
          <div v-else-if="!forbidden && !loading && !loadFailed && bindings.length" class="overflow-x-auto">
            <table class="w-full text-sm">
              <thead>
                <tr>
                  <th class="border-b border-neutral-200 px-2 py-2 text-start font-medium">کاربر ErpSmart</th>
                  <th class="border-b border-neutral-200 px-2 py-2 text-start font-medium">بازیگر ریشه</th>
                  <th class="border-b border-neutral-200 px-2 py-2 text-start font-medium">فضای کاری</th>
                  <th class="border-b border-neutral-200 px-2 py-2 text-start font-medium">شرکت</th>
                  <th class="border-b border-neutral-200 px-2 py-2 text-start font-medium">وضعیت</th>
                  <th class="border-b border-neutral-200 px-2 py-2 text-start font-medium"></th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="row in bindings" :key="row.id">
                  <td class="border-b border-neutral-100 px-2 py-2">{{ erpsmartLabel(row.erpsmart_user_id) }}</td>
                  <td class="border-b border-neutral-100 px-2 py-2">{{ row.excel_name || row.excel_email || row.excel_user_id }}</td>
                  <td class="border-b border-neutral-100 px-2 py-2">{{ row.workspace_name || row.workspace_id }}</td>
                  <td class="border-b border-neutral-100 px-2 py-2">{{ row.company_name || row.company_id }}</td>
                  <td class="border-b border-neutral-100 px-2 py-2">{{ row.binding_status === 'active' ? 'فعال' : 'لغوشده' }}</td>
                  <td class="border-b border-neutral-100 px-2 py-2">
                    <IButton
                      v-if="row.binding_status === 'active'"
                      basic
                      small
                      text="لغو نگاشت"
                      :disabled="saving"
                      @click="revokeMapping(row.id)"
                    />
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </ICardBody>
      </ICard>
    </div>
  </MainLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'

const loading = ref(true)
const saving = ref(false)
const forbidden = ref(false)
const loadFailed = ref(false)
const error = ref('')
const empty = ref(false)
const emptyMessage = ref('هنوز نگاشت هویتی ثبت نشده است.')
const bindings = ref([])
const erpsmartUsers = ref([])
const excelUsers = ref([])
const workspaces = ref([])
const companies = ref([])
const form = reactive({
  erpsmart_user_id: '',
  excel_user_id: '',
  workspace_id: '',
  company_id: '',
})

const activeExcelUsers = computed(() => excelUsers.value.filter(row => String(row.status) === 'active'))
const activeWorkspaces = computed(() => workspaces.value.filter(row => String(row.status) === 'active'))
const companiesForWorkspace = computed(() =>
  companies.value.filter(row => String(row.workspace_id) === String(form.workspace_id) && Number(row.active) === 1)
)

function erpsmartLabel(id) {
  const user = erpsmartUsers.value.find(row => Number(row.id) === Number(id))
  return user ? `${user.name} — ${user.email}` : String(id)
}

function messageFrom(err, fallback) {
  return err?.response?.data?.message || err?.response?.data?.error || fallback
}

async function load() {
  loading.value = true
  error.value = ''
  forbidden.value = false
  loadFailed.value = false
  try {
    const { data } = await Innoclapps.request('/aibridge/mapping')
    bindings.value = Array.isArray(data.bindings) ? data.bindings : []
    erpsmartUsers.value = Array.isArray(data.erpsmart_users) ? data.erpsmart_users : []
    excelUsers.value = Array.isArray(data.catalog?.excel_users) ? data.catalog.excel_users : []
    workspaces.value = Array.isArray(data.catalog?.workspaces) ? data.catalog.workspaces : []
    companies.value = Array.isArray(data.catalog?.companies) ? data.catalog.companies : []
    empty.value = Boolean(data.empty) || bindings.value.length === 0
    emptyMessage.value = data.empty_message || 'هنوز نگاشت هویتی ثبت نشده است.'
  } catch (err) {
    if (err?.response?.status === 403) {
      forbidden.value = true
      return
    }
    loadFailed.value = true
    error.value = messageFrom(err, 'خواندن نگاشت هویت ناموفق بود.')
  } finally {
    loading.value = false
  }
}

async function createMapping() {
  error.value = ''
  if (!form.erpsmart_user_id || !form.excel_user_id || !form.workspace_id || !form.company_id) {
    error.value = 'کاربر ErpSmart، بازیگر ریشه، فضای کاری و شرکت را صریح انتخاب کنید. شرکت پیش‌فرض انتخاب نمی‌شود.'
    return
  }
  saving.value = true
  try {
    await Innoclapps.request().post('/aibridge/mapping', {
      erpsmart_user_id: Number(form.erpsmart_user_id),
      excel_user_id: Number(form.excel_user_id),
      workspace_id: Number(form.workspace_id),
      company_id: Number(form.company_id),
    })
    form.erpsmart_user_id = ''
    form.excel_user_id = ''
    form.workspace_id = ''
    form.company_id = ''
    await load()
  } catch (err) {
    error.value = messageFrom(err, 'ثبت نگاشت ناموفق بود.')
  } finally {
    saving.value = false
  }
}

async function revokeMapping(id) {
  error.value = ''
  saving.value = true
  try {
    await Innoclapps.request().post(`/aibridge/mapping/${id}/revoke`)
    await load()
  } catch (err) {
    error.value = messageFrom(err, 'لغو نگاشت ناموفق بود.')
  } finally {
    saving.value = false
  }
}

onMounted(load)
</script>
