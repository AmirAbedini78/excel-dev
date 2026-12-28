import CashAccountIndex from './views/CashAccountIndex.vue'
import CashAccountView from './views/CashAccountView.vue'
import AccCheckIndex from './views/AccCheckIndex.vue'
import AccCheckView from './views/AccCheckView.vue'
import routes from './routes'

if (window.Innoclapps) {
  Innoclapps.booting((app, router) => {
    routes.forEach(route => router.addRoute(route))
  })
}
