import { translate } from '@/Core/i18n'

import routes from './routes'

if (window.Innoclapps) {
  Innoclapps.booting((app, router) => {
    routes.forEach(route => router.addRoute(route))

    router.addRoute('settings', {
      path: 'software-customization',
      name: 'settings-software-customization',
      redirect: { name: 'builder-definitions-index' },
      meta: {
        title: translate('core::builder.studio'),
        superAdmin: true,
      },
    })
  })
}
