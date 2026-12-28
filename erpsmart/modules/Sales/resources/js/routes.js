import SalesDocIndex from './views/SalesDocIndex.vue'
import SalesDocView from './views/SalesDocView.vue'

export default [
  {
    path: '/sales-docs',
    name: 'sales-salesdoc-index',
    component: SalesDocIndex,
    meta: { title: 'اسناد فروش' },
  },
  {
    path: '/sales-docs/:id',
    name: 'sales-salesdoc-view',
    component: SalesDocView,
    meta: { title: 'سند فروش' },
  },
]
