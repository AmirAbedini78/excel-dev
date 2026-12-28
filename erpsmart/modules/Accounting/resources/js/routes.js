import TrialBalanceLineIndex from './views/TrialBalanceLineIndex.vue'
import TrialBalanceLineView from './views/TrialBalanceLineView.vue'

export default [
  {
    path: '/trial-balance-lines',
    name: 'accounting-trialbalanceline-index',
    component: TrialBalanceLineIndex,
    meta: { title: 'تراز آزمایشی' },
  },
  {
    path: '/trial-balance-lines/:id',
    name: 'accounting-trialbalanceline-view',
    component: TrialBalanceLineView,
    meta: { title: 'سطر تراز' },
  },
]
