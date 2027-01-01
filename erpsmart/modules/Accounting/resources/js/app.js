import TrialBalanceLineIndex from './views/TrialBalanceLineIndex.vue'
import TrialBalanceLineView from './views/TrialBalanceLineView.vue'
import ChartAccountIndex from './views/ChartAccountIndex.vue'
import ChartAccountView from './views/ChartAccountView.vue'
import VoucherIndex from './views/VoucherIndex.vue'
import VoucherView from './views/VoucherView.vue'
import VoucherLineIndex from './views/VoucherLineIndex.vue'
import VoucherLineView from './views/VoucherLineView.vue'
import EmployeeIndex from './views/EmployeeIndex.vue'
import EmployeeView from './views/EmployeeView.vue'
import PayrollRunIndex from './views/PayrollRunIndex.vue'
import PayrollRunView from './views/PayrollRunView.vue'
import PayrollLineIndex from './views/PayrollLineIndex.vue'
import PayrollLineView from './views/PayrollLineView.vue'
import FixedAssetIndex from './views/FixedAssetIndex.vue'
import FixedAssetView from './views/FixedAssetView.vue'
import AssetEventIndex from './views/AssetEventIndex.vue'
import AssetEventView from './views/AssetEventView.vue'
import PeriodCloseIndex from './views/PeriodCloseIndex.vue'
import PeriodCloseView from './views/PeriodCloseView.vue'
import TaxSubmissionIndex from './views/TaxSubmissionIndex.vue'
import TaxSubmissionView from './views/TaxSubmissionView.vue'
import CostingReports from './views/CostingReports.vue'
import BiReports from './views/BiReports.vue'
import routes from './routes'

if (window.Innoclapps) {
  Innoclapps.booting((app, router) => {
    routes.forEach(route => router.addRoute(route))
  })
}
