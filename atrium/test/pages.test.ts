import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import ConversationPage from '../src/pages/conversations/[conversation].vue'
import ConversationsPage from '../src/pages/conversations/index.vue'
import ChartsPage from '../src/pages/charts/index.vue'
import DromedaryAddToDashboard from '../src/components/DromedaryAddToDashboard.vue'
import DromedaryChartSettings from '../src/components/DromedaryChartSettings.vue'
import DromedaryChartWidget from '../src/components/DromedaryChartWidget.vue'
import { registerChartSettings } from '../src/atrium'
import KnowledgePage from '../src/pages/knowledge/[source].vue'
import SourcesPage from '../src/pages/knowledge/index.vue'
import { answer, callsTo, chart, conversation, definition, mockDromedary, page, question, rendered, screenFor, shop, tableNote, verifiedQuery } from './dromedary'
import { chooseOption, clearAtriumData, mockAtriumApi, mockNavigateTo, mountIntegration, reply, resetPackageApis, selectValues, settle, useRouter, type PackageCall } from '@refactor-circus/atrium/testing'

/*
 * Dromedary's five screens, its dashboard widget and the control that
 * places a chart on an Atrium dashboard, each against the API it calls.
 */

const { api, navigate, embed } = vi.hoisted(() => ({
  api: vi.fn<(path: string, options?: { query?: Record<string, unknown>, method?: string, body?: unknown }) => Promise<unknown>>(),
  navigate: vi.fn(),
  embed: vi.fn(async () => ({ finalize: () => undefined }))
}))

vi.mock('vega-embed', () => ({ default: embed }))

mockAtriumApi(api)
mockNavigateTo(navigate)

beforeEach(() => {
  clearAtriumData()
  api.mockReset()
  api.mockImplementation(async (path, options) => screenFor(path, options?.query?.record))
  navigate.mockReset()
  embed.mockClear()
})

afterEach(async () => {
  resetPackageApis()
  await useRouter().replace('/')
})

describe('the dromedary.conversations screen', () => {
  it('lists the conversations, each opening its own page', async () => {
    mockDromedary({ 'GET /conversations': page([conversation(), conversation({ id: 'conversation-2', title: 'How many orders?' })]), 'GET /sources': { data: [shop] } })

    const wrapper = await mountIntegration(ConversationsPage, 'dromedary', { route: '/dromedary/conversations' })
    await settle()

    const first = wrapper.find('[data-testid="dromedary-conversation-conversation-1"]')

    expect(first.text()).toContain('Which line sells most?')
    expect(first.text()).toContain('shop')
    expect(first.find('[data-testid="dromedary-conversation-open"]').attributes('href')).toBe('/dromedary/conversations/conversation-1')
    expect(wrapper.find('[data-testid="dromedary-conversation-conversation-2"]').exists()).toBe(true)
  })

  it('says so when nothing has been asked', async () => {
    mockDromedary({ 'GET /conversations': page([]), 'GET /sources': { data: [shop] } })

    const wrapper = await mountIntegration(ConversationsPage, 'dromedary', { route: '/dromedary/conversations' })
    await settle()

    expect(wrapper.find('[data-testid="dromedary-conversations-empty"]').exists()).toBe(true)
  })

  it('loads the next page on demand', async () => {
    const calls = mockDromedary({
      'GET /conversations': (call: PackageCall) => call.query.cursor === 'next-1' ? page([conversation({ id: 'conversation-2' })]) : page([conversation()], 'next-1'),
      'GET /sources': { data: [shop] }
    })

    const wrapper = await mountIntegration(ConversationsPage, 'dromedary', { route: '/dromedary/conversations' })
    await settle()

    await wrapper.find('[data-testid="dromedary-conversations-more"]').trigger('click')
    await settle()

    expect(callsTo(calls, 'GET', '/conversations').at(-1)?.query).toEqual({ cursor: 'next-1' })
    expect(wrapper.find('[data-testid="dromedary-conversation-conversation-2"]').exists()).toBe(true)
    expect(wrapper.find('[data-testid="dromedary-conversations-more"]').exists()).toBe(false)
  })

  it('asks a question about the only source and opens the conversation', async () => {
    const calls = mockDromedary({
      'GET /conversations': page([]),
      'GET /sources': { data: [shop] },
      'POST /conversations': reply(202, { data: answer({ status: 'pending', content: null, steps: [] }) })
    })

    const wrapper = await mountIntegration(ConversationsPage, 'dromedary', { route: '/dromedary/conversations' })
    await settle()

    await wrapper.find('[data-testid="dromedary-ask-question"]').setValue('Which line sells most?')
    await wrapper.find('[data-testid="dromedary-ask-form"]').trigger('submit')
    await settle()

    expect(callsTo(calls, 'POST', '/conversations')[0]?.body).toEqual({ source: 'shop', question: 'Which line sells most?' })
    expect(navigate).toHaveBeenCalledWith('/dromedary/conversations/conversation-1')
  })

  it('offers the sources when there are several, and asks the chosen one', async () => {
    const calls = mockDromedary({
      'GET /conversations': page([]),
      'GET /sources': { data: [shop, { key: 'crm', label: 'CRM', share_rows: false }] },
      'POST /conversations': reply(202, { data: answer({ status: 'pending' }) })
    })

    const wrapper = await mountIntegration(ConversationsPage, 'dromedary', { route: '/dromedary/conversations' })
    await settle()

    await chooseOption(wrapper, 'dromedary-ask-source', 'crm')
    await wrapper.find('[data-testid="dromedary-ask-question"]').setValue('How many leads?')
    await wrapper.find('[data-testid="dromedary-ask-form"]').trigger('submit')
    await settle()

    expect(callsTo(calls, 'POST', '/conversations')[0]?.body).toEqual({ source: 'crm', question: 'How many leads?' })
  })

  it('says why a question was refused', async (context) => {
    for (const [status, body, text] of [
      [422, { errors: { source: ['You may not query the data source [shop].'] } }, 'You may not query the data source [shop].'],
      [429, undefined, 'Too many questions'],
      [403, undefined, 'You may not ask questions about this source.']
    ] as const) {
      resetPackageApis()
      mockDromedary({ 'GET /conversations': page([]), 'GET /sources': { data: [shop] }, 'POST /conversations': reply(status, body) })

      const wrapper = await mountIntegration(ConversationsPage, 'dromedary', { route: '/dromedary/conversations' })
      await settle()

      await wrapper.find('[data-testid="dromedary-ask-question"]').setValue('Refused?')
      await wrapper.find('[data-testid="dromedary-ask-form"]').trigger('submit')
      await settle()

      expect(wrapper.find('[data-testid="dromedary-ask-error"]').text(), context.task.name).toContain(text)
      expect(navigate).not.toHaveBeenCalled()

      wrapper.unmount()
    }
  })

  it('says so when no source is available', async () => {
    mockDromedary({ 'GET /conversations': page([]), 'GET /sources': { data: [] } })

    const wrapper = await mountIntegration(ConversationsPage, 'dromedary', { route: '/dromedary/conversations' })
    await settle()

    expect(wrapper.find('[data-testid="dromedary-ask-no-sources"]').exists()).toBe(true)
    expect(wrapper.find('[data-testid="dromedary-ask-form"]').exists()).toBe(false)
  })
})

describe('the dromedary.conversation screen', () => {
  const shown = { data: conversation({ messages: [question(), answer()] }) }

  it('shows each question with its answer', async () => {
    const calls = mockDromedary({ 'GET /conversations/{conversation}': shown })

    const wrapper = await mountIntegration(ConversationPage, 'dromedary', { route: '/dromedary/conversations/conversation-1' })
    await settle()

    expect(callsTo(calls, 'GET', '/conversations/{conversation}')[0]?.path).toBe('/conversations/conversation-1')
    expect(wrapper.find('[data-testid="dromedary-question-question-1"]').text()).toBe('Which line sells most?')
    expect(wrapper.find('[data-testid="dromedary-answer-answer-1"]').text()).toContain('Locks sell most.')
  })

  it('goes on with the conversation and its source', async () => {
    const calls = mockDromedary({
      'GET /conversations/{conversation}': shown,
      'POST /conversations': reply(202, { data: answer({ id: 'answer-2', status: 'pending', content: null }) })
    })

    const wrapper = await mountIntegration(ConversationPage, 'dromedary', { route: '/dromedary/conversations/conversation-1' })
    await settle()

    expect(wrapper.find('[data-testid="dromedary-ask-source"]').exists()).toBe(false)

    const loads = callsTo(calls, 'GET', '/conversations/{conversation}').length

    await wrapper.find('[data-testid="dromedary-ask-question"]').setValue('And last month?')
    await wrapper.find('[data-testid="dromedary-ask-form"]').trigger('submit')
    await settle()

    expect(callsTo(calls, 'POST', '/conversations')[0]?.body).toEqual({ source: 'shop', question: 'And last month?', conversation: 'conversation-1' })
    expect(callsTo(calls, 'GET', '/conversations/{conversation}')).toHaveLength(loads + 1)
  })

  it('deletes the conversation and goes back to the list', async () => {
    const calls = mockDromedary({ 'GET /conversations/{conversation}': shown, 'DELETE /conversations/{conversation}': reply(204) })

    const wrapper = await mountIntegration(ConversationPage, 'dromedary', { route: '/dromedary/conversations/conversation-1' })
    await settle()

    await wrapper.find('[data-testid="dromedary-conversation-delete"]').trigger('click')
    await settle()

    expect(callsTo(calls, 'DELETE', '/conversations/{conversation}')).toHaveLength(1)
    expect(navigate).toHaveBeenCalledWith('/dromedary/conversations')
  })

  it('says so for a conversation that is gone or someone else\'s', async () => {
    mockDromedary({ 'GET /conversations/{conversation}': reply(404) })

    const missing = await mountIntegration(ConversationPage, 'dromedary', { route: '/dromedary/conversations/conversation-1' })
    await settle()

    expect(missing.find('[data-testid="dromedary-conversation-not-found"]').exists()).toBe(true)

    missing.unmount()
    resetPackageApis()
    mockDromedary({ 'GET /conversations/{conversation}': reply(403) })

    const forbidden = await mountIntegration(ConversationPage, 'dromedary', { route: '/dromedary/conversations/conversation-1' })
    await settle()

    expect(forbidden.find('[data-testid="atrium-no-access"]').exists()).toBe(true)
  })
})

describe('the dromedary.sources and dromedary.knowledge screens', () => {
  const knowledge = {
    'GET /sources/{source}/definitions': page([definition]),
    'GET /sources/{source}/verified-queries': page([verifiedQuery]),
    'GET /sources/{source}/table-notes': page([tableNote])
  }

  it('lists the sources, each leading to its knowledge', async () => {
    mockDromedary({ 'GET /sources': { data: [shop] } })

    const wrapper = await mountIntegration(SourcesPage, 'dromedary', { route: '/dromedary/knowledge' })
    await settle()

    expect(wrapper.find('[data-testid="dromedary-source-shop"]').text()).toContain('Shop')
    expect(wrapper.find('[data-testid="dromedary-source-open"]').attributes('href')).toBe('/dromedary/knowledge/shop')
  })

  it('shows the definitions, verified queries and table notes of a source', async () => {
    const calls = mockDromedary(knowledge)

    const wrapper = await mountIntegration(KnowledgePage, 'dromedary', { route: '/dromedary/knowledge/shop' })
    await settle()

    expect(callsTo(calls, 'GET', '/sources/{source}/definitions')[0]?.path).toBe('/sources/shop/definitions')
    expect(wrapper.find('[data-testid="dromedary-definition-definition-1"]').text()).toContain('Big order')
    expect(wrapper.find('[data-testid="dromedary-query-query-1"]').text()).toContain('SELECT COUNT(*) FROM orders')
    expect(wrapper.find('[data-testid="dromedary-note-note-1"]').text()).toContain('One row per line.')
  })

  it('adds a definition and reloads', async () => {
    const calls = mockDromedary({ ...knowledge, 'POST /sources/{source}/definitions': reply(201, { data: definition }) })

    const wrapper = await mountIntegration(KnowledgePage, 'dromedary', { route: '/dromedary/knowledge/shop' })
    await settle()

    const loads = callsTo(calls, 'GET', '/sources/{source}/definitions').length

    await wrapper.find('[data-testid="dromedary-definition-term"]').setValue('Active customer')
    await wrapper.find('[data-testid="dromedary-definition-meaning"]').setValue('Ordered in the last 90 days.')
    await wrapper.find('[data-testid="dromedary-definition-form"]').trigger('submit')
    await settle()

    expect(callsTo(calls, 'POST', '/sources/{source}/definitions')[0]?.body).toEqual({ term: 'Active customer', meaning: 'Ordered in the last 90 days.' })
    expect(callsTo(calls, 'GET', '/sources/{source}/definitions')).toHaveLength(loads + 1)
    expect((wrapper.find('[data-testid="dromedary-definition-term"]').element as HTMLInputElement).value).toBe('')
  })

  it('shows why sql was refused, on its field', async () => {
    mockDromedary({ ...knowledge, 'POST /sources/{source}/verified-queries': reply(422, { errors: { query: ['Query rejected: [DELETE] is not allowed; this connection is read-only.'] } }) })

    const wrapper = await mountIntegration(KnowledgePage, 'dromedary', { route: '/dromedary/knowledge/shop' })
    await settle()

    await wrapper.find('[data-testid="dromedary-query-question"]').setValue('Gone?')
    await wrapper.find('[data-testid="dromedary-query-query"]').setValue('DELETE FROM orders')
    await wrapper.find('[data-testid="dromedary-query-form"]').trigger('submit')
    await settle()

    expect(wrapper.find('[data-testid="dromedary-query-form"]').text()).toContain('[DELETE] is not allowed')
    expect(wrapper.find('[data-testid="dromedary-knowledge-save-failed"]').exists()).toBe(false)
  })

  it('adds a table note, and deletes each kind', async () => {
    const calls = mockDromedary({
      ...knowledge,
      'POST /sources/{source}/table-notes': reply(201, { data: tableNote }),
      'DELETE /definitions/{definition}': reply(204),
      'DELETE /verified-queries/{verifiedQuery}': reply(204),
      'DELETE /table-notes/{tableNote}': reply(204)
    })

    const wrapper = await mountIntegration(KnowledgePage, 'dromedary', { route: '/dromedary/knowledge/shop' })
    await settle()

    await wrapper.find('[data-testid="dromedary-note-table"]').setValue('products')
    await wrapper.find('[data-testid="dromedary-note-note"]').setValue('Prices in cents.')
    await wrapper.find('[data-testid="dromedary-note-form"]').trigger('submit')
    await settle()

    expect(callsTo(calls, 'POST', '/sources/{source}/table-notes')[0]?.body).toEqual({ table: 'products', note: 'Prices in cents.' })

    for (const kind of ['definition', 'query', 'note']) {
      await wrapper.find(`[data-testid="dromedary-${kind}-delete"]`).trigger('click')
      await settle()
    }

    expect(callsTo(calls, 'DELETE', '/definitions/{definition}')[0]?.path).toBe('/definitions/definition-1')
    expect(callsTo(calls, 'DELETE', '/verified-queries/{verifiedQuery}')[0]?.path).toBe('/verified-queries/query-1')
    expect(callsTo(calls, 'DELETE', '/table-notes/{tableNote}')[0]?.path).toBe('/table-notes/note-1')
  })

  it('shows no access to those who may not read knowledge', async () => {
    mockDromedary({ 'GET /sources/{source}/definitions': reply(403), 'GET /sources/{source}/verified-queries': reply(403), 'GET /sources/{source}/table-notes': reply(403) })

    const wrapper = await mountIntegration(KnowledgePage, 'dromedary', { route: '/dromedary/knowledge/shop' })
    await settle()

    expect(wrapper.find('[data-testid="atrium-no-access"]').exists()).toBe(true)
    expect(wrapper.find('[data-testid="dromedary-knowledge"]').exists()).toBe(false)
  })
})

describe('the dromedary.charts screen', () => {
  it('draws the saved charts, and drops one that is no longer kept', async () => {
    const saved = rendered({ saved: true, saved_at: '2026-12-02T09:00:00Z' })
    const calls = mockDromedary({ 'GET /charts': page([saved]), 'DELETE /charts/{chart}/save': { data: chart() } })

    const wrapper = await mountIntegration(ChartsPage, 'dromedary', { route: '/dromedary/charts' })
    await settle()

    expect(callsTo(calls, 'GET', '/charts')[0]?.query).toEqual({ per_page: '100' })
    expect(wrapper.find('[data-testid="dromedary-chart-chart-1"]').exists()).toBe(true)
    expect(wrapper.find('[data-testid="dromedary-save-toggle"]').text()).toBe('Saved')

    await wrapper.find('[data-testid="dromedary-save-toggle"]').trigger('click')
    await settle()

    expect(callsTo(calls, 'DELETE', '/charts/{chart}/save')).toHaveLength(1)
    expect(wrapper.find('[data-testid="dromedary-charts-empty"]').exists()).toBe(true)
  })

  it('says so when there are none, and when they cannot be read', async () => {
    mockDromedary({ 'GET /charts': page([]) })

    const empty = await mountIntegration(ChartsPage, 'dromedary', { route: '/dromedary/charts' })
    await settle()

    expect(empty.find('[data-testid="dromedary-charts-empty"]').exists()).toBe(true)

    resetPackageApis()
    mockDromedary({ 'GET /charts': reply(500) })

    const failed = await mountIntegration(ChartsPage, 'dromedary', { route: '/dromedary/charts' })
    await settle()

    expect(failed.find('[data-testid="dromedary-charts-failed"]').exists()).toBe(true)
  })
})

describe('the dromedary.chart widget', () => {
  it('draws the saved chart its placement names', async () => {
    const calls = mockDromedary({ 'GET /charts/{chart}': { data: rendered({ saved: true, range: 'last_30_days' }) } })

    const wrapper = await mountIntegration(DromedaryChartWidget, 'dromedary', { props: { data: {}, settings: { chart: 'chart-1' } } })
    await settle()

    expect(callsTo(calls, 'GET', '/charts/{chart}')[0]?.path).toBe('/charts/chart-1')
    expect(wrapper.find('[data-testid="dromedary-chart-title"]').text()).toBe('Revenue by line')
    expect(wrapper.find('[data-testid="dromedary-chart-range"]').exists()).toBe(true)
    expect(embed).toHaveBeenCalledTimes(1)
  })

  it('says how to get a chart when the placement names none', async () => {
    const calls = mockDromedary({})

    const wrapper = await mountIntegration(DromedaryChartWidget, 'dromedary', { props: { data: {}, settings: {} } })
    await settle()

    expect(calls).toHaveLength(0)
    expect(wrapper.find('[data-testid="dromedary-chart-widget-empty"]').exists()).toBe(true)
  })

  it.each([[403, 'forbidden'], [404, 'gone'], [500, 'failed']])('says so for a chart answered with %i', async (status, state) => {
    mockDromedary({ 'GET /charts/{chart}': reply(status) })

    const wrapper = await mountIntegration(DromedaryChartWidget, 'dromedary', { props: { data: {}, settings: { chart: 'chart-1' } } })
    await settle()

    expect(wrapper.find(`[data-testid="dromedary-chart-widget-${state}"]`).exists()).toBe(true)
    expect(embed).not.toHaveBeenCalled()
  })
})

describe('<DromedaryAddToDashboard>', () => {
  const mine = { uuid: 'dash-1', name: 'Sales', permission: 'owner', version: 3 }
  const theirs = { uuid: 'dash-2', name: 'Company', permission: 'view', version: 1 }
  /** The modal is teleported to the body; the one just opened is the last there. */
  const inModal = <T extends HTMLElement>(testid: string): T | null => [...document.body.querySelectorAll<T>(`[data-testid="${testid}"]`)].at(-1) ?? null

  const placed = { uuid: 'placement-1', key: 'polycart.open-carts', grid: { row: 0, column: 0, width: 8, height: 2 }, settings: { limit: 5 } }

  function atrium(dashboard: Record<string, unknown> = { ...mine, widgets: [placed] }): void {
    api.mockImplementation(async (path, options) => {
      if (path === '/dashboards' && options?.method === 'POST') {
        return { data: { uuid: 'dash-9', name: 'Fresh', permission: 'owner', version: 1, widgets: [] } }
      }

      if (path === '/dashboards') {
        return { data: [mine, theirs] }
      }

      if (path === '/dashboards/dash-9') {
        return { data: { uuid: 'dash-9', name: 'Fresh', permission: 'owner', version: 1, widgets: [] } }
      }

      return path.endsWith('/layout') ? { data: dashboard } : { data: dashboard }
    })
  }

  it('saves the chart and adds it to a dashboard the viewer may change, after what is there', async () => {
    atrium()
    const calls = mockDromedary({ 'POST /charts/{chart}/save': { data: chart({ saved: true }) } })

    const wrapper = await mountIntegration(DromedaryAddToDashboard, 'dromedary', { props: { chart: chart(), open: false } })
    await wrapper.setProps({ open: true })
    await settle()

    expect(selectValues(wrapper, 'dromedary-add-dashboard')).toEqual(['dash-1', 'new'])

    inModal('dromedary-add-submit')?.click()
    await settle()

    expect(callsTo(calls, 'POST', '/charts/{chart}/save')).toHaveLength(1)

    const layout = api.mock.calls.find(([path]) => path === '/dashboards/dash-1/layout')

    expect(layout?.[1]?.method).toBe('PUT')
    expect(layout?.[1]?.body).toEqual({
      version: 3,
      widgets: [
        { uuid: 'placement-1', widget_key: 'polycart.open-carts', grid_row: 0, grid_column: 0, grid_width: 8, grid_height: 2, settings: { limit: 5 } },
        { widget_key: 'dromedary.chart', grid_row: 1, grid_column: 0, grid_width: 6, grid_height: 3, settings: { chart: 'chart-1' } }
      ]
    })
    expect(inModal('dromedary-add-done')).not.toBeNull()

    wrapper.unmount()
  })

  it('adds an already saved chart to a new dashboard without saving it again', async () => {
    atrium()
    const calls = mockDromedary({})

    const wrapper = await mountIntegration(DromedaryAddToDashboard, 'dromedary', { props: { chart: chart({ saved: true }), open: false } })
    await wrapper.setProps({ open: true })
    await settle()

    await chooseOption(wrapper, 'dromedary-add-dashboard', 'new')
    await settle()

    const name = inModal<HTMLInputElement>('dromedary-add-name')!

    name.value = 'Fresh'
    name.dispatchEvent(new Event('input'))
    await settle()

    inModal('dromedary-add-submit')?.click()
    await settle()

    expect(calls).toHaveLength(0)
    expect(api.mock.calls.find(([path, options]) => path === '/dashboards' && options?.method === 'POST')?.[1]?.body).toEqual({ name: 'Fresh' })
    expect(api.mock.calls.find(([path]) => path === '/dashboards/dash-9/layout')?.[1]?.body).toEqual({
      version: 1,
      widgets: [{ widget_key: 'dromedary.chart', grid_row: 0, grid_column: 0, grid_width: 6, grid_height: 3, settings: { chart: 'chart-1' } }]
    })

    wrapper.unmount()
  })

  it('says so when the dashboard could not be changed', async () => {
    atrium()
    api.mockImplementation(async (path) => {
      if (path.endsWith('/layout')) {
        throw new Error('409')
      }

      return path === '/dashboards' ? { data: [mine] } : { data: { ...mine, widgets: [] } }
    })
    mockDromedary({})

    const wrapper = await mountIntegration(DromedaryAddToDashboard, 'dromedary', { props: { chart: chart({ saved: true }), open: false } })
    await wrapper.setProps({ open: true })
    await settle()

    inModal('dromedary-add-submit')?.click()
    await settle()

    expect(inModal('dromedary-add-failed')).not.toBeNull()

    wrapper.unmount()
  })
})

describe('renaming a saved chart', () => {
  it('renames it in place', async () => {
    const saved = rendered({ saved: true, saved_at: '2026-12-02T09:00:00Z' })
    const calls = mockDromedary({ 'GET /charts': page([saved]), 'PATCH /charts/{chart}': { data: chart({ saved: true, title: 'Sales by line' }) } })

    const wrapper = await mountIntegration(ChartsPage, 'dromedary', { route: '/dromedary/charts' })
    await settle()

    await wrapper.find('[data-testid="dromedary-rename-start"]').trigger('click')
    await wrapper.find('[data-testid="dromedary-rename-title"]').setValue('Sales by line')
    await wrapper.find('[data-testid="dromedary-rename-save"]').trigger('click')
    await settle()

    expect(callsTo(calls, 'PATCH', '/charts/{chart}')[0]?.body).toEqual({ title: 'Sales by line' })
    expect(wrapper.find('[data-testid="dromedary-chart-title"]').text()).toBe('Sales by line')
    expect(wrapper.find('[data-testid="dromedary-rename-title"]').exists()).toBe(false)
  })

  it('says so when the viewer may not rename it, and can be cancelled', async () => {
    mockDromedary({ 'GET /charts': page([rendered({ saved: true })]), 'PATCH /charts/{chart}': reply(403) })

    const wrapper = await mountIntegration(ChartsPage, 'dromedary', { route: '/dromedary/charts' })
    await settle()

    await wrapper.find('[data-testid="dromedary-rename-start"]').trigger('click')
    await wrapper.find('[data-testid="dromedary-rename-title"]').setValue('Mine now')
    await wrapper.find('[data-testid="dromedary-rename-save"]').trigger('click')
    await settle()

    expect(wrapper.find('[data-testid="dromedary-rename-failed"]').exists()).toBe(true)

    await wrapper.find('[data-testid="dromedary-rename-cancel"]').trigger('click')

    expect(wrapper.find('[data-testid="dromedary-chart-title"]').text()).toBe('Revenue by line')
  })
})

describe('the dromedary.chart widget\'s settings editor', () => {
  it('offers the saved charts and hands back the chosen one, as a chart or as its rows', async () => {
    const calls = mockDromedary({ 'GET /charts': page([chart({ saved: true }), chart({ id: 'chart-2', title: 'Open orders', saved: true })]) })

    const wrapper = await mountIntegration(DromedaryChartSettings, 'dromedary', { props: { settings: { chart: 'chart-1', display: 'table', kept: 1 } } })
    await settle()

    expect(callsTo(calls, 'GET', '/charts')[0]?.query).toEqual({ per_page: '100' })
    expect(selectValues(wrapper, 'dromedary-chart-settings-chart')).toEqual(['', 'chart-1', 'chart-2'])

    await chooseOption(wrapper, 'dromedary-chart-settings-chart', 'chart-2')
    await wrapper.find('[data-testid="dromedary-chart-settings-apply"]').trigger('click')

    await chooseOption(wrapper, 'dromedary-chart-settings-display', 'auto')
    await wrapper.find('[data-testid="dromedary-chart-settings-apply"]').trigger('click')

    expect(wrapper.emitted('apply')).toEqual([[{ kept: 1, chart: 'chart-2', display: 'table' }], [{ kept: 1, chart: 'chart-2' }]])
  })

  it('says so when there is nothing saved to choose, and when the charts cannot be read', async () => {
    mockDromedary({ 'GET /charts': page([]) })

    const empty = await mountIntegration(DromedaryChartSettings, 'dromedary', { props: { settings: {} } })
    await settle()

    expect(empty.find('[data-testid="dromedary-chart-settings-empty"]').exists()).toBe(true)

    resetPackageApis()
    mockDromedary({ 'GET /charts': reply(500) })

    const failed = await mountIntegration(DromedaryChartSettings, 'dromedary', { props: { settings: {} } })
    await settle()

    expect(failed.find('[data-testid="dromedary-chart-settings-failed"]').exists()).toBe(true)
  })

  it('is registered on an Atrium that takes widget settings editors, and skipped on one that does not', () => {
    const registered = new Map<string, unknown>()
    const atrium = { widgetSettings(key: string, component: unknown) { registered.set(key, component) } }

    expect(registerChartSettings(atrium)).toBe(true)
    expect(registered.get('dromedary.chart')).toBe(DromedaryChartSettings)
    expect(registerChartSettings({})).toBe(false)
  })

  it('shows the rows of a placement set to a table', async () => {
    mockDromedary({ 'GET /charts/{chart}': { data: rendered({ saved: true }) } })

    const wrapper = await mountIntegration(DromedaryChartWidget, 'dromedary', { props: { data: {}, settings: { chart: 'chart-1', display: 'table' } } })
    await settle()

    expect(wrapper.find('[data-testid="dromedary-chart-table"]').exists()).toBe(true)
    expect(embed).not.toHaveBeenCalled()
  })
})

