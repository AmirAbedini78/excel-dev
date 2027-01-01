<template>
  <MainLayout>
    <ShellCompanyBar @ready="onScopeReady" />

    <ICard class="mb-6">
      <ICardBody>
        <h2 class="mb-3 text-lg font-semibold">نقش‌های copilot</h2>
        <p class="mb-3 text-sm text-neutral-500">
          نقش فقط تجربه گفتگو را عوض می‌کند و مجوز اضافه نمی‌دهد.
          دستیار پیدا و توضیح می‌دهد. تحلیل‌گر یافته‌های قطعی موجود را نشان می‌دهد و عدد تازه نمی‌سازد.
          اپراتور محافظت‌شده همچنان پیشنهاد می‌سازد؛ تأیید در /ai-proposals اجرا نیست.
          ناظر خودمختار بعداً است و فعال نمی‌شود. خانه هوشمند ساخته نشده است.
        </p>
        <p v-if="!scoped" class="text-sm text-neutral-500">{{ roleEmpty }}</p>
        <p v-else-if="roleError" class="text-sm text-danger-600">{{ roleError }}</p>
        <div v-else class="flex flex-wrap gap-2">
          <IButton
            v-for="item in copilotRoles"
            :key="item.id"
            :variant="item.active ? 'primary' : 'white'"
            :disabled="roleBusy || !item.selectable"
            :text="item.selectable ? item.label : (item.label + ' — NEXT')"
            @click="selectCopilotRole(item)"
          />
        </div>
        <p v-if="scoped && !roleError" class="mt-3 text-sm">
          نقش فعلی: {{ currentRoleLabel }}
        </p>
        <p v-if="scoped" class="mt-2 text-sm text-neutral-500">{{ roleNote }}</p>
      </ICardBody>
    </ICard>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:gap-8">
      <ICard class="lg:col-span-3">
        <ICardBody>
          <h2 class="mb-3 text-lg font-semibold">کاتالوگ ابزار</h2>
          <p class="mb-3 text-sm">ابزارهای خواندنی هسته. MCP پیش‌فرض خاموش است و فقط mcp_enabled=1 آن را روشن می‌کند.</p>
          <p v-if="!catalog.length" class="mb-3 text-sm text-neutral-500">ابزار خواندنی در کاتالوگ نیست.</p>
          <div class="flex flex-col gap-2">
            <IButton
              v-for="tool in catalog"
              :key="tool.name"
              basic
              :text="tool.name"
              @click="ask(tool.name)"
            />
          </div>
        </ICardBody>
      </ICard>

      <ICard class="lg:col-span-9">
        <ICardBody>
          <h2 class="mb-3 text-lg font-semibold">دستیار هوشمند</h2>
          <p v-if="connection" class="mb-3 text-sm">
            حالت: {{ connection.configured_mode || connection.engine_mode }}
            <span v-if="connection.resolved_mode && connection.resolved_mode !== (connection.configured_mode || connection.engine_mode)">
              — مؤثر: {{ connection.resolved_mode }}
            </span>
            —
            {{ connection.root_in_process ? 'هسته درون‌فرایندی وصل است' : 'هسته ریشه پیدا نشد' }}
            —
            کارگر: {{ workerStatus }}
            <span v-if="connection.engine?.provider">
              — {{ connection.engine.provider }} / {{ connection.engine.model }}
            </span>
          </p>
          <p class="mb-3 text-sm text-neutral-500">
            گفتگو در صف ai_jobs ثبت می‌شود و موتور ریشه با حالت host_api / remote_worker / auto آن را برمی‌دارد.
            llm_round فقط وقتی درست است که دور مدل واقعی اجرا شده باشد. اگر کلید یا worker نباشد، پیام صادق می‌آید و پاسخ grounded با برچسب fallback است.
            ابزار نوشتنی فقط پیشنهاد می‌سازد. تأیید در /ai-proposals اجرا نیست.
            MCP:
            {{ connection?.mcp_enabled ? 'روشن' : 'خاموش' }}
            — مسیر {{ connection?.mcp_http_path || '/mcp_api.php' }} در حالت خاموش 503 برمی‌گرداند.
          </p>
          <p v-if="!messages.length" class="mb-3 text-sm text-neutral-500">گفتگوی بازی در این صفحه نیست. پیام بفرستید تا کار در صف ساخته شود.</p>
          <div ref="logEl" class="mb-4 max-h-96 space-y-3 overflow-auto">
            <article
              v-for="(line, index) in messages"
              :key="index"
              class="min-w-0 rounded-md bg-neutral-100 p-3 dark:bg-neutral-800"
            >
              <p class="text-xs text-neutral-500">{{ line.role === 'user' ? 'شما' : 'دستیار' }}</p>
              <p class="whitespace-pre-wrap break-words">{{ line.text }}</p>
              <div v-if="line.citations?.length" class="mt-2 space-y-1 text-sm">
                <p class="font-medium">استناد سند (DOCUMENT_EVIDENCE)</p>
                <p v-for="(hit, hitIndex) in line.citations" :key="hitIndex" class="break-words">
                  {{ hit.citation?.label || hit.document_id }} — {{ hit.title }}
                  <span v-if="hit.excerpt">: {{ hit.excerpt }}</span>
                </p>
              </div>
              <p v-if="line.liveFact" class="mt-2 text-sm">
                واقعیت زنده ERP (LIVE_ERP_FACT) جدا از استناد سند است.
              </p>
              <dl v-if="line.observability" class="mt-2 grid gap-1 text-xs text-neutral-600 dark:text-neutral-300 sm:grid-cols-2">
                <div>حالت: {{ line.observability.mode || '—' }}</div>
                <div>مدل: {{ line.observability.model || '—' }}</div>
                <div>ابزارها: {{ (line.observability.tools_used || []).join('، ') || '—' }}</div>
                <div>ریسک: {{ line.observability.risk || '—' }}</div>
                <div>وضعیت پیشنهاد: {{ line.observability.proposal_status || '—' }}</div>
                <div>تأخیر: {{ line.observability.latency_ms != null ? line.observability.latency_ms + 'ms' : '—' }}</div>
                <div class="sm:col-span-2">llm_round: {{ line.observability.llm_round ? 'بله' : 'خیر' }}</div>
                <div v-if="line.observability.trace?.length" class="sm:col-span-2">
                  ردپا:
                  <span v-for="(event, traceIndex) in line.observability.trace" :key="traceIndex">
                    {{ event.stage }} {{ event.message }}
                  </span>
                </div>
              </dl>
            </article>
          </div>
          <form class="flex flex-wrap gap-2" @submit.prevent="send">
            <input
              v-model="draft"
              class="min-w-0 flex-1 rounded-md border border-neutral-300 px-3 py-2 dark:border-neutral-600 dark:bg-neutral-900"
              dir="auto"
              type="text"
              placeholder="مثلاً: تراز آزمایشی، موجودی انبار، فاکتور فروش"
              :disabled="busy"
            />
            <IButton
              type="submit"
              variant="primary"
              :disabled="busy || !draft.trim()"
              text="ارسال"
            />
          </form>
        </ICardBody>
      </ICard>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
      <ICard>
        <ICardBody>
          <h2 class="mb-3 text-lg font-semibold">مهارت‌های دستیار</h2>
          <p class="mb-3 text-sm text-neutral-500">
            {{ skillsNote || 'فهرست مهارت‌های AiCapabilityRegistry با مجوز کاربر نگاشت‌شده فیلتر می‌شود. دیدن مهارت مجوز اضافه نمی‌دهد.' }}
          </p>
          <p v-if="catalogError" class="text-sm text-danger-600">{{ catalogError }}</p>
          <p v-else-if="!skills.length" class="text-sm text-neutral-500">
            {{ skillsEmpty || 'مهارتی با مجوز فعلی شما در کاتالوگ نیست.' }}
          </p>
          <div v-else class="grid gap-3">
            <div v-for="skill in skills" :key="skill.id" class="rounded-md border border-neutral-200 p-3 dark:border-neutral-700">
              <p class="font-medium">{{ skill.title }}</p>
              <p class="text-xs text-neutral-500">{{ skill.category_title }} — {{ skill.risk_label || (skill.risk === 'proposal' ? 'پیشنهاد؛ اجرا نمی‌شود' : 'خواندنی') }}</p>
              <p class="mt-1 text-sm">{{ skill.description }}</p>
            </div>
          </div>
        </ICardBody>
      </ICard>

      <ICard>
        <ICardBody>
          <h2 class="mb-3 text-lg font-semibold">برش اعلام‌شده ابزار خواندنی</h2>
          <p class="mb-3 text-sm">{{ readCut.note || 'برش اعلام‌شده ابزار خواندنی هنوز خوانده نشده است.' }}</p>
          <p v-if="!(readCut.excluded_read_tools || []).length" class="text-sm text-neutral-500">فهرست ابزار خواندنی خارج از allowlist خالی است یا هسته وصل نیست.</p>
          <ul v-else class="space-y-1 text-sm">
            <li v-for="name in readCut.excluded_read_tools" :key="name">
              <code dir="ltr">{{ name }}</code>
            </li>
          </ul>
          <p class="mt-3 text-sm text-neutral-500">ابزار نوشتنی و پیشنهادی روی allowlist خواندن نیست و از این صفحه اجرا نمی‌شود.</p>
        </ICardBody>
      </ICard>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
      <ICard>
        <ICardBody>
          <h2 class="mb-3 text-lg font-semibold">تاریخچه گفتگو</h2>
          <p v-if="!plane.conversations.length" class="text-sm text-neutral-500">گفتگویی برای کاربر نگاشت‌شده نیست.</p>
          <ul v-else class="space-y-2 text-sm">
            <li v-for="row in plane.conversations" :key="row.id">
              <RouterLink :to="'/ai-conversations/' + row.id" class="text-primary-600">
                {{ row.title || ('گفتگو #' + row.id) }}
              </RouterLink>
              — {{ row.status }}
            </li>
          </ul>
        </ICardBody>
      </ICard>

      <ICard>
        <ICardBody>
          <h2 class="mb-3 text-lg font-semibold">پیشرفت کارها</h2>
          <p v-if="!plane.jobs.length" class="text-sm text-neutral-500">{{ plane.jobs_empty_message || 'کاری برای کاربر نگاشت‌شده نیست.' }}</p>
          <ul v-else class="space-y-2 text-sm">
            <li v-for="row in plane.jobs" :key="row.id">
              <RouterLink :to="'/ai-jobs/' + row.id" class="text-primary-600">کار #{{ row.id }}</RouterLink>
              — {{ row.status }} / {{ row.stage }}
              <span v-if="row.created_at_jalali"> — {{ row.created_at_jalali }}</span>
              <span v-if="row.model"> — مدل {{ row.model }}</span>
            </li>
          </ul>
        </ICardBody>
      </ICard>

      <ICard class="lg:col-span-2">
        <ICardBody>
          <h2 class="mb-3 text-lg font-semibold">مسیر معنایی</h2>
          <p class="mb-3 text-sm text-neutral-500">
            lookup و remember از ابزار ریشه است و روی allowlist خواندن چت نیست.
            remember کش داخلی با منبع admin است؛ دور مدل زنده ادعا نمی‌شود و پیشنهاد یا اجرا ساخته نمی‌شود.
            کلید مسیر ۶۴ نویسهٔ hex است. اگر کلید خالی باشد از متن پرسش ساخته می‌شود.
          </p>
          <p class="mb-3 text-sm text-neutral-500">
            نسخه برنامه‌ریز {{ plane.semantic_planner_version || 'adaptive-read-v1' }}
            — قرارداد {{ plane.semantic_contract_version || 'erp-read-v86.1' }}
          </p>
          <form class="grid gap-2 sm:grid-cols-2" @submit.prevent="rememberRoute">
            <input
              v-model="routePrompt"
              class="min-w-0 rounded-md border border-neutral-300 px-3 py-2 dark:border-neutral-600 dark:bg-neutral-900 sm:col-span-2"
              dir="auto"
              type="text"
              placeholder="متن پرسش برای ساخت کلید مسیر"
              :disabled="routeBusy || !scoped"
            />
            <input
              v-model="routeKey"
              class="min-w-0 rounded-md border border-neutral-300 px-3 py-2 dark:border-neutral-600 dark:bg-neutral-900 sm:col-span-2"
              dir="ltr"
              type="text"
              placeholder="route_key اختیاری؛ ۶۴ نویسه hex"
              :disabled="routeBusy || !scoped"
            />
            <select
              v-model="routeIntent"
              class="min-w-0 rounded-md border border-neutral-300 px-3 py-2 dark:border-neutral-600 dark:bg-neutral-900"
              :disabled="routeBusy || !scoped"
            >
              <option value="trial_balance">تراز آزمایشی</option>
              <option value="company_snapshot">خلاصه شرکت</option>
              <option value="sales_total">جمع فروش</option>
              <option value="purchase_total">جمع خرید</option>
              <option value="totals">جمع‌ها</option>
              <option value="recent_sales">فروش اخیر</option>
              <option value="recent_purchases">خرید اخیر</option>
              <option value="party_search">جستجوی طرف‌حساب</option>
              <option value="item_search">جستجوی کالا</option>
            </select>
            <input
              v-if="routeIntent === 'party_search' || routeIntent === 'item_search'"
              v-model="routeQuery"
              class="min-w-0 rounded-md border border-neutral-300 px-3 py-2 dark:border-neutral-600 dark:bg-neutral-900"
              dir="auto"
              type="text"
              placeholder="عبارت جستجو"
              :disabled="routeBusy || !scoped"
            />
            <div class="flex flex-wrap gap-2 sm:col-span-2">
              <IButton type="submit" :disabled="routeBusy || !scoped" text="ثبت مسیر" />
              <IButton type="button" :disabled="routeBusy || !scoped" text="جستجوی مسیر" @click="lookupRoute" />
            </div>
          </form>
          <p v-if="routeError" class="mt-2 text-sm text-danger-600">{{ routeError }}</p>
          <p v-if="routeResult" class="mt-2 break-words text-sm">{{ routeResult }}</p>
          <p v-if="!plane.semantic_routes.length" class="mt-3 text-sm text-neutral-500">
            {{ plane.semantic_routes_empty_message || 'مسیر معنایی ثبت‌شده‌ای برای این فضای کاری نیست.' }}
          </p>
          <ul v-else class="mt-3 space-y-2 text-sm">
            <li v-for="row in plane.semantic_routes" :key="row.id" class="min-w-0 break-words">
              <code dir="ltr">{{ (row.route_key || '').slice(0, 12) }}…</code>
              — {{ row.intent || 'بدون قصد' }} / {{ row.status }} / منبع {{ row.source }}
              <span v-if="row.last_used_at_jalali"> — {{ row.last_used_at_jalali }}</span>
            </li>
          </ul>
        </ICardBody>
      </ICard>

      <ICard>
        <ICardBody>
          <h2 class="mb-3 text-lg font-semibold">ممیزی صف کار</h2>
          <p class="mb-3 text-sm text-neutral-500">
            پس از ثبت کار در صف، ردیف ممیزی ai.job.queued نوشته می‌شود. این فهرست فقط خواندنی است و آرگومان ابزار را نشان نمی‌دهد.
          </p>
          <p v-if="!plane.queue_audit.length" class="text-sm text-neutral-500">
            {{ plane.queue_audit_empty_message || 'ممیزی صف برای کارهای این کاربر ثبت نشده است.' }}
          </p>
          <ul v-else class="space-y-2 text-sm">
            <li v-for="row in plane.queue_audit" :key="row.id">
              کار #{{ row.job_id }} — {{ row.action }}
              <span v-if="row.created_at_jalali"> — {{ row.created_at_jalali }}</span>
              <span v-if="row.summary"> — {{ row.summary }}</span>
            </li>
          </ul>
        </ICardBody>
      </ICard>

      <ICard>
        <ICardBody>
          <h2 class="mb-3 text-lg font-semibold">یافته‌ها و پیشنهادهای هوشمند</h2>
          <p class="mb-3 text-sm text-neutral-500">
            یافته‌ها قطعی و از داده همین شرکت ساخته می‌شوند. مدل یافته جدید اختراع نمی‌کند.
            پیش‌بینی فقط روی ماه جلالی کامل آموزش می‌بیند؛ ماه جاری ناقص نقطه آموزش یا پیش‌بینی کامل نیست.
            تولید یافته پیشنهاد اجرا نمی‌سازد. llm_round تا دور مدل واقعی نادرست می‌ماند.
          </p>
          <p v-if="planeError" class="mb-3 text-sm text-danger-600">{{ planeError }}</p>
          <div class="mb-3 flex flex-wrap gap-2">
            <IButton
              :disabled="findingsBusy || !scoped"
              text="تولید یافته‌های قطعی"
              @click="generateFindings"
            />
          </div>
          <p v-if="scoped && plane.forecast?.jalali_today_display" class="mb-2 break-words text-sm">
            امروز جلالی {{ plane.forecast.jalali_today_display }}
            — ماه {{ plane.forecast.current_jalali_month_display }}
            {{ plane.forecast.current_month_complete ? 'از نظر تقویم به پایان رسیده' : 'ناقص است و ماه کامل حساب نمی‌شود' }}.
            هدف پیش‌بینی ماه کامل {{ plane.forecast.forecast_target_month_display }} بر اساس ماه‌های کامل قبلی است.
          </p>
          <p v-if="!plane.findings.length" class="text-sm text-neutral-500">
            {{ plane.findings_empty_message || 'یافته قطعی فعالی نیست.' }}
          </p>
          <ul v-else class="min-w-0 space-y-3 text-sm">
            <li v-for="row in plane.findings" :key="row.id" class="min-w-0 break-words rounded-md border border-neutral-200 p-3 dark:border-neutral-700">
              <p class="font-medium">شدت: {{ row.severity_label || row.severity }} — {{ row.title }}</p>
              <p class="mt-1 whitespace-pre-wrap break-words">{{ row.body }}</p>
            </li>
          </ul>
          <h3 class="mb-2 mt-4 text-base font-semibold">پیشنهادهای هوشمند</h3>
          <p v-if="!plane.suggestions.length" class="text-sm text-neutral-500">
            {{ plane.suggestions_empty_message || 'پیشنهاد فعالی نیست.' }}
          </p>
          <ul v-else class="min-w-0 space-y-2 text-sm">
            <li v-for="row in plane.suggestions" :key="row.id" class="min-w-0 break-words">
              <p class="font-medium">
                <span v-if="row.severity">شدت: {{ row.severity }} — </span>{{ row.title }}
              </p>
              <p class="break-words">{{ row.body }}</p>
            </li>
          </ul>
        </ICardBody>
      </ICard>

      <ICard>
        <ICardBody>
          <h2 class="mb-3 text-lg font-semibold">بازخورد</h2>
          <p class="mb-3 text-sm text-neutral-500">
            {{ plane.feedback_write_reason || 'نوشتن بازخورد در کد اصلی PHP رابط کاربری نداشت؛ این صفحه فقط می‌خواند.' }}
          </p>
          <p v-if="!plane.feedback.length" class="text-sm text-neutral-500">بازخوردی ثبت نشده است.</p>
          <ul v-else class="space-y-2 text-sm">
            <li v-for="row in plane.feedback" :key="row.id">
              امتیاز {{ row.rating ?? '—' }} — {{ row.feedback_type || 'بدون نوع' }}
              <span v-if="row.comment"> — {{ row.comment }}</span>
              <span v-if="row.created_at_jalali"> — {{ row.created_at_jalali }}</span>
            </li>
          </ul>
        </ICardBody>
      </ICard>

      <ICard class="lg:col-span-2">
        <ICardBody>
          <h2 class="mb-3 text-lg font-semibold">منابع بازیابی</h2>
          <p class="mb-2 text-sm text-neutral-500">
            RAG فقط شواهد سند مالیات، قرارداد و راهنما است. مانده جاری از این فهرست خوانده نمی‌شود.
            استناد DOCUMENT_EVIDENCE از واقعیت زنده ERP جداست.
          </p>
          <p v-if="!plane.rag_sources.length" class="text-sm text-neutral-500">
            {{ plane.rag_empty_message || 'منبع بازیابی برای این شرکت ثبت نشده است.' }}
          </p>
          <ul v-else class="space-y-2 text-sm">
            <li v-for="row in plane.rag_sources" :key="row.id">
              <RouterLink :to="'/ai-rag-sources/' + row.id" class="text-primary-600">{{ row.title }}</RouterLink>
              — {{ row.source_type }} / {{ row.status }}
            </li>
          </ul>
          <form class="mt-4 flex flex-wrap gap-2" @submit.prevent="retrieveDocs">
            <input
              v-model="ragQuery"
              class="min-w-0 flex-1 rounded-md border border-neutral-300 px-3 py-2 dark:border-neutral-600 dark:bg-neutral-900"
              dir="auto"
              type="text"
              placeholder="بازیابی سند: مالیات، قرارداد، راهنما"
              :disabled="ragBusy || !plane.rag_retrieve_allowed"
            />
            <IButton type="submit" :disabled="ragBusy || !ragQuery.trim() || !plane.rag_retrieve_allowed" text="بازیابی سند" />
          </form>
          <p v-if="ragError" class="mt-2 text-sm text-danger-600">{{ ragError }}</p>
          <div v-if="ragResult" class="mt-3 space-y-1 text-sm">
            <p class="font-medium">نتیجه استناد سند</p>
            <p v-if="ragResult.empty">{{ ragResult.empty_message }}</p>
            <p v-for="(hit, index) in ragResult.citations || []" :key="index" class="break-words">
              {{ hit.citation?.label || hit.document_id }} — {{ hit.title }}
              <span v-if="hit.excerpt">: {{ hit.excerpt }}</span>
            </p>
          </div>
        </ICardBody>
      </ICard>
    </div>
  </MainLayout>
</template>

<script setup>
import { computed, nextTick, onMounted, ref } from 'vue'

import ShellCompanyBar from '@/AiBridge/components/ShellCompanyBar.vue'
import { shellErrorMessage } from '@/AiBridge/composables/shellPermission'
import { useShellScope } from '@/AiBridge/composables/useShellScope'

const { loadScope, scopeParams, scopeError } = useShellScope()
const catalog = ref([])
const skills = ref([])
const skillsNote = ref('')
const skillsEmpty = ref('')
const catalogError = ref('')
const readCut = ref({ note: '', excluded_read_tools: [] })
const connection = ref(null)
const messages = ref([])
const draft = ref('')
const busy = ref(false)
const logEl = ref(null)
const scoped = ref(false)
const conversationId = ref(null)
const ragQuery = ref('')
const ragBusy = ref(false)
const ragError = ref('')
const ragResult = ref(null)
const findingsBusy = ref(false)
const planeError = ref('')
const routePrompt = ref('')
const routeKey = ref('')
const routeIntent = ref('trial_balance')
const routeQuery = ref('')
const routeBusy = ref(false)
const routeError = ref('')
const copilotRoles = ref([])
const currentRole = ref('assistant')
const roleBusy = ref(false)
const roleError = ref('')
const roleNote = ref('نقش فقط تجربه گفتگو را عوض می‌کند و مجوز اضافه نمی‌دهد.')
const roleEmpty = 'برای انتخاب نقش copilot یک شرکت نگاشت‌شده انتخاب کنید.'
const currentRoleLabel = computed(() => {
  const hit = copilotRoles.value.find(item => item.id === currentRole.value)
  return hit?.label || 'دستیار'
})
const routeResult = ref('')
const scopeEmptyMessage = 'برای دیدن یافته‌ها یک شرکت نگاشت‌شده انتخاب کنید.'
const scopeHistoryMessage = 'برای دیدن تاریخچه کار و مسیر معنایی یک شرکت نگاشت‌شده انتخاب کنید.'
let planeLoadSeq = 0
const workerStatus = computed(() => {
  if (!connection.value) {
    return 'در حال خواندن…'
  }
  if (!connection.value.worker_url_configured) {
    return 'تنظیم نشده؛ آماده نیست'
  }
  if (connection.value.worker_healthy) {
    const heartbeat = connection.value.worker_heartbeat_at
    return heartbeat ? `سالم؛ آخرین heartbeat ${heartbeat}` : 'سالم'
  }
  const heartbeat = connection.value.worker_heartbeat_at
  return heartbeat ? `آماده نیست؛ آخرین heartbeat ${heartbeat}` : 'آماده نیست؛ heartbeat ثبت نشده'
})
const plane = ref({
  conversations: [],
  jobs: [],
  suggestions: [],
  suggestions_empty_message: 'پیشنهاد فعالی نیست.',
  findings: [],
  findings_empty_message: 'یافته قطعی فعالی نیست.',
  forecast: {},
  feedback: [],
  feedback_write: false,
  feedback_write_reason: 'نوشتن بازخورد در کد اصلی PHP رابط کاربری نداشت؛ این صفحه فقط می‌خواند.',
  jobs_empty_message: 'کاری برای کاربر نگاشت‌شده نیست.',
  queue_audit: [],
  queue_audit_empty_message: 'ممیزی صف برای کارهای این کاربر ثبت نشده است.',
  semantic_routes: [],
  semantic_routes_empty_message: 'مسیر معنایی ثبت‌شده‌ای برای این فضای کاری نیست.',
  semantic_planner_version: 'adaptive-read-v1',
  semantic_contract_version: 'erp-read-v86.1',
  rag_sources: [],
  rag_retrieve_allowed: false,
  rag_empty_message: '',
})

function chatPayload(message) {
  const payload = { message }
  if (conversationId.value) {
    payload.conversation_id = conversationId.value
  }
  if (!scoped.value) {
    return payload
  }
  try {
    return { ...payload, ...scopeParams() }
  } catch {
    return payload
  }
}

function assistantText(data) {
  const bits = [data.reply || 'پاسخی دریافت نشد.']
  if (data.llm_round) {
    bits.push('دور مدل زبانی اجرا شد.')
  } else {
    bits.push('دور مدل زبانی اجرا نشد.')
  }
  if (data.fallback) {
    bits.push('این پاسخ fallback است.')
  }
  if (data.job_id) {
    bits.push('کار #' + data.job_id)
  }
  return bits.join('\n')
}

async function loadConnection() {
  try {
    const { data } = await Innoclapps.request('/aibridge/connection')
    connection.value = data.connection
    catalog.value = data.tools || []
    if (data.read_cut) {
      readCut.value = data.read_cut
    }
    if (!messages.value.length) {
      messages.value.push({ role: 'assistant', text: data.greeting || 'دستیار آماده است.' })
    }
  } catch (error) {
    const message = shellErrorMessage(error?.response?.data?.error, 'خواندن کاتالوگ دستیار ناموفق بود.')
    catalogError.value = message
    messages.value.push({
      role: 'assistant',
      text: message,
    })
  }
}

async function loadCatalog() {
  catalogError.value = ''
  try {
    let params = {}
    if (scoped.value) {
      try {
        params = scopeParams()
      } catch {
        params = {}
      }
    }
    const { data } = await Innoclapps.request('/aibridge/catalog', { params })
    catalog.value = data.tools || catalog.value
    skills.value = data.skills || []
    skillsNote.value = data.skills_note || ''
    skillsEmpty.value = data.skills_empty_message || ''
    if (data.read_cut) {
      readCut.value = data.read_cut
    }
  } catch (error) {
    skills.value = []
    catalogError.value = shellErrorMessage(
      error?.response?.data?.error,
      error?.response?.status === 403 ? 'مجوز دیدن کاتالوگ دستیار را ندارید.' : 'خواندن کاتالوگ مهارت ناموفق بود.',
    )
  }
}

function applyPlane(data) {
  plane.value = {
    conversations: data.conversations || [],
    jobs: data.jobs || [],
    suggestions: data.suggestions || [],
    suggestions_empty_message: data.suggestions_empty_message || 'پیشنهاد فعالی نیست.',
    findings: data.findings || [],
    findings_empty_message: data.findings_empty_message || 'یافته قطعی فعالی نیست.',
    forecast: data.forecast || {},
    feedback: data.feedback || [],
    feedback_write: false,
    feedback_write_reason: data.feedback_write_reason || 'نوشتن بازخورد در کد اصلی PHP رابط کاربری نداشت؛ این صفحه فقط می‌خواند.',
    jobs_empty_message: data.jobs_empty_message || 'کاری برای کاربر نگاشت‌شده نیست.',
    queue_audit: data.queue_audit || [],
    queue_audit_empty_message: data.queue_audit_empty_message || 'ممیزی صف برای کارهای این کاربر ثبت نشده است.',
    semantic_routes: data.semantic_routes || [],
    semantic_routes_empty_message: data.semantic_routes_empty_message || 'مسیر معنایی ثبت‌شده‌ای برای این فضای کاری نیست.',
    semantic_planner_version: data.semantic_planner_version || 'adaptive-read-v1',
    semantic_contract_version: data.semantic_contract_version || 'erp-read-v86.1',
    rag_sources: data.rag_sources || [],
    rag_retrieve_allowed: Boolean(data.rag_retrieve_allowed),
    rag_empty_message: data.rag_empty_message || '',
  }
}

function clearCopilotRoles() {
  copilotRoles.value = []
  currentRole.value = 'assistant'
  roleBusy.value = false
  roleError.value = ''
  roleNote.value = 'نقش فقط تجربه گفتگو را عوض می‌کند و مجوز اضافه نمی‌دهد.'
}

async function loadCopilotRoles() {
  if (!scoped.value) {
    clearCopilotRoles()
    return
  }
  roleError.value = ''
  try {
    const { data } = await Innoclapps.request('/aibridge/assistant/copilot-roles', { params: scopeParams() })
    if (!scoped.value) {
      clearCopilotRoles()
      return
    }
    copilotRoles.value = data.roles || []
    currentRole.value = data.role || 'assistant'
    roleNote.value = data.note || roleNote.value
    if (data.grants_permission) {
      roleError.value = 'نقش نباید مجوز اضافه کند.'
    }
    if (data.intelligent_home || data.intelligent_home_claimed) {
      roleError.value = 'خانه هوشمند در این مرحله ادعا نمی‌شود.'
    }
    if (data.llm_round) {
      roleError.value = 'نقش نباید دور مدل زنده ادعا کند.'
    }
  } catch (error) {
    clearCopilotRoles()
    roleError.value = error?.response?.status === 403
      ? shellErrorMessage(error?.response?.data?.error, 'مجوز دیدن نقش‌های copilot را ندارید.')
      : shellErrorMessage(error?.response?.data?.error, 'خواندن نقش‌های copilot ناموفق بود.')
  }
}

async function selectCopilotRole(item) {
  if (!item?.selectable || roleBusy.value || !scoped.value) {
    return
  }
  roleBusy.value = true
  roleError.value = ''
  try {
    const { data } = await Innoclapps.request().post('/aibridge/assistant/copilot-role', {
      ...scopeParams(),
      role: item.id,
    })
    copilotRoles.value = data.roles || copilotRoles.value
    currentRole.value = data.role || item.id
    roleNote.value = data.note || roleNote.value
    if (data.grants_permission) {
      roleError.value = 'نقش نباید مجوز اضافه کند.'
    }
  } catch (error) {
    roleError.value = error?.response?.data?.error === 'copilot_role_supervisor_blocked'
      ? 'خودمختاری ناظر از این پوسته فعال نمی‌شود.'
      : shellErrorMessage(error?.response?.data?.error, 'انتخاب نقش copilot ناموفق بود.')
  } finally {
    roleBusy.value = false
  }
}

function clearPlaneForMissingScope() {
  planeLoadSeq += 1
  findingsBusy.value = false
  planeError.value = ''
  routeBusy.value = false
  routeError.value = ''
  routeResult.value = ''
  clearCopilotRoles()
  applyPlane({
    findings_empty_message: scopeEmptyMessage,
    suggestions_empty_message: scopeEmptyMessage,
    rag_empty_message: scopeEmptyMessage,
    jobs_empty_message: scopeHistoryMessage,
    queue_audit_empty_message: scopeHistoryMessage,
    semantic_routes_empty_message: scopeHistoryMessage,
  })
}

async function loadPlane() {
  if (!scoped.value) {
    clearPlaneForMissingScope()
    return
  }
  const seq = ++planeLoadSeq
  planeError.value = ''
  try {
    const { data } = await Innoclapps.request('/aibridge/assistant/plane', { params: scopeParams() })
    if (seq !== planeLoadSeq || !scoped.value) {
      return
    }
    applyPlane(data)
  } catch (error) {
    if (seq !== planeLoadSeq || !scoped.value) {
      return
    }
    applyPlane({})
    planeError.value = error?.response?.status === 403
      ? shellErrorMessage(error?.response?.data?.error, 'مجوز دیدن یافته‌های دستیار را ندارید.')
      : shellErrorMessage(error?.response?.data?.error, 'خواندن یافته‌های دستیار ناموفق بود.')
    plane.value.rag_empty_message = 'خواندن منابع بازیابی ناموفق بود.'
    plane.value.findings_empty_message = planeError.value
  }
}

async function generateFindings() {
  if (findingsBusy.value || !scoped.value) {
    return
  }
  findingsBusy.value = true
  planeError.value = ''
  try {
    const seq = planeLoadSeq
    const { data } = await Innoclapps.request().post('/aibridge/assistant/findings/generate', scopeParams())
    if (seq !== planeLoadSeq || !scoped.value) {
      return
    }
    plane.value = {
      ...plane.value,
      findings: data.findings || [],
      findings_empty_message: data.findings_empty_message || 'یافته قطعی فعالی نیست.',
      forecast: {
        jalali_today: data.jalali_today,
        jalali_today_display: data.jalali_today_display,
        current_jalali_month: data.current_jalali_month,
        current_jalali_month_display: data.current_jalali_month_display,
        current_month_complete: Boolean(data.current_month_complete),
        training_excludes_current_month: true,
        incomplete_current_month_used_as_training: false,
        forecast_target_month: data.forecast_target_month,
        forecast_target_month_display: data.forecast_target_month_display,
        sales_series: data.forecast_metrics?.sales_series || [],
        purchase_series: data.forecast_metrics?.purchase_series || [],
        sales_forecast: data.forecast_metrics?.sales_forecast || {},
        purchase_forecast: data.forecast_metrics?.purchase_forecast || {},
        note: data.note || '',
      },
    }
    if (data.llm_round) {
      planeError.value = 'پاسخ تولید یافته ادعای دور مدل کرد؛ این مسیر باید قطعی بماند.'
    }
    if (data.proposal_created) {
      planeError.value = 'تولید یافته نباید پیشنهاد اجرا بسازد.'
    }
  } catch (error) {
    if (!scoped.value) {
      return
    }
    planeError.value = error?.response?.status === 403
      ? shellErrorMessage(error?.response?.data?.error, 'مجوز تولید یافته را ندارید.')
      : shellErrorMessage(error?.response?.data?.error, 'تولید یافته قطعی ناموفق بود.')
  } finally {
    findingsBusy.value = false
  }
}

function routePlan() {
  const plan = { intent: routeIntent.value }
  if (routeIntent.value === 'party_search' || routeIntent.value === 'item_search') {
    plan.query = routeQuery.value.trim()
    plan.limit = 5
  }
  return plan
}

async function rememberRoute() {
  if (routeBusy.value || !scoped.value) {
    return
  }
  routeBusy.value = true
  routeError.value = ''
  routeResult.value = ''
  try {
    const payload = {
      ...scopeParams(),
      prompt: routePrompt.value.trim(),
      route_key: routeKey.value.trim(),
      planner_version: plane.value.semantic_planner_version,
      contract_version: plane.value.semantic_contract_version,
      plan: routePlan(),
      source: 'admin',
    }
    const { data } = await Innoclapps.request().post('/aibridge/assistant/semantic-routes/remember', payload)
    if (data.llm_round) {
      routeError.value = 'پاسخ ثبت مسیر ادعای دور مدل کرد؛ این مسیر باید بدون مدل زنده بماند.'
    }
    if (data.proposal_created) {
      routeError.value = 'ثبت مسیر نباید پیشنهاد اجرا بسازد.'
    }
    routeResult.value = 'مسیر ثبت شد: ' + (data.route_key || '') + ' — منبع ' + (data.source || 'admin')
    if (Array.isArray(data.routes)) {
      plane.value.semantic_routes = data.routes
      plane.value.semantic_routes_empty_message = data.routes.length ? '' : (data.empty_message || plane.value.semantic_routes_empty_message)
    } else {
      await loadPlane()
    }
  } catch (error) {
    routeError.value = error?.response?.status === 403
      ? shellErrorMessage(error?.response?.data?.error, 'مجوز ثبت مسیر معنایی را ندارید.')
      : shellErrorMessage(error?.response?.data?.error, 'ثبت مسیر معنایی ناموفق بود.')
  } finally {
    routeBusy.value = false
  }
}

async function lookupRoute() {
  if (routeBusy.value || !scoped.value) {
    return
  }
  routeBusy.value = true
  routeError.value = ''
  routeResult.value = ''
  try {
    const payload = {
      ...scopeParams(),
      prompt: routePrompt.value.trim(),
      route_key: routeKey.value.trim(),
      planner_version: plane.value.semantic_planner_version,
      contract_version: plane.value.semantic_contract_version,
    }
    const { data } = await Innoclapps.request().post('/aibridge/assistant/semantic-routes/lookup', payload)
    if (data.llm_round) {
      routeError.value = 'پاسخ جستجوی مسیر ادعای دور مدل کرد؛ این مسیر باید بدون مدل زنده بماند.'
    }
    if (data.hit) {
      routeResult.value = 'مسیر پیدا شد: ' + ((data.plan && data.plan.intent) || '') + ' — کلید ' + (data.route_key || '')
    } else {
      routeResult.value = data.empty_message || 'برای این کلید مسیر معنایی فعالی پیدا نشد.'
    }
  } catch (error) {
    routeError.value = error?.response?.status === 403
      ? shellErrorMessage(error?.response?.data?.error, 'مجوز جستجوی مسیر معنایی را ندارید.')
      : shellErrorMessage(error?.response?.data?.error, 'جستجوی مسیر معنایی ناموفق بود.')
  } finally {
    routeBusy.value = false
  }
}

async function retrieveDocs() {
  const query = ragQuery.value.trim()
  if (!query || ragBusy.value) {
    return
  }
  ragBusy.value = true
  ragError.value = ''
  try {
    const payload = scoped.value ? { query, ...scopeParams() } : { query }
    const { data } = await Innoclapps.request().post('/aibridge/assistant/rag/retrieve', payload)
    ragResult.value = data
  } catch (error) {
    ragResult.value = null
    ragError.value = error?.response?.data?.empty_message
      || shellErrorMessage(error?.response?.data?.error, 'بازیابی سند ناموفق بود.')
  } finally {
    ragBusy.value = false
  }
}

async function ask(name) {
  draft.value = `ابزار ${name}`
  await send()
}

async function send() {
  const message = draft.value.trim()
  if (!message || busy.value) {
    return
  }
  messages.value.push({ role: 'user', text: message })
  draft.value = ''
  busy.value = true
  try {
    const { data } = await Innoclapps.request().post('/aibridge/chat', chatPayload(message))
    if (data.conversation_id) {
      conversationId.value = data.conversation_id
    }
    messages.value.push({
      role: 'assistant',
      text: assistantText(data),
      citations: data.tool_result?.citations || data.citations || [],
      liveFact: Boolean(data.tool_result?.tool) && !data.tool_result?.rag,
      observability: data.observability || {
        mode: data.mode,
        model: data.model,
        tools_used: data.tools_used || [],
        risk: data.risk,
        proposal_status: data.proposal_status,
        latency_ms: data.latency_ms,
        trace: data.trace || [],
        llm_round: Boolean(data.llm_round),
      },
    })
    if (Array.isArray(data.tools) && data.tools.length) {
      catalog.value = data.tools
    }
    await loadPlane()
  } catch (error) {
    messages.value.push({
      role: 'assistant',
      text:
        error?.response?.status === 429
          ? 'محدودیت نرخ 429. دور مدل کامل نشد.'
          : error?.code === 'ECONNABORTED'
            ? 'درخواست چت زمان‌بر شد (timeout).'
            : error?.response?.data?.reply || shellErrorMessage(error?.response?.data?.error, 'درخواست چت ناموفق بود.'),
    })
  } finally {
    busy.value = false
    await nextTick()
    if (logEl.value) {
      logEl.value.scrollTop = logEl.value.scrollHeight
    }
  }
}

async function onScopeReady(ready) {
  scoped.value = Boolean(ready)
  if (ready) {
    await loadScope()
    await loadCatalog()
    await loadCopilotRoles()
    await loadPlane()
    return
  }
  skills.value = []
  skillsEmpty.value = 'برای دیدن مهارت‌ها یک شرکت نگاشت‌شده انتخاب کنید.'
  messages.value = []
  conversationId.value = null
  clearPlaneForMissingScope()
  if (scopeError.value) {
    messages.value.push({ role: 'assistant', text: scopeError.value })
  }
}

onMounted(async () => {
  await loadConnection()
  if (!scoped.value) {
    clearPlaneForMissingScope()
  }
})
</script>
