import AssistantHome from './views/AssistantHome.vue'
import AiProposalIndex from './views/AiProposalIndex.vue'
import AiProposalView from './views/AiProposalView.vue'

export default [
  {
    path: '/assistant',
    name: 'assistant-home',
    component: AssistantHome,
    meta: { title: 'دستیار هوشمند' },
  },
  {
    path: '/ai-proposals',
    name: 'assistant-aiproposal-index',
    component: AiProposalIndex,
    meta: { title: 'صندوق پیشنهاد' },
  },
  {
    path: '/ai-proposals/:id',
    name: 'assistant-aiproposal-view',
    component: AiProposalView,
    meta: { title: 'پیشنهاد' },
  },
]
