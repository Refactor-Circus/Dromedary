import type { AtriumIntegrationScreenData } from '@refactor-circus/atrium'
import { mockPackageApi, type PackageCall } from '@refactor-circus/atrium/testing'
import type { Chart, Conversation, Dashboard, Definition, Message, Source, TableNote, VerifiedQuery } from '../src/components/api'

/*
 * Payloads for the Dromedary suites, typed against Dromedary's generated
 * schema (`client/src/schema.d.ts`), and the `atrium.screens.show` answer
 * each Dromedary page asks for.
 */

export const shop: Source = { key: 'shop', label: 'Shop', share_rows: true, driver: 'database' }

export function chart(overrides: Partial<Chart> = {}): Chart {
  return {
    id: 'chart-1',
    source: 'shop',
    title: 'Revenue by line',
    spec: { mark: 'bar', encoding: { x: { field: 'line' }, y: { field: 'revenue' } } },
    query: 'SELECT line, SUM(total) AS revenue FROM orders GROUP BY line',
    created_at: '2026-12-01T10:00:00Z',
    ...overrides
  }
}

export function rendered(overrides: Partial<Chart> = {}): Chart {
  return chart({
    result: { columns: ['line', 'revenue'], rows: [{ line: 'locks', revenue: 84000 }, { line: 'exits', revenue: 30000 }], truncated: false },
    error: null,
    ...overrides
  })
}

export function question(content = 'Which line sells most?', id = 'question-1'): Message {
  return { id, role: 'user', content, status: null, failure: null, verified: false, usage: null, created_at: '2026-12-01T10:00:00Z' }
}

export function answer(overrides: Partial<Message> = {}): Message {
  return {
    id: 'answer-1',
    role: 'assistant',
    content: 'Locks sell most.',
    status: 'answered',
    failure: null,
    verified: false,
    usage: { input_tokens: 1200, output_tokens: 80, steps: 2 },
    created_at: '2026-12-01T10:00:05Z',
    conversation: 'conversation-1',
    steps: [
      { position: 1, tool: 'list-tables', input: null, row_count: 3, duration_ms: 2, error: null },
      { position: 2, tool: 'run-query', input: 'SELECT line, SUM(total) FROM orders GROUP BY line', row_count: 3, duration_ms: 14, error: null }
    ],
    charts: [],
    ...overrides
  }
}

export function conversation(overrides: Partial<Conversation> = {}): Conversation {
  return {
    id: 'conversation-1',
    source: 'shop',
    title: 'Which line sells most?',
    created_at: '2026-12-01T10:00:00Z',
    updated_at: '2026-12-01T10:00:05Z',
    ...overrides
  }
}

export function dashboard(overrides: Partial<Dashboard> = {}): Dashboard {
  return { id: 'dashboard-1', source: 'shop', name: 'Sales', updated_at: '2026-12-01T10:00:00Z', ...overrides }
}

export const definition: Definition = { id: 'definition-1', source: 'shop', term: 'Big order', slug: 'big-order', meaning: 'Over 25000 cents.', query: 'total > 25000', updated_at: '2026-12-01T10:00:00Z' }

export const verifiedQuery: VerifiedQuery = { id: 'query-1', source: 'shop', question: 'How many orders?', query: 'SELECT COUNT(*) FROM orders', updated_at: '2026-12-01T10:00:00Z' }

export const tableNote: TableNote = { id: 'note-1', source: 'shop', table: 'orders', note: 'One row per line.', updated_at: '2026-12-01T10:00:00Z' }

/** A cursor page, as every Dromedary list answers. */
export function page<T>(data: T[], next: string | null = null): { data: T[], links: Record<string, null>, meta: { path: string, per_page: number, next_cursor: string | null, prev_cursor: null } } {
  return { data, links: { first: null, last: null, prev: null, next: null }, meta: { path: '/api/dromedary', per_page: 25, next_cursor: next, prev_cursor: null } }
}

/** Mocks Dromedary's API loosely: suites answer with the fixtures above. */
export function mockDromedary(routes: Record<string, unknown>): PackageCall[] {
  return mockPackageApi('dromedary', routes as never)
}

/** The calls a mocked API received for one route. */
export function callsTo(calls: readonly PackageCall[], method: string, route: string): PackageCall[] {
  return calls.filter(call => call.method === method && call.route === route)
}

const SCREENS: Record<string, ['list' | 'detail', string]> = {
  'dromedary.conversations': ['list', '/dromedary/conversations'],
  'dromedary.conversation': ['detail', '/dromedary/conversations/:conversation'],
  'dromedary.sources': ['list', '/dromedary/knowledge'],
  'dromedary.knowledge': ['detail', '/dromedary/knowledge/:source'],
  'dromedary.dashboards': ['list', '/dromedary/dashboards'],
  'dromedary.dashboard': ['detail', '/dromedary/dashboards/:dashboard']
}

/** The Dromedary screen `atrium.screens.show` would answer for `path` (`/screens/dromedary.conversation`). */
export function screenFor(path: string, record: unknown): { data: AtriumIntegrationScreenData } {
  const key = decodeURIComponent(path.replace(/^\/screens\//, ''))
  const [kind, route] = SCREENS[key] ?? ['list', '/dromedary/conversations']

  return {
    data: {
      key,
      kind,
      path: route,
      subject_type: null,
      record: typeof record === 'string' ? record : null,
      open_tab: 'overview',
      tabs: [{ key: 'overview', label: 'Overview', icon: null, built_in: true, component: null }],
      sections: { 'header.actions': [], 'before': [], 'after': [], 'aside': [] },
      rows: {}
    }
  }
}
