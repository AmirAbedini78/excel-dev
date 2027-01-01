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

export default [
  { path: '/sales-docs', name: 'sales-salesdoc-index', component: SalesDocIndex, meta: { title: 'اسناد فروش' } },
  { path: '/sales-docs/:id', name: 'sales-sales-doc-view', component: SalesDocView, meta: { title: 'سند فروش' } },
  { path: '/sales-deliveries', name: 'sales-sales-delivery-index', component: SalesDeliveryIndex, meta: { title: 'حواله‌های فروش' } },
  { path: '/sales-deliveries/:id', name: 'sales-sales-delivery-view', component: SalesDeliveryView, meta: { title: 'حواله فروش' } },
  { path: '/ar-receipts', name: 'sales-ar-receipt-index', component: ArReceiptIndex, meta: { title: 'دریافت‌های مطالبات' } },
  { path: '/ar-receipts/:id', name: 'sales-ar-receipt-view', component: ArReceiptView, meta: { title: 'دریافت مطالبات' } },
  { path: '/sales-lines', name: 'sales-sales-line-index', component: SalesLineIndex, meta: { title: 'سطرهای فروش' } },
  { path: '/sales-lines/:id', name: 'sales-sales-line-view', component: SalesLineView, meta: { title: 'سطر فروش' } },
  { path: '/sales-delivery-lines', name: 'sales-sales-delivery-line-index', component: SalesDeliveryLineIndex, meta: { title: 'سطرهای حواله فروش' } },
  { path: '/sales-delivery-lines/:id', name: 'sales-sales-delivery-line-view', component: SalesDeliveryLineView, meta: { title: 'سطر حواله فروش' } },
]
