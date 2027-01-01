import WorkflowDefinitionIndex from './views/WorkflowDefinitionIndex.vue'
import WorkflowDefinitionView from './views/WorkflowDefinitionView.vue'
import WorkflowStepIndex from './views/WorkflowStepIndex.vue'
import WorkflowStepView from './views/WorkflowStepView.vue'
import WorkflowCaseIndex from './views/WorkflowCaseIndex.vue'
import WorkflowCaseView from './views/WorkflowCaseView.vue'
import WorkflowEventIndex from './views/WorkflowEventIndex.vue'
import WorkflowEventView from './views/WorkflowEventView.vue'
import WorkflowStudio from './views/WorkflowStudio.vue'

export default [
  {
    path: '/workflow-definitions',
    name: 'workflow-workflow-definition-index',
    component: WorkflowDefinitionIndex,
    meta: { title: 'تعریف فرآیندها' },
  },
  {
    path: '/workflow-definitions/:id',
    name: 'workflow-workflow-definition-view',
    component: WorkflowDefinitionView,
    meta: { title: 'تعریف فرآیند' },
  },
  {
    path: '/workflow-steps',
    name: 'workflow-workflow-step-index',
    component: WorkflowStepIndex,
    meta: { title: 'گام‌های فرآیند' },
  },
  {
    path: '/workflow-steps/:id',
    name: 'workflow-workflow-step-view',
    component: WorkflowStepView,
    meta: { title: 'گام فرآیند' },
  },
  {
    path: '/workflow-cases',
    name: 'workflow-workflow-case-index',
    component: WorkflowCaseIndex,
    meta: { title: 'پرونده‌های فرآیند' },
  },
  {
    path: '/workflow-cases/:id',
    name: 'workflow-workflow-case-view',
    component: WorkflowCaseView,
    meta: { title: 'پرونده فرآیند' },
  },
  {
    path: '/workflow-events',
    name: 'workflow-workflow-event-index',
    component: WorkflowEventIndex,
    meta: { title: 'رویدادهای فرآیند' },
  },
  {
    path: '/workflow-events/:id',
    name: 'workflow-workflow-event-view',
    component: WorkflowEventView,
    meta: { title: 'رویداد فرآیند' },
  },
  {
    path: '/workflow-studio',
    name: 'workflow-studio',
    component: WorkflowStudio,
    meta: { title: 'استودیو فرآیند' },
  },
]
