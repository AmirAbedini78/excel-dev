import PartyIndex from './views/PartyIndex.vue'
import PartyView from './views/PartyView.vue'
import ItemIndex from './views/ItemIndex.vue'
import ItemView from './views/ItemView.vue'
import ItemGroupIndex from './views/ItemGroupIndex.vue'
import ItemGroupView from './views/ItemGroupView.vue'
import AccUnitIndex from './views/AccUnitIndex.vue'
import AccUnitView from './views/AccUnitView.vue'
import CostCenterIndex from './views/CostCenterIndex.vue'
import CostCenterView from './views/CostCenterView.vue'
import AccProjectIndex from './views/AccProjectIndex.vue'
import AccProjectView from './views/AccProjectView.vue'
import FiscalYearIndex from './views/FiscalYearIndex.vue'
import FiscalYearView from './views/FiscalYearView.vue'
import CompanyProfileIndex from './views/CompanyProfileIndex.vue'
import CompanyProfileView from './views/CompanyProfileView.vue'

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
  {
    path: '/item-groups',
    name: 'masterdata-item-group-index',
    component: ItemGroupIndex,
    meta: { title: 'گروه‌های کالا' },
  },
  {
    path: '/item-groups/:id',
    name: 'masterdata-item-group-view',
    component: ItemGroupView,
    meta: { title: 'گروه کالا' },
  },
  {
    path: '/acc-units',
    name: 'masterdata-acc-unit-index',
    component: AccUnitIndex,
    meta: { title: 'واحدها' },
  },
  {
    path: '/acc-units/:id',
    name: 'masterdata-acc-unit-view',
    component: AccUnitView,
    meta: { title: 'واحد' },
  },
  {
    path: '/cost-centers',
    name: 'masterdata-cost-center-index',
    component: CostCenterIndex,
    meta: { title: 'مراکز هزینه' },
  },
  {
    path: '/cost-centers/:id',
    name: 'masterdata-cost-center-view',
    component: CostCenterView,
    meta: { title: 'مرکز هزینه' },
  },
  {
    path: '/acc-projects',
    name: 'masterdata-acc-project-index',
    component: AccProjectIndex,
    meta: { title: 'پروژه‌ها' },
  },
  {
    path: '/acc-projects/:id',
    name: 'masterdata-acc-project-view',
    component: AccProjectView,
    meta: { title: 'پروژه' },
  },
  {
    path: '/fiscal-years',
    name: 'masterdata-fiscal-year-index',
    component: FiscalYearIndex,
    meta: { title: 'سال‌های مالی' },
  },
  {
    path: '/fiscal-years/:id',
    name: 'masterdata-fiscal-year-view',
    component: FiscalYearView,
    meta: { title: 'سال مالی' },
  },
  {
    path: '/company-profiles',
    name: 'masterdata-company-profile-index',
    component: CompanyProfileIndex,
    meta: { title: 'پروفایل شرکت' },
  },
  {
    path: '/company-profiles/:id',
    name: 'masterdata-company-profile-view',
    component: CompanyProfileView,
    meta: { title: 'پروفایل شرکت' },
  },
]
