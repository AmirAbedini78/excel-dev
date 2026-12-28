import PurchaseDocIndex from './views/PurchaseDocIndex.vue'
import PurchaseDocView from './views/PurchaseDocView.vue'
import PurchaseLineIndex from './views/PurchaseLineIndex.vue'
import PurchaseLineView from './views/PurchaseLineView.vue'
import VendorBillIndex from './views/VendorBillIndex.vue'
import VendorBillView from './views/VendorBillView.vue'
import ApPaymentIndex from './views/ApPaymentIndex.vue'
import ApPaymentView from './views/ApPaymentView.vue'
import routes from './routes'

if (window.Innoclapps) {
  Innoclapps.booting((app, router) => {
    routes.forEach(route => router.addRoute(route))
  })
}
