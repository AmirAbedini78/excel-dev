import AiCopilotDrawer from './components/AiCopilotDrawer.vue'
import DomainSurface from './components/DomainSurface.vue'
import ShellMappingPage from './views/ShellMappingPage.vue'
import WorkspaceAccessPage from './views/WorkspaceAccessPage.vue'
import { routeView } from './routeView'

const excelTargets = {
  master: '/parties',
  accounting: '/trial-balance-lines',
  accounting_settings: '/accounting-settings',
  purchase_by_party: '/purchase-by-party',
  inventory: '/inventory-positions',
  sales: '/sales-docs',
  treasury: '/cash-accounts',
  purchasing: '/purchase-docs',
  procurement: '/procurement',
  trading_cockpit: '/procurement',
  production: '/manufacturing',
  manufacturing: '/manufacturing',
  manufacturing_cockpit: '/manufacturing',
  trade: '/trading',
  trading: '/trading',
  workflows: '/workflow-studio',
  p2p: '/p2p-match',
  industrial: '/employees',
  crm: '/crm-customers',
  costing: '/costing-reports',
  bi: '/bi-reports',
  ai: '/assistant',
  proposals: '/ai-proposals',
  agent: '/assistant',
  dashboard: '/workbench/calendar',
  calendar: '/workbench/calendar',
  companies: '/work-companies',
  systems: '/portal-systems',
  monthly: '/monthly-plans',
  daily: '/daily-plans',
  custom_fields: '/legacy-fields',
  choices: '/workbench/choices',
  kanban: '/workbench/kanban',
  notes: '/legacy-notes',
  modules: '/workbench/modules',
  phonebook: '/legacy-phonebook',
  shares: '/workbench/shares',
  performance: '/workbench/performance',
  library: '/legacy-library',
  access: '/settings/workspace-access',
  platform: '/settings/saas',
  settings: '/settings',
}

const operationsTargets = {
  snapshot: '/assistant/snapshot',
  capabilities: '/assistant/capabilities',
  master: '/parties',
  trial: '/trial-balance-lines',
  proposals: '/ai-proposals',
}

if (window.Innoclapps) {
  Innoclapps.booting(function (app, router) {
    app.component('AiCopilotDrawer', AiCopilotDrawer)

    router.addRoute({
      path: '/excel/:section?',
      name: 'excel-desk',
      redirect: to => excelTargets[to.params.section] || '/assistant',
    })

    router.addRoute({
      path: '/operations/:section?',
      name: 'operations-desk',
      redirect: to => operationsTargets[to.params.section] || '/assistant/snapshot',
    })

    router.addRoute({
      path: '/procurement',
      name: 'procurement',
      component: routeView(DomainSurface, {
        kind: 'procurement',
        title: 'میز خرید و بازرگانی',
        description: 'نمای خرید، دریافت کالا و تطبیق فاکتورهای تأمین‌کننده.',
      }),
      meta: { title: 'میز خرید و بازرگانی' },
    })

    router.addRoute({
      path: '/settings/shell-mapping',
      name: 'shell-mapping',
      component: ShellMappingPage,
      meta: { title: 'نگاشت هویت' },
    })

    router.addRoute({
      path: '/settings/workspace-access',
      name: 'workspace-access',
      component: WorkspaceAccessPage,
      meta: { title: 'دسترسی اعضای محیط کاری' },
    })

    router.addRoute({
      path: '/operations-center',
      name: 'operations-center',
      component: routeView(DomainSurface, {
        kind: 'operations',
        title: 'مرکز عملیات',
        description: 'خلاصه وضعیت ماژول‌های عملیاتی شرکت.',
      }),
      meta: { title: 'مرکز عملیات' },
    })
  })
}
