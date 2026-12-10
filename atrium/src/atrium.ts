// Dromedary's Atrium module: every operation of its JSON API has a screen.
// Asking and the conversations list (`dromedary.conversations.*`), one
// conversation with its answers, steps and charts (`dromedary.answers.*`,
// `dromedary.charts.show`), what the analyst has been taught per source
// (`dromedary.definitions.*`, `dromedary.verified-queries.*`,
// `dromedary.table-notes.*`) and dashboards of pinned charts
// (`dromedary.dashboards.*`).
import './atrium.css'
import { defineAtriumModule } from '@refactor-circus/atrium'
import dromedary_en from './locales/dromedary.en.json'
import { routes } from './routes'

/** Each screen the integration manifest declares, and the page that renders it. */
export const screens: Record<string, string> = {
  'dromedary.conversations': 'dromedary-conversations',
  'dromedary.conversation': 'dromedary-conversations-conversation',
  'dromedary.sources': 'dromedary-knowledge',
  'dromedary.knowledge': 'dromedary-knowledge-source',
  'dromedary.dashboards': 'dromedary-dashboards',
  'dromedary.dashboard': 'dromedary-dashboards-dashboard'
}

/** Dromedary's Atrium module, registered while the dromedary integration is active. */
export default defineAtriumModule({
  key: 'dromedary',
  routes,
  screens,
  messages: { en: dromedary_en }
})
