import CrmOpportunityIndex from './views/CrmOpportunityIndex.vue'
import CrmOpportunityView from './views/CrmOpportunityView.vue'
import CrmPartyContactIndex from './views/CrmPartyContactIndex.vue'
import CrmPartyContactView from './views/CrmPartyContactView.vue'
import CrmActivityIndex from './views/CrmActivityIndex.vue'
import CrmActivityView from './views/CrmActivityView.vue'
import CrmCustomerIndex from './views/CrmCustomerIndex.vue'
import CrmCustomerView from './views/CrmCustomerView.vue'
import CrmPipeline from './views/CrmPipeline.vue'
import CrmFollowups from './views/CrmFollowups.vue'

export default [
  {
    path: '/crm-customers',
    name: 'partycrm-crm-customer-index',
    component: CrmCustomerIndex,
    meta: { title: 'مشتری ۳۶۰' },
  },
  {
    path: '/crm-customers/:id',
    name: 'partycrm-crm-customer-view',
    component: CrmCustomerView,
    meta: { title: 'مشتری ۳۶۰' },
  },
  {
    path: '/crm-pipeline',
    name: 'partycrm-crm-pipeline',
    component: CrmPipeline,
    meta: { title: 'خط لوله فروش' },
  },
  {
    path: '/crm-followups',
    name: 'partycrm-crm-followups',
    component: CrmFollowups,
    meta: { title: 'صف پیگیری' },
  },
  {
    path: '/crm-opportunities',
    name: 'partycrm-crm-opportunity-index',
    component: CrmOpportunityIndex,
    meta: { title: 'فرصت‌های طرف‌حساب' },
  },
  {
    path: '/crm-opportunities/:id',
    name: 'partycrm-crm-opportunity-view',
    component: CrmOpportunityView,
    meta: { title: 'فرصت طرف‌حساب' },
  },
  {
    path: '/crm-party-contacts',
    name: 'partycrm-crm-party-contact-index',
    component: CrmPartyContactIndex,
    meta: { title: 'مخاطبان طرف‌حساب' },
  },
  {
    path: '/crm-party-contacts/:id',
    name: 'partycrm-crm-party-contact-view',
    component: CrmPartyContactView,
    meta: { title: 'مخاطب طرف‌حساب' },
  },
  {
    path: '/crm-activities',
    name: 'partycrm-crm-activity-index',
    component: CrmActivityIndex,
    meta: { title: 'فعالیت‌های طرف‌حساب' },
  },
  {
    path: '/crm-activities/:id',
    name: 'partycrm-crm-activity-view',
    component: CrmActivityView,
    meta: { title: 'فعالیت طرف‌حساب' },
  },
]
