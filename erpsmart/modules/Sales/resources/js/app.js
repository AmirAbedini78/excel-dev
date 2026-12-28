import SalesDocIndex from './views/SalesDocIndex.vue'
import SalesDocView from './views/SalesDocView.vue'
import SalesDeliveryIndex from './views/SalesDeliveryIndex.vue'
import SalesDeliveryView from './views/SalesDeliveryView.vue'
import ArReceiptIndex from './views/ArReceiptIndex.vue'
import ArReceiptView from './views/ArReceiptView.vue'
import SalesLineIndex from './views/SalesLineIndex.vue'
import SalesLineView from './views/SalesLineView.vue'
import SalesDeliveryLineIndex from './views/SalesDeliveryLineIndex.vue'
import SalesDeliveryLineView from './views/SalesDeliveryLineView.vue'
import routes from './routes'

if (window.Innoclapps) {
  Innoclapps.booting((app, router) => {
    routes.forEach(route => router.addRoute(route))
  })
}
