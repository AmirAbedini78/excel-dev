import AssistantHome from './views/AssistantHome.vue'
import { routeView } from '@/AiBridge/routeView'
import AssistantOverview from './views/AssistantOverview.vue'
import AiProposalIndex from './views/AiProposalIndex.vue'
import AiProposalView from './views/AiProposalView.vue'
import AiConversationIndex from './views/AiConversationIndex.vue'
import AiConversationView from './views/AiConversationView.vue'
import AiJobIndex from './views/AiJobIndex.vue'
import AiJobView from './views/AiJobView.vue'
import AiRagSourceIndex from './views/AiRagSourceIndex.vue'
import AiRagSourceView from './views/AiRagSourceView.vue'

export default [
  { path: '/assistant', name: 'assistant-home', component: AssistantHome, meta: { title: 'دستیار هوشمند' } },
  { path: '/assistant/snapshot', name: 'assistant-snapshot', component: routeView(AssistantOverview, { mode: 'snapshot' }), meta: { title: 'نمای لحظه‌ای' } },
  { path: '/assistant/capabilities', name: 'assistant-capabilities', component: routeView(AssistantOverview, { mode: 'capabilities' }), meta: { title: 'قابلیت‌ها' } },
  { path: '/ai-proposals', name: 'assistant-aiproposal-index', component: AiProposalIndex, meta: { title: 'صندوق پیشنهاد' } },
  { path: '/ai-proposals/:id', name: 'assistant-aiproposal-view', component: AiProposalView, meta: { title: 'پیشنهاد' } },
  { path: '/ai-conversations', name: 'assistant-ai-conversation-index', component: AiConversationIndex, meta: { title: 'گفتگوهای دستیار' } },
  { path: '/ai-conversations/:id', name: 'assistant-ai-conversation-view', component: AiConversationView, meta: { title: 'گفتگوی دستیار' } },
  { path: '/ai-jobs', name: 'assistant-ai-job-index', component: AiJobIndex, meta: { title: 'کارهای دستیار' } },
  { path: '/ai-jobs/:id', name: 'assistant-ai-job-view', component: AiJobView, meta: { title: 'کار دستیار' } },
  { path: '/ai-rag-sources', name: 'assistant-ai-rag-source-index', component: AiRagSourceIndex, meta: { title: 'منابع بازیابی' } },
  { path: '/ai-rag-sources/:id', name: 'assistant-ai-rag-source-view', component: AiRagSourceView, meta: { title: 'منبع بازیابی' } },
]
