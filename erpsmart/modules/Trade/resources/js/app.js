import TradeCaseIndex from './views/TradeCaseIndex.vue'
import TradeCaseView from './views/TradeCaseView.vue'
import TradeShipmentIndex from './views/TradeShipmentIndex.vue'
import TradeShipmentView from './views/TradeShipmentView.vue'
import TradeCostIndex from './views/TradeCostIndex.vue'
import TradeCostView from './views/TradeCostView.vue'
import TradeMilestoneIndex from './views/TradeMilestoneIndex.vue'
import TradeMilestoneView from './views/TradeMilestoneView.vue'
import TradingCockpit from './views/TradingCockpit.vue'
import routes from './routes'

if (window.Innoclapps) {
  Innoclapps.booting((app, router) => {
    routes.forEach(route => router.addRoute(route))
  })
}
