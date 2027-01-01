import AiProposalIndex from './views/AiProposalIndex.vue'
import AiProposalView from './views/AiProposalView.vue'
import AssistantHome from './views/AssistantHome.vue'
import AiConversationIndex from './views/AiConversationIndex.vue'
import AiConversationView from './views/AiConversationView.vue'
import AiJobIndex from './views/AiJobIndex.vue'
import AiJobView from './views/AiJobView.vue'
import AiRagSourceIndex from './views/AiRagSourceIndex.vue'
import AiRagSourceView from './views/AiRagSourceView.vue'
import SettingsAiBridge from './views/SettingsAiBridge.vue'
import routes from './routes'

if (window.Innoclapps) {
  Innoclapps.booting((app, router) => {
    routes.forEach(route => router.addRoute(route))
    router.addRoute('settings', {
      path: 'ai',
      name: 'settings-aibridge',
      component: SettingsAiBridge,
      meta: { title: 'اتصال مدل' },
    })
  })
}
