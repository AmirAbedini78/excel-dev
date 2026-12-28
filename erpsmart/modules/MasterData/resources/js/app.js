import PartyIndex from './views/PartyIndex.vue'
import PartyView from './views/PartyView.vue'
import ItemIndex from './views/ItemIndex.vue'
import ItemView from './views/ItemView.vue'
import routes from './routes'

if (window.Innoclapps) {
  Innoclapps.booting((app, router) => {
    routes.forEach(route => router.addRoute(route))
  })
}
