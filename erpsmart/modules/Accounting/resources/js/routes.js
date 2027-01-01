import TrialBalanceLineIndex from './views/TrialBalanceLineIndex.vue'
import TrialBalanceLineView from './views/TrialBalanceLineView.vue'
import ChartAccountIndex from './views/ChartAccountIndex.vue'
import ChartAccountView from './views/ChartAccountView.vue'
import VoucherIndex from './views/VoucherIndex.vue'
import VoucherView from './views/VoucherView.vue'
import VoucherLineIndex from './views/VoucherLineIndex.vue'
import VoucherLineView from './views/VoucherLineView.vue'
import EmployeeIndex from './views/EmployeeIndex.vue'
import EmployeeView from './views/EmployeeView.vue'
import PayrollRunIndex from './views/PayrollRunIndex.vue'
import PayrollRunView from './views/PayrollRunView.vue'
import PayrollLineIndex from './views/PayrollLineIndex.vue'
import PayrollLineView from './views/PayrollLineView.vue'
import FixedAssetIndex from './views/FixedAssetIndex.vue'
import FixedAssetView from './views/FixedAssetView.vue'
import AssetEventIndex from './views/AssetEventIndex.vue'
import AssetEventView from './views/AssetEventView.vue'
import PeriodCloseIndex from './views/PeriodCloseIndex.vue'
import PeriodCloseView from './views/PeriodCloseView.vue'
import TaxSubmissionIndex from './views/TaxSubmissionIndex.vue'
import TaxSubmissionView from './views/TaxSubmissionView.vue'
import CostingReports from './views/CostingReports.vue'
import BiReports from './views/BiReports.vue'
import AccountingSettings from './views/AccountingSettings.vue'
import PurchaseByParty from './views/PurchaseByParty.vue'

export default [
  { path: '/trial-balance-lines', name: 'accounting-trialbalanceline-index', component: TrialBalanceLineIndex, meta: { title: 'تراز آزمایشی' } },
  { path: '/trial-balance-lines/:id', name: 'accounting-trial-balance-line-view', component: TrialBalanceLineView, meta: { title: 'سطر تراز' } },
  { path: '/chart-accounts', name: 'accounting-chart-account-index', component: ChartAccountIndex, meta: { title: 'سرفصل حساب‌ها' } },
  { path: '/chart-accounts/:id', name: 'accounting-chart-account-view', component: ChartAccountView, meta: { title: 'سرفصل حساب' } },
  { path: '/vouchers', name: 'accounting-voucher-index', component: VoucherIndex, meta: { title: 'اسناد حسابداری' } },
  { path: '/vouchers/:id', name: 'accounting-voucher-view', component: VoucherView, meta: { title: 'سند حسابداری' } },
  { path: '/voucher-lines', name: 'accounting-voucher-line-index', component: VoucherLineIndex, meta: { title: 'سطرهای دفتر' } },
  { path: '/voucher-lines/:id', name: 'accounting-voucher-line-view', component: VoucherLineView, meta: { title: 'سطر دفتر' } },
  { path: '/employees', name: 'accounting-employee-index', component: EmployeeIndex, meta: { title: 'کارکنان' } },
  { path: '/employees/:id', name: 'accounting-employee-view', component: EmployeeView, meta: { title: 'کارمند' } },
  { path: '/payroll-runs', name: 'accounting-payroll-run-index', component: PayrollRunIndex, meta: { title: 'دوره‌های حقوق' } },
  { path: '/payroll-runs/:id', name: 'accounting-payroll-run-view', component: PayrollRunView, meta: { title: 'دوره حقوق' } },
  { path: '/payroll-lines', name: 'accounting-payroll-line-index', component: PayrollLineIndex, meta: { title: 'سطرهای حقوق' } },
  { path: '/payroll-lines/:id', name: 'accounting-payroll-line-view', component: PayrollLineView, meta: { title: 'سطر حقوق' } },
  { path: '/fixed-assets', name: 'accounting-fixed-asset-index', component: FixedAssetIndex, meta: { title: 'دارایی‌های ثابت' } },
  { path: '/fixed-assets/:id', name: 'accounting-fixed-asset-view', component: FixedAssetView, meta: { title: 'دارایی ثابت' } },
  { path: '/asset-events', name: 'accounting-asset-event-index', component: AssetEventIndex, meta: { title: 'رویدادهای دارایی' } },
  { path: '/asset-events/:id', name: 'accounting-asset-event-view', component: AssetEventView, meta: { title: 'رویداد دارایی' } },
  { path: '/period-closes', name: 'accounting-period-close-index', component: PeriodCloseIndex, meta: { title: 'بستن دوره‌ها' } },
  { path: '/period-closes/:id', name: 'accounting-period-close-view', component: PeriodCloseView, meta: { title: 'بستن دوره' } },
  { path: '/tax-submissions', name: 'accounting-tax-submission-index', component: TaxSubmissionIndex, meta: { title: 'ارسال‌های مالیاتی' } },
  { path: '/tax-submissions/:id', name: 'accounting-tax-submission-view', component: TaxSubmissionView, meta: { title: 'ارسال مالیاتی' } },
  { path: '/costing-reports', name: 'accounting-costing-reports', component: CostingReports, meta: { title: 'گزارش بهای تمام‌شده' } },
  { path: '/bi-reports', name: 'accounting-bi-reports', component: BiReports, meta: { title: 'گزارش هوش تجاری' } },
  { path: '/purchase-by-party', name: 'accounting-purchase-by-party', component: PurchaseByParty, meta: { title: 'خرید به تفکیک طرف حساب' } },
  { path: '/accounting-settings', name: 'accounting-settings', component: AccountingSettings, meta: { title: 'تنظیمات حسابداری' } },
]
