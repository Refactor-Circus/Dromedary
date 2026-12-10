import type { RouteRecordRaw } from 'vue-router'

/**
 * Dromedary's pages, added to Atrium's router before its first navigation.
 * Names follow Nuxt's file-based ones, which the screen declarations name.
 */
export const routes: RouteRecordRaw[] = [
  { path: '/dromedary/conversations/:conversation', name: 'dromedary-conversations-conversation', component: () => import('./pages/conversations/[conversation].vue') },
  { path: '/dromedary/conversations', name: 'dromedary-conversations', component: () => import('./pages/conversations/index.vue') },
  { path: '/dromedary/knowledge/:source', name: 'dromedary-knowledge-source', component: () => import('./pages/knowledge/[source].vue') },
  { path: '/dromedary/knowledge', name: 'dromedary-knowledge', component: () => import('./pages/knowledge/index.vue') },
  { path: '/dromedary/dashboards/:dashboard', name: 'dromedary-dashboards-dashboard', component: () => import('./pages/dashboards/[dashboard].vue') },
  { path: '/dromedary/dashboards', name: 'dromedary-dashboards', component: () => import('./pages/dashboards/index.vue') }
]
