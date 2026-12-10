// Dromedary's Atrium module: every operation of its JSON API has a screen.
// Asking and the conversations list (`dromedary.conversations.*`), one
// conversation with its answers, steps and charts (`dromedary.answers.*`,
// `dromedary.charts.show`), what the analyst has been taught per source
// (`dromedary.definitions.*`, `dromedary.verified-queries.*`,
// `dromedary.table-notes.*`) and the saved charts (`dromedary.charts.*`),
// which the `dromedary.chart` widget draws on Atrium's dashboards.
import './atrium.css'
import { defineAtriumModule } from '@refactor-circus/atrium'
import DromedaryChartSettings from './components/DromedaryChartSettings.vue'
import DromedaryChartWidget from './components/DromedaryChartWidget.vue'
import dromedary_en from './locales/dromedary.en.json'
import { routes } from './routes'

/** Each screen the integration manifest declares, and the page that renders it. */
export const screens: Record<string, string> = {
  'dromedary.conversations': 'dromedary-conversations',
  'dromedary.conversation': 'dromedary-conversations-conversation',
  'dromedary.sources': 'dromedary-knowledge',
  'dromedary.knowledge': 'dromedary-knowledge-source',
  'dromedary.charts': 'dromedary-charts'
}

/**
 * Gives the chart widget its settings editor, on an Atrium that takes one
 * (`useAtrium().widgetSettings()`). An older Atrium has no such method: the
 * widget still draws, and its chart is chosen with "Add to dashboard".
 */
export function registerChartSettings(atrium: object): boolean {
  const register = (atrium as { widgetSettings?: (key: string, component: unknown) => unknown }).widgetSettings

  if (typeof register !== 'function') {
    return false
  }

  register.call(atrium, 'dromedary.chart', DromedaryChartSettings)

  return true
}

/** Dromedary's Atrium module, registered while the dromedary integration is active. */
export default defineAtriumModule({
  key: 'dromedary',
  routes,
  screens,
  widgets: { 'dromedary.chart': DromedaryChartWidget },
  messages: { en: dromedary_en },
  setup({ atrium }) {
    registerChartSettings(atrium)
  }
})
