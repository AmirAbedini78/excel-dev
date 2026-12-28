import TrialBalanceLineIndex from './views/TrialBalanceLineIndex.vue'
import TrialBalanceLineView from './views/TrialBalanceLineView.vue'
import ChartAccountIndex from './views/ChartAccountIndex.vue'
import ChartAccountView from './views/ChartAccountView.vue'
import VoucherIndex from './views/VoucherIndex.vue'
import VoucherView from './views/VoucherView.vue'
import VoucherLineIndex from './views/VoucherLineIndex.vue'
import VoucherLineView from './views/VoucherLineView.vue'
import routes from './routes'

if (window.Innoclapps) {
  Innoclapps.booting((app, router) => {
    routes.forEach(route => router.addRoute(route))
  })
}
