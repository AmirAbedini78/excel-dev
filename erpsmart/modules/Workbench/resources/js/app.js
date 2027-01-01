import SorResourceIndex from '@/AiBridge/components/SorResourceIndex.vue'
import SorResourceView from '@/AiBridge/components/SorResourceView.vue'
import { routeView } from '@/AiBridge/routeView'

import catalog from './catalog'
import WorkbenchPage from './views/WorkbenchPage.vue'

const pages = {
  calendar: 'تقویم',
  kanban: 'کانبان',
  choices: 'فهرست‌های انتخابی',
  shares: 'اشتراک‌گذاری',
  performance: 'کارایی',
  modules: 'مرکز ماژول‌ها',
  profile: 'پروفایل کسب‌وکار',
  enterprise: 'ماژول‌های سازمانی',
}

const related = {
  'suite-carts': [
    {
      name: 'suite-cart-lines',
      title: 'اقلام سبد',
      linked: true,
      parentKey: 'cart_id',
      columns: [
        { key: 'item_id', label: 'کالا' },
        { key: 'quantity', label: 'مقدار' },
        { key: 'unit_price', label: 'فی' },
        { key: 'discount_percent', label: 'تخفیف %' },
        { key: 'tax_percent', label: 'مالیات %' },
      ],
    },
  ],
}

if (window.Innoclapps) {
  Innoclapps.booting((app, router) => {
    Object.entries(pages).forEach(([page, title]) => {
      router.addRoute({
        path: `/workbench/${page}`,
        name: `workbench-${page}`,
        component: routeView(WorkbenchPage, { page, title }),
        meta: { title },
      })
    })
    catalog.forEach(([name, title]) => {
      router.addRoute({
        path: `/${name}`,
        name: `workbench-${name}-index`,
        component: routeView(SorResourceIndex, {
          resourceName: name,
          emptyTitle: title,
          emptyDescription: 'رکوردی برای شرکت فعال ثبت نشده است.',
        }),
        meta: { title },
      })
      router.addRoute({
        path: `/${name}/:id`,
        name: `workbench-${name}-view`,
        component: routeView(SorResourceView, {
          resourceName: name,
          indexRoute: `workbench-${name}-index`,
          titleFallback: title,
          relatedGroups: related[name] || [],
        }),
        meta: { title },
      })
    })
  })
}
