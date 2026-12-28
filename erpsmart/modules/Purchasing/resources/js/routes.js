import PurchaseDocIndex from './views/PurchaseDocIndex.vue'
import PurchaseDocView from './views/PurchaseDocView.vue'
import PurchaseLineIndex from './views/PurchaseLineIndex.vue'
import PurchaseLineView from './views/PurchaseLineView.vue'
import VendorBillIndex from './views/VendorBillIndex.vue'
import VendorBillView from './views/VendorBillView.vue'
import ApPaymentIndex from './views/ApPaymentIndex.vue'
import ApPaymentView from './views/ApPaymentView.vue'

export default [
  {
    path: '/purchase-docs',
    name: 'purchasing-purchase-doc-index',
    component: PurchaseDocIndex,
    meta: { title: 'اسناد خرید' },
  },
  {
    path: '/purchase-docs/:id',
    name: 'purchasing-purchase-doc-view',
    component: PurchaseDocView,
    meta: { title: 'سند خرید' },
  },
  {
    path: '/purchase-lines',
    name: 'purchasing-purchase-line-index',
    component: PurchaseLineIndex,
    meta: { title: 'سطرهای خرید' },
  },
  {
    path: '/purchase-lines/:id',
    name: 'purchasing-purchase-line-view',
    component: PurchaseLineView,
    meta: { title: 'سطر خرید' },
  },
  {
    path: '/vendor-bills',
    name: 'purchasing-vendor-bill-index',
    component: VendorBillIndex,
    meta: { title: 'صورتحساب تأمین‌کننده' },
  },
  {
    path: '/vendor-bills/:id',
    name: 'purchasing-vendor-bill-view',
    component: VendorBillView,
    meta: { title: 'صورتحساب تأمین‌کننده' },
  },
  {
    path: '/ap-payments',
    name: 'purchasing-ap-payment-index',
    component: ApPaymentIndex,
    meta: { title: 'پرداخت‌های بدهی' },
  },
  {
    path: '/ap-payments/:id',
    name: 'purchasing-ap-payment-view',
    component: ApPaymentView,
    meta: { title: 'پرداخت بدهی' },
  },
]
