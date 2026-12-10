import AiCopilotDrawer from './components/AiCopilotDrawer.vue'
import SettingsAiBridge from './components/SettingsAiBridge.vue'

if (window.Innoclapps) {
  Innoclapps.booting(function (app, router) {
    app.component('AiCopilotDrawer', AiCopilotDrawer)

    router.addRoute('settings', {
      path: 'ai',
      name: 'settings-aibridge',
      component: SettingsAiBridge,
      meta: {
        title: 'اتصال مدل excel2',
      },
    })
  })
}
