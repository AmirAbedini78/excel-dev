import PartyIndex from './views/PartyIndex.vue'
import PartyView from './views/PartyView.vue'
import ItemIndex from './views/ItemIndex.vue'
import ItemView from './views/ItemView.vue'

export default [
  {
    path: '/parties',
    name: 'masterdata-party-index',
    component: PartyIndex,
    meta: { title: 'طرف‌حساب‌ها' },
  },
  {
    path: '/parties/:id',
    name: 'masterdata-party-view',
    component: PartyView,
    meta: { title: 'طرف‌حساب' },
  },
  {
    path: '/items',
    name: 'masterdata-item-index',
    component: ItemIndex,
    meta: { title: 'کالاها' },
  },
  {
    path: '/items/:id',
    name: 'masterdata-item-view',
    component: ItemView,
    meta: { title: 'کالا' },
  },
]
