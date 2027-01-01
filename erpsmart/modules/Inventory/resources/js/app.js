import AccWarehouseIndex from './views/AccWarehouseIndex.vue'
import AccWarehouseView from './views/AccWarehouseView.vue'
import InventoryPositionIndex from './views/InventoryPositionIndex.vue'
import InventoryPositionView from './views/InventoryPositionView.vue'
import InventoryDocIndex from './views/InventoryDocIndex.vue'
import InventoryDocView from './views/InventoryDocView.vue'
import StockMovementIndex from './views/StockMovementIndex.vue'
import StockMovementView from './views/StockMovementView.vue'
import InventoryReceiptIndex from './views/InventoryReceiptIndex.vue'
import InventoryReceiptView from './views/InventoryReceiptView.vue'
import InventoryReservationIndex from './views/InventoryReservationIndex.vue'
import InventoryReservationView from './views/InventoryReservationView.vue'
import InventoryLineIndex from './views/InventoryLineIndex.vue'
import InventoryLineView from './views/InventoryLineView.vue'
import InventoryReceiptLineIndex from './views/InventoryReceiptLineIndex.vue'
import InventoryReceiptLineView from './views/InventoryReceiptLineView.vue'
import routes from './routes'

if (window.Innoclapps) {
  Innoclapps.booting((app, router) => {
    routes.forEach(route => router.addRoute(route))
  })
}
