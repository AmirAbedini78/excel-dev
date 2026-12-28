import AccWarehouseIndex from './views/AccWarehouseIndex.vue'
import AccWarehouseView from './views/AccWarehouseView.vue'
import InventoryPositionIndex from './views/InventoryPositionIndex.vue'
import InventoryPositionView from './views/InventoryPositionView.vue'

export default [
  {
    path: '/acc-warehouses',
    name: 'inventory-accwarehouse-index',
    component: AccWarehouseIndex,
    meta: { title: 'انبارهای عملیاتی' },
  },
  {
    path: '/acc-warehouses/:id',
    name: 'inventory-accwarehouse-view',
    component: AccWarehouseView,
    meta: { title: 'انبار عملیاتی' },
  },
  {
    path: '/inventory-positions',
    name: 'inventory-inventoryposition-index',
    component: InventoryPositionIndex,
    meta: { title: 'وضعیت موجودی' },
  },
  {
    path: '/inventory-positions/:id',
    name: 'inventory-inventoryposition-view',
    component: InventoryPositionView,
    meta: { title: 'موجودی کالا' },
  },
]
