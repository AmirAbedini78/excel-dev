import CrmOpportunityIndex from './views/CrmOpportunityIndex.vue'
import CrmOpportunityView from './views/CrmOpportunityView.vue'
import CrmPartyContactIndex from './views/CrmPartyContactIndex.vue'
import CrmPartyContactView from './views/CrmPartyContactView.vue'
import CrmActivityIndex from './views/CrmActivityIndex.vue'
import CrmActivityView from './views/CrmActivityView.vue'
import routes from './routes'

if (window.Innoclapps) {
  Innoclapps.booting((app, router) => {
    routes.forEach(route => router.addRoute(route))
  })
}
