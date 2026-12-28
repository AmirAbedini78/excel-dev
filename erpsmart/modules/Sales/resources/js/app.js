import SalesDocIndex from './views/SalesDocIndex.vue'
import SalesDocView from './views/SalesDocView.vue'
import routes from './routes'

if (window.Innoclapps) {
  Innoclapps.booting((app, router) => {
    routes.forEach(route => router.addRoute(route))
  })
}
