import TrialBalanceLineIndex from './views/TrialBalanceLineIndex.vue'
import TrialBalanceLineView from './views/TrialBalanceLineView.vue'
import ChartAccountIndex from './views/ChartAccountIndex.vue'
import ChartAccountView from './views/ChartAccountView.vue'
import VoucherIndex from './views/VoucherIndex.vue'
import VoucherView from './views/VoucherView.vue'
import VoucherLineIndex from './views/VoucherLineIndex.vue'
import VoucherLineView from './views/VoucherLineView.vue'

export default [
  {
    path: '/trial-balance-lines',
    name: 'accounting-trialbalanceline-index',
    component: TrialBalanceLineIndex,
    meta: { title: 'تراز آزمایشی' },
  },
  {
    path: '/trial-balance-lines/:id',
    name: 'accounting-trial-balance-line-view',
    component: TrialBalanceLineView,
    meta: { title: 'سطر تراز' },
  },
  {
    path: '/chart-accounts',
    name: 'accounting-chart-account-index',
    component: ChartAccountIndex,
    meta: { title: 'سرفصل حساب‌ها' },
  },
  {
    path: '/chart-accounts/:id',
    name: 'accounting-chart-account-view',
    component: ChartAccountView,
    meta: { title: 'سرفصل حساب' },
  },
  {
    path: '/vouchers',
    name: 'accounting-voucher-index',
    component: VoucherIndex,
    meta: { title: 'اسناد حسابداری' },
  },
  {
    path: '/vouchers/:id',
    name: 'accounting-voucher-view',
    component: VoucherView,
    meta: { title: 'سند حسابداری' },
  },
  {
    path: '/voucher-lines',
    name: 'accounting-voucher-line-index',
    component: VoucherLineIndex,
    meta: { title: 'سطرهای دفتر' },
  },
  {
    path: '/voucher-lines/:id',
    name: 'accounting-voucher-line-view',
    component: VoucherLineView,
    meta: { title: 'سطر دفتر' },
  },
]
