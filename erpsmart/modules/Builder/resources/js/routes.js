import { translate } from '@/Core/i18n'

import BuilderDefinitionsIndex from './views/BuilderDefinitionsIndex.vue'
import BuilderDefinitionView from './views/BuilderDefinitionView.vue'

export default [
  {
    path: '/builder',
    redirect: { name: 'builder-definitions-index' },
  },
  {
    path: '/builder/definitions',
    name: 'builder-definitions-index',
    component: BuilderDefinitionsIndex,
    meta: {
      title: translate('core::builder.studio'),
      superAdmin: true,
    },
  },
  {
    path: '/builder/definitions/:id',
    name: 'builder-definition-view',
    component: BuilderDefinitionView,
    meta: {
      title: translate('core::builder.definition'),
      superAdmin: true,
    },
  },
]
