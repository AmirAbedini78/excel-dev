import CashAccountIndex from './views/CashAccountIndex.vue'
import CashAccountView from './views/CashAccountView.vue'
import AccCheckIndex from './views/AccCheckIndex.vue'
import AccCheckView from './views/AccCheckView.vue'
import CashTransactionIndex from './views/CashTransactionIndex.vue'
import CashTransactionView from './views/CashTransactionView.vue'

export default [
  {
    path: '/cash-accounts',
    name: 'treasury-cashaccount-index',
    component: CashAccountIndex,
    meta: { title: 'حساب‌های خزانه' },
  },
  {
    path: '/cash-accounts/:id',
    name: 'treasury-cash-account-view',
    component: CashAccountView,
    meta: { title: 'حساب خزانه' },
  },
  {
    path: '/acc-checks',
    name: 'treasury-acccheck-index',
    component: AccCheckIndex,
    meta: { title: 'چک‌ها' },
  },
  {
    path: '/acc-checks/:id',
    name: 'treasury-acc-check-view',
    component: AccCheckView,
    meta: { title: 'چک' },
  },
  {
    path: '/cash-transactions',
    name: 'treasury-cash-transaction-index',
    component: CashTransactionIndex,
    meta: { title: 'گردش خزانه' },
  },
  {
    path: '/cash-transactions/:id',
    name: 'treasury-cash-transaction-view',
    component: CashTransactionView,
    meta: { title: 'گردش خزانه' },
  },
]
