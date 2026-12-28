import SalesDocIndex from './views/SalesDocIndex.vue'
import SalesDocView from './views/SalesDocView.vue'
import SalesDeliveryIndex from './views/SalesDeliveryIndex.vue'
import SalesDeliveryView from './views/SalesDeliveryView.vue'
import ArReceiptIndex from './views/ArReceiptIndex.vue'
import ArReceiptView from './views/ArReceiptView.vue'
import routes from './routes'

if (window.Innoclapps) {
  Innoclapps.booting((app, router) => {
    routes.forEach(route => router.addRoute(route))
  })
}
