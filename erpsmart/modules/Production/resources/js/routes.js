import AccBomIndex from './views/AccBomIndex.vue'
import AccBomView from './views/AccBomView.vue'
import AccBomLineIndex from './views/AccBomLineIndex.vue'
import AccBomLineView from './views/AccBomLineView.vue'
import AccProductionOrderIndex from './views/AccProductionOrderIndex.vue'
import AccProductionOrderView from './views/AccProductionOrderView.vue'
import ProductionBomIndex from './views/ProductionBomIndex.vue'
import ProductionBomView from './views/ProductionBomView.vue'
import ProductionBomLineIndex from './views/ProductionBomLineIndex.vue'
import ProductionBomLineView from './views/ProductionBomLineView.vue'
import ProductionPlanIndex from './views/ProductionPlanIndex.vue'
import ProductionPlanView from './views/ProductionPlanView.vue'
import MfProductionOrderIndex from './views/MfProductionOrderIndex.vue'
import MfProductionOrderView from './views/MfProductionOrderView.vue'
import MfOrderBomSnapshotIndex from './views/MfOrderBomSnapshotIndex.vue'
import MfOrderBomSnapshotView from './views/MfOrderBomSnapshotView.vue'
import MfMaterialIssueIndex from './views/MfMaterialIssueIndex.vue'
import MfMaterialIssueView from './views/MfMaterialIssueView.vue'
import MfMaterialIssueLineIndex from './views/MfMaterialIssueLineIndex.vue'
import MfMaterialIssueLineView from './views/MfMaterialIssueLineView.vue'
import MfFgReceiptIndex from './views/MfFgReceiptIndex.vue'
import MfFgReceiptView from './views/MfFgReceiptView.vue'
import MfQcEventIndex from './views/MfQcEventIndex.vue'
import MfQcEventView from './views/MfQcEventView.vue'
import MfScrapEventIndex from './views/MfScrapEventIndex.vue'
import MfScrapEventView from './views/MfScrapEventView.vue'
import MfWorkOpIndex from './views/MfWorkOpIndex.vue'
import MfWorkOpView from './views/MfWorkOpView.vue'
import ManufacturingCockpit from './views/ManufacturingCockpit.vue'

export default [
  {
    path: '/acc-boms',
    name: 'production-acc-bom-index',
    component: AccBomIndex,
    meta: { title: 'فرمول‌های صنعتی' },
  },
  {
    path: '/acc-boms/:id',
    name: 'production-acc-bom-view',
    component: AccBomView,
    meta: { title: 'فرمول صنعتی' },
  },
  {
    path: '/acc-bom-lines',
    name: 'production-acc-bom-line-index',
    component: AccBomLineIndex,
    meta: { title: 'سطرهای فرمول صنعتی' },
  },
  {
    path: '/acc-bom-lines/:id',
    name: 'production-acc-bom-line-view',
    component: AccBomLineView,
    meta: { title: 'سطر فرمول' },
  },
  {
    path: '/acc-production-orders',
    name: 'production-acc-production-order-index',
    component: AccProductionOrderIndex,
    meta: { title: 'دستورهای تولید صنعتی' },
  },
  {
    path: '/acc-production-orders/:id',
    name: 'production-acc-production-order-view',
    component: AccProductionOrderView,
    meta: { title: 'دستور تولید صنعتی' },
  },
  {
    path: '/production-boms',
    name: 'production-production-bom-index',
    component: ProductionBomIndex,
    meta: { title: 'فرمول‌های ساخت' },
  },
  {
    path: '/production-boms/:id',
    name: 'production-production-bom-view',
    component: ProductionBomView,
    meta: { title: 'فرمول ساخت' },
  },
  {
    path: '/production-bom-lines',
    name: 'production-production-bom-line-index',
    component: ProductionBomLineIndex,
    meta: { title: 'سطرهای فرمول ساخت' },
  },
  {
    path: '/production-bom-lines/:id',
    name: 'production-production-bom-line-view',
    component: ProductionBomLineView,
    meta: { title: 'سطر فرمول ساخت' },
  },
  {
    path: '/production-plans',
    name: 'production-production-plan-index',
    component: ProductionPlanIndex,
    meta: { title: 'برنامه‌های تولید' },
  },
  {
    path: '/production-plans/:id',
    name: 'production-production-plan-view',
    component: ProductionPlanView,
    meta: { title: 'برنامه تولید' },
  },
  {
    path: '/mf-production-orders',
    name: 'production-mf-production-order-index',
    component: MfProductionOrderIndex,
    meta: { title: 'دستورهای ساخت' },
  },
  {
    path: '/mf-production-orders/:id',
    name: 'production-mf-production-order-view',
    component: MfProductionOrderView,
    meta: { title: 'دستور ساخت' },
  },
  {
    path: '/mf-order-bom-snapshots',
    name: 'production-mf-order-bom-snapshot-index',
    component: MfOrderBomSnapshotIndex,
    meta: { title: 'عکس فرمول دستور' },
  },
  {
    path: '/mf-order-bom-snapshots/:id',
    name: 'production-mf-order-bom-snapshot-view',
    component: MfOrderBomSnapshotView,
    meta: { title: 'سطر عکس فرمول' },
  },
  {
    path: '/mf-material-issues',
    name: 'production-mf-material-issue-index',
    component: MfMaterialIssueIndex,
    meta: { title: 'حواله‌های مواد' },
  },
  {
    path: '/mf-material-issues/:id',
    name: 'production-mf-material-issue-view',
    component: MfMaterialIssueView,
    meta: { title: 'حواله مواد' },
  },
  {
    path: '/mf-material-issue-lines',
    name: 'production-mf-material-issue-line-index',
    component: MfMaterialIssueLineIndex,
    meta: { title: 'سطرهای حواله مواد' },
  },
  {
    path: '/mf-material-issue-lines/:id',
    name: 'production-mf-material-issue-line-view',
    component: MfMaterialIssueLineView,
    meta: { title: 'سطر حواله مواد' },
  },
  {
    path: '/mf-fg-receipts',
    name: 'production-mf-fg-receipt-index',
    component: MfFgReceiptIndex,
    meta: { title: 'رسیدهای محصول' },
  },
  {
    path: '/mf-fg-receipts/:id',
    name: 'production-mf-fg-receipt-view',
    component: MfFgReceiptView,
    meta: { title: 'رسید محصول' },
  },
  {
    path: '/mf-qc-events',
    name: 'production-mf-qc-event-index',
    component: MfQcEventIndex,
    meta: { title: 'رویدادهای کیفیت' },
  },
  {
    path: '/mf-qc-events/:id',
    name: 'production-mf-qc-event-view',
    component: MfQcEventView,
    meta: { title: 'رویداد کیفیت' },
  },
  {
    path: '/mf-scrap-events',
    name: 'production-mf-scrap-event-index',
    component: MfScrapEventIndex,
    meta: { title: 'ضایعات ساخت' },
  },
  {
    path: '/mf-scrap-events/:id',
    name: 'production-mf-scrap-event-view',
    component: MfScrapEventView,
    meta: { title: 'ضایعات ساخت' },
  },
  {
    path: '/mf-work-ops',
    name: 'production-mf-work-op-index',
    component: MfWorkOpIndex,
    meta: { title: 'عملیات کارگاهی' },
  },
  {
    path: '/mf-work-ops/:id',
    name: 'production-mf-work-op-view',
    component: MfWorkOpView,
    meta: { title: 'عملیات کارگاهی' },
  },
  {
    path: '/manufacturing',
    name: 'production-cockpit',
    component: ManufacturingCockpit,
    meta: { title: 'تولید و ساخت' },
  },
]
