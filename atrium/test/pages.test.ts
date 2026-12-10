import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import ConversationPage from '../src/pages/conversations/[conversation].vue'
import ConversationsPage from '../src/pages/conversations/index.vue'
import DashboardPage from '../src/pages/dashboards/[dashboard].vue'
import DashboardsPage from '../src/pages/dashboards/index.vue'
import KnowledgePage from '../src/pages/knowledge/[source].vue'
import SourcesPage from '../src/pages/knowledge/index.vue'
import { answer, callsTo, conversation, dashboard, definition, mockDromedary, page, question, rendered, screenFor, shop, tableNote, verifiedQuery } from './dromedary'
import { chooseOption, clearAtriumData, mockAtriumApi, mockNavigateTo, mountIntegration, reply, resetPackageApis, settle, useRouter, type PackageCall } from '@refactor-circus/atrium/testing'

/*
 * Dromedary's six screens (AC 35), each against the API it calls.
 */

const { api, navigate, embed } = vi.hoisted(() => ({
  api: vi.fn<(path: string, options?: { query?: Record<string, unknown> }) => Promise<unknown>>(),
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

describe('the dromedary.dashboards and dromedary.dashboard screens', () => {
  it('lists the dashboards with their chart counts', async () => {
    mockDromedary({ 'GET /dashboards': page([dashboard({ charts_count: 2 })]), 'GET /sources': { data: [shop] } })

    const wrapper = await mountIntegration(DashboardsPage, 'dromedary', { route: '/dromedary/dashboards' })
    await settle()

    const card = wrapper.find('[data-testid="dromedary-dashboard-dashboard-1"]')

    expect(card.text()).toContain('Sales')
    expect(card.text()).toContain('2 charts')
    expect(card.find('[data-testid="dromedary-dashboard-open"]').attributes('href')).toBe('/dromedary/dashboards/dashboard-1')
  })

  it('creates a dashboard for the only source and reloads', async () => {
    const calls = mockDromedary({ 'GET /dashboards': page([]), 'GET /sources': { data: [shop] }, 'POST /dashboards': reply(201, { data: dashboard() }) })

    const wrapper = await mountIntegration(DashboardsPage, 'dromedary', { route: '/dromedary/dashboards' })
    await settle()

    expect(wrapper.find('[data-testid="dromedary-dashboards-empty"]').exists()).toBe(true)

    await wrapper.find('[data-testid="dromedary-dashboard-name"]').setValue('Sales')
    await wrapper.find('[data-testid="dromedary-dashboard-form"]').trigger('submit')
    await settle()

    expect(callsTo(calls, 'POST', '/dashboards')[0]?.body).toEqual({ source: 'shop', name: 'Sales' })
    expect(callsTo(calls, 'GET', '/dashboards')).toHaveLength(2)
  })

  it('shows no access to those who may not create one', async () => {
    mockDromedary({ 'GET /dashboards': page([]), 'GET /sources': { data: [shop] }, 'POST /dashboards': reply(403) })

    const wrapper = await mountIntegration(DashboardsPage, 'dromedary', { route: '/dromedary/dashboards' })
    await settle()

    await wrapper.find('[data-testid="dromedary-dashboard-name"]').setValue('Sales')
    await wrapper.find('[data-testid="dromedary-dashboard-form"]').trigger('submit')
    await settle()

    expect(wrapper.find('[data-testid="dromedary-dashboard-create"] [data-testid="atrium-no-access"]').exists()).toBe(true)
  })

  it('draws a dashboard\'s charts and unpins one', async () => {
    const calls = mockDromedary({
      'GET /dashboards/{dashboard}': { data: dashboard({ charts: [rendered()] }) },
      'DELETE /dashboards/{dashboard}/charts/{chart}': { data: dashboard({ charts: [] }) }
    })

    const wrapper = await mountIntegration(DashboardPage, 'dromedary', { route: '/dromedary/dashboards/dashboard-1' })
    await settle()

    expect(wrapper.find('[data-testid="dromedary-chart-chart-1"]').text()).toContain('Revenue by line')
    expect(embed).toHaveBeenCalledTimes(1)

    await wrapper.find('[data-testid="dromedary-chart-unpin"]').trigger('click')
    await settle()

    expect(callsTo(calls, 'DELETE', '/dashboards/{dashboard}/charts/{chart}')[0]?.path).toBe('/dashboards/dashboard-1/charts/chart-1')
    expect(wrapper.find('[data-testid="dromedary-dashboard-empty"]').exists()).toBe(true)
  })

  it('deletes a dashboard and goes back to the list', async () => {
    const calls = mockDromedary({ 'GET /dashboards/{dashboard}': { data: dashboard({ charts: [] }) }, 'DELETE /dashboards/{dashboard}': reply(204) })

    const wrapper = await mountIntegration(DashboardPage, 'dromedary', { route: '/dromedary/dashboards/dashboard-1' })
    await settle()

    await wrapper.find('[data-testid="dromedary-dashboard-delete"]').trigger('click')
    await settle()

    expect(callsTo(calls, 'DELETE', '/dashboards/{dashboard}')).toHaveLength(1)
    expect(navigate).toHaveBeenCalledWith('/dromedary/dashboards')
  })

  it('says so for a dashboard that is gone', async () => {
    mockDromedary({ 'GET /dashboards/{dashboard}': reply(404) })

    const wrapper = await mountIntegration(DashboardPage, 'dromedary', { route: '/dromedary/dashboards/dashboard-1' })
    await settle()

    expect(wrapper.find('[data-testid="dromedary-dashboard-not-found"]').exists()).toBe(true)
  })
})
