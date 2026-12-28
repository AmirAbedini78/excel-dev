import CashAccountIndex from './views/CashAccountIndex.vue'
import CashAccountView from './views/CashAccountView.vue'
import AccCheckIndex from './views/AccCheckIndex.vue'
import AccCheckView from './views/AccCheckView.vue'

export default [
  {
    path: '/cash-accounts',
    name: 'treasury-cashaccount-index',
    component: CashAccountIndex,
    meta: { title: 'حساب‌های خزانه' },
  },
  {
    path: '/cash-accounts/:id',
    name: 'treasury-cashaccount-view',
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
    name: 'treasury-acccheck-view',
    component: AccCheckView,
    meta: { title: 'چک' },
  },
]
