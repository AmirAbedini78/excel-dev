import { defineComponent, h } from 'vue'

// A distinct wrapper per route so Vue remounts shared views on navigation.
export function routeView(component, props) {
  return defineComponent({
    name: 'RouteView',
    setup: () => () => h(component, props),
  })
}
