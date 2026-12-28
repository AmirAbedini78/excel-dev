import AccWarehouseIndex from './views/AccWarehouseIndex.vue'
import AccWarehouseView from './views/AccWarehouseView.vue'
import InventoryPositionIndex from './views/InventoryPositionIndex.vue'
import InventoryPositionView from './views/InventoryPositionView.vue'
import routes from './routes'

if (window.Innoclapps) {
  Innoclapps.booting((app, router) => {
    routes.forEach(route => router.addRoute(route))
  })
}
