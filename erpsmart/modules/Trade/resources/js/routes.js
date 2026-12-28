import TradeCaseIndex from './views/TradeCaseIndex.vue'
import TradeCaseView from './views/TradeCaseView.vue'
import TradeShipmentIndex from './views/TradeShipmentIndex.vue'
import TradeShipmentView from './views/TradeShipmentView.vue'
import TradeCostIndex from './views/TradeCostIndex.vue'
import TradeCostView from './views/TradeCostView.vue'
import TradeMilestoneIndex from './views/TradeMilestoneIndex.vue'
import TradeMilestoneView from './views/TradeMilestoneView.vue'
import TradingCockpit from './views/TradingCockpit.vue'

export default [
  {
    path: '/trade-cases',
    name: 'trade-trade-case-index',
    component: TradeCaseIndex,
    meta: { title: 'پرونده‌های بازرگانی' },
  },
  {
    path: '/trade-cases/:id',
    name: 'trade-trade-case-view',
    component: TradeCaseView,
    meta: { title: 'پرونده بازرگانی' },
  },
  {
    path: '/trade-shipments',
    name: 'trade-trade-shipment-index',
    component: TradeShipmentIndex,
    meta: { title: 'محموله‌ها' },
  },
  {
    path: '/trade-shipments/:id',
    name: 'trade-trade-shipment-view',
    component: TradeShipmentView,
    meta: { title: 'محموله' },
  },
  {
    path: '/trade-costs',
    name: 'trade-trade-cost-index',
    component: TradeCostIndex,
    meta: { title: 'هزینه‌های بازرگانی' },
  },
  {
    path: '/trade-costs/:id',
    name: 'trade-trade-cost-view',
    component: TradeCostView,
    meta: { title: 'هزینه بازرگانی' },
  },
  {
    path: '/trade-milestones',
    name: 'trade-trade-milestone-index',
    component: TradeMilestoneIndex,
    meta: { title: 'نقاط عطف حمل' },
  },
  {
    path: '/trade-milestones/:id',
    name: 'trade-trade-milestone-view',
    component: TradeMilestoneView,
    meta: { title: 'نقطه عطف' },
  },
  {
    path: '/trading',
    name: 'trade-cockpit',
    component: TradingCockpit,
    meta: { title: 'بازرگانی و لجستیک' },
  },
]
