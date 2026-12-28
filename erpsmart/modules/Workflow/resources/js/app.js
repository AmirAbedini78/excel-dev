import WorkflowDefinitionIndex from './views/WorkflowDefinitionIndex.vue'
import WorkflowDefinitionView from './views/WorkflowDefinitionView.vue'
import WorkflowStepIndex from './views/WorkflowStepIndex.vue'
import WorkflowStepView from './views/WorkflowStepView.vue'
import WorkflowCaseIndex from './views/WorkflowCaseIndex.vue'
import WorkflowCaseView from './views/WorkflowCaseView.vue'
import WorkflowEventIndex from './views/WorkflowEventIndex.vue'
import WorkflowEventView from './views/WorkflowEventView.vue'
import WorkflowStudio from './views/WorkflowStudio.vue'
import routes from './routes'

if (window.Innoclapps) {
  Innoclapps.booting((app, router) => {
    routes.forEach(route => router.addRoute(route))
  })
}
