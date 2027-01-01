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

export default [
  { path: '/acc-warehouses', name: 'inventory-accwarehouse-index', component: AccWarehouseIndex, meta: { title: 'انبارهای عملیاتی' } },
  { path: '/acc-warehouses/:id', name: 'inventory-acc-warehouse-view', component: AccWarehouseView, meta: { title: 'انبار عملیاتی' } },
  { path: '/inventory-positions', name: 'inventory-inventoryposition-index', component: InventoryPositionIndex, meta: { title: 'وضعیت موجودی' } },
  { path: '/inventory-positions/:id', name: 'inventory-inventory-position-view', component: InventoryPositionView, meta: { title: 'موجودی کالا' } },
  { path: '/inventory-docs', name: 'inventory-inventory-doc-index', component: InventoryDocIndex, meta: { title: 'اسناد انبار' } },
  { path: '/inventory-docs/:id', name: 'inventory-inventory-doc-view', component: InventoryDocView, meta: { title: 'سند انبار' } },
  { path: '/stock-movements', name: 'inventory-stock-movement-index', component: StockMovementIndex, meta: { title: 'حرکت کالا' } },
  { path: '/stock-movements/:id', name: 'inventory-stock-movement-view', component: StockMovementView, meta: { title: 'حرکت کالا' } },
  { path: '/inventory-receipts', name: 'inventory-inventory-receipt-index', component: InventoryReceiptIndex, meta: { title: 'رسیدهای انبار' } },
  { path: '/inventory-receipts/:id', name: 'inventory-inventory-receipt-view', component: InventoryReceiptView, meta: { title: 'رسید انبار' } },
  { path: '/inventory-reservations', name: 'inventory-inventory-reservation-index', component: InventoryReservationIndex, meta: { title: 'رزرو موجودی' } },
  { path: '/inventory-reservations/:id', name: 'inventory-inventory-reservation-view', component: InventoryReservationView, meta: { title: 'رزرو موجودی' } },
  { path: '/inventory-lines', name: 'inventory-inventory-line-index', component: InventoryLineIndex, meta: { title: 'سطرهای سند انبار' } },
  { path: '/inventory-lines/:id', name: 'inventory-inventory-line-view', component: InventoryLineView, meta: { title: 'سطر سند انبار' } },
  { path: '/inventory-receipt-lines', name: 'inventory-inventory-receipt-line-index', component: InventoryReceiptLineIndex, meta: { title: 'سطرهای رسید انبار' } },
  { path: '/inventory-receipt-lines/:id', name: 'inventory-inventory-receipt-line-view', component: InventoryReceiptLineView, meta: { title: 'سطر رسید انبار' } },
]
