import AiProposalIndex from './views/AiProposalIndex.vue'
import AiProposalView from './views/AiProposalView.vue'
import AssistantHome from './views/AssistantHome.vue'
import routes from './routes'

if (window.Innoclapps) {
  Innoclapps.booting((app, router) => {
    routes.forEach(route => router.addRoute(route))
  })
}
