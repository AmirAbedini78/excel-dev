import AiCopilotDrawer from './components/AiCopilotDrawer.vue'
import ExcelDesk from './components/ExcelDesk.vue'
import OperationsDesk from './components/OperationsDesk.vue'
import SettingsAiBridge from './components/SettingsAiBridge.vue'

if (window.Innoclapps) {
  Innoclapps.booting(function (app, router) {
    app.component('AiCopilotDrawer', AiCopilotDrawer)

    router.addRoute({
      path: '/excel/:section?',
      name: 'excel-desk',
      component: ExcelDesk,
      meta: {
        title: 'اکسل',
      },
    })

    router.addRoute({
      path: '/operations/:section?',
      name: 'operations-desk',
      component: OperationsDesk,
      meta: {
        title: 'عملیات',
      },
    })

    router.addRoute('settings', {
      path: 'ai',
      name: 'settings-aibridge',
      component: SettingsAiBridge,
      meta: {
        title: 'اتصال مدل',
      },
    })
  })
}
