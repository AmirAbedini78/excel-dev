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
import routes from './routes'

if (window.Innoclapps) {
  Innoclapps.booting((app, router) => {
    routes.forEach(route => router.addRoute(route))
  })
}
