import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import DromedaryAnswer from '../src/components/DromedaryAnswer.vue'
import DromedaryChart from '../src/components/DromedaryChart.vue'
import { RANGES, isSettled, statusColor } from '../src/components/api'
import { answer, callsTo, chart, mockDromedary, rendered } from './dromedary'
import { chooseOption, mountIntegration, reply, resetPackageApis, selectValue, selectValues, settle } from '@refactor-circus/atrium/testing'

/*
 * One answer (AC 35): its status, analysis, steps and charts; polling until
 * it settles; cancelling, marking correct and saving a chart. Charts are
 * drawn by Vega, stubbed here: what matters is what it is handed.
 */

const { embed, finalize } = vi.hoisted(() => {
  const finalize = vi.fn()

  return { finalize, embed: vi.fn(async () => ({ finalize })) }
})

vi.mock('vega-embed', () => ({ default: embed }))

describe('isSettled() and statusColor()', () => {
  it('settles on answered, failed and cancelled only', () => {
    expect(['pending', 'running', 'answered', 'failed', 'cancelled', null].map(isSettled)).toEqual([false, false, true, true, true, false])
    expect(statusColor('answered')).toBe('success')
    expect(statusColor('failed')).toBe('error')
    expect(statusColor('pending')).toBe('neutral')
  })
})

describe('<DromedaryAnswer>', () => {
  beforeEach(() => {
    embed.mockClear()
    finalize.mockClear()
  })

  afterEach(() => resetPackageApis())

  it('shows a settled answer with its steps and usage, and asks for nothing', async () => {
    const calls = mockDromedary({})

    const wrapper = await mountIntegration(DromedaryAnswer, 'dromedary', { props: { answer: answer() } })
    await settle()

    expect(wrapper.find('[data-testid="dromedary-answer-status"]').text()).toBe('Answered')
    expect(wrapper.find('[data-testid="dromedary-answer-content"]').text()).toBe('Locks sell most.')
    expect(wrapper.find('[data-testid="dromedary-answer-steps-toggle"]').text()).toContain('2 steps')
    expect(wrapper.find('[data-testid="dromedary-answer-usage"]').text()).toContain('1200')
    expect(wrapper.find('[data-testid="dromedary-answer-working"]').exists()).toBe(false)
    expect(wrapper.find('[data-testid="dromedary-answer-cancel"]').exists()).toBe(false)
    expect(calls).toHaveLength(0)
  })

  it('shows the query of each step once the steps are opened', async () => {
    mockDromedary({})

    const wrapper = await mountIntegration(DromedaryAnswer, 'dromedary', {
      props: { answer: answer({ steps: [{ position: 1, tool: 'run-query', input: 'SELECT nope FROM orders', row_count: null, duration_ms: 3, error: 'Query on [shop] failed: no such column: nope' }] }) }
    })

    await wrapper.find('[data-testid="dromedary-answer-steps-toggle"]').trigger('click')
    await settle()

    expect(wrapper.find('[data-testid="dromedary-step-input"]').text()).toBe('SELECT nope FROM orders')
    expect(wrapper.find('[data-testid="dromedary-step-error"]').text()).toContain('no such column')
  })

  it('polls an answer until it settles', async () => {
    const replies = [answer({ status: 'pending', content: null, steps: [], usage: null }), answer({ status: 'running', content: null, steps: [] }), answer()]
    const calls = mockDromedary({ 'GET /answers/{answer}': () => ({ data: replies.shift() ?? answer() }) })

    const wrapper = await mountIntegration(DromedaryAnswer, 'dromedary', {
      props: { answer: answer({ status: 'pending', content: null, steps: [], usage: null }), pollMs: 100 }
    })

    expect(wrapper.find('[data-testid="dromedary-answer-status"]').text()).toBe('Waiting')
    expect(wrapper.find('[data-testid="dromedary-answer-working"]').exists()).toBe(true)

    await vi.waitFor(() => expect(wrapper.find('[data-testid="dromedary-answer-status"]').text()).toBe('Answered'), { timeout: 3000 })

    const polls = callsTo(calls, 'GET', '/answers/{answer}').length

    expect(polls).toBe(3)
    expect(wrapper.find('[data-testid="dromedary-answer-content"]').text()).toBe('Locks sell most.')

    await new Promise(resolve => setTimeout(resolve, 250))

    expect(callsTo(calls, 'GET', '/answers/{answer}')).toHaveLength(polls)
  })

  it('shows why an answer failed', async () => {
    mockDromedary({})

    const wrapper = await mountIntegration(DromedaryAnswer, 'dromedary', {
      props: { answer: answer({ status: 'failed', content: null, failure: 'The analysis ran out of time before reaching an answer.' }) }
    })

    expect(wrapper.find('[data-testid="dromedary-answer-failure"]').text()).toContain('ran out of time')
    expect(wrapper.find('[data-testid="dromedary-answer-verify"]').exists()).toBe(false)
  })

  it('cancels a running answer', async () => {
    const calls = mockDromedary({
      'POST /answers/{answer}/cancel': { data: answer({ status: 'cancelled', content: null }) },
      'GET /answers/{answer}': { data: answer({ status: 'cancelled', content: null }) }
    })

    const wrapper = await mountIntegration(DromedaryAnswer, 'dromedary', { props: { answer: answer({ status: 'running', content: null }), pollMs: 60000 } })

    await wrapper.find('[data-testid="dromedary-answer-cancel"]').trigger('click')
    await settle()

    expect(callsTo(calls, 'POST', '/answers/{answer}/cancel')[0]?.path).toBe('/answers/answer-1/cancel')
    expect(wrapper.find('[data-testid="dromedary-answer-status"]').text()).toBe('Cancelled')
  })

  it('marks an answer correct', async () => {
    const calls = mockDromedary({
      'POST /answers/{answer}/verify': reply(201, { data: { id: 'query-9', source: 'shop', question: 'Q', query: 'SELECT 1', updated_at: '2026-12-01T10:00:00Z' } }),
      'GET /answers/{answer}': { data: answer({ verified: true }) }
    })

    const wrapper = await mountIntegration(DromedaryAnswer, 'dromedary', { props: { answer: answer() } })

    await wrapper.find('[data-testid="dromedary-answer-verify"]').trigger('click')
    await settle()

    expect(callsTo(calls, 'POST', '/answers/{answer}/verify')).toHaveLength(1)
    expect(wrapper.find('[data-testid="dromedary-answer-verified"]').exists()).toBe(true)
    expect(wrapper.find('[data-testid="dromedary-answer-verify"]').exists()).toBe(false)
  })

  it('says so when an action is refused', async () => {
    mockDromedary({ 'POST /answers/{answer}/verify': reply(403) })

    const wrapper = await mountIntegration(DromedaryAnswer, 'dromedary', { props: { answer: answer() } })

    await wrapper.find('[data-testid="dromedary-answer-verify"]').trigger('click')
    await settle()

    expect(wrapper.find('[data-testid="dromedary-answer-action-failed"]').exists()).toBe(true)
  })

  it('draws the answer\'s charts and saves one, then stops keeping it', async () => {
    const calls = mockDromedary({
      'GET /charts/{chart}': { data: rendered() },
      'POST /charts/{chart}/save': { data: chart({ saved: true, saved_at: '2026-12-02T09:00:00Z' }) },
      'DELETE /charts/{chart}/save': { data: chart() }
    })

    const wrapper = await mountIntegration(DromedaryAnswer, 'dromedary', { props: { answer: answer({ charts: [chart()] }) } })
    await settle()

    expect(callsTo(calls, 'GET', '/charts/{chart}')[0]?.path).toBe('/charts/chart-1')
    expect(embed).toHaveBeenCalledTimes(1)

    const toggle = wrapper.find('[data-testid="dromedary-save-toggle"]')

    expect(toggle.text()).toBe('Save')

    await toggle.trigger('click')
    await settle()

    expect(callsTo(calls, 'POST', '/charts/{chart}/save')[0]?.path).toBe('/charts/chart-1/save')
    expect(wrapper.find('[data-testid="dromedary-save-toggle"]').text()).toBe('Saved')

    await wrapper.find('[data-testid="dromedary-save-toggle"]').trigger('click')
    await settle()

    expect(callsTo(calls, 'DELETE', '/charts/{chart}/save')).toHaveLength(1)
    expect(wrapper.find('[data-testid="dromedary-save-toggle"]').text()).toBe('Save')
  })

  it('says so when a chart could not be saved', async () => {
    mockDromedary({ 'GET /charts/{chart}': { data: rendered() }, 'POST /charts/{chart}/save': reply(403) })

    const wrapper = await mountIntegration(DromedaryAnswer, 'dromedary', { props: { answer: answer({ charts: [chart()] }) } })
    await settle()

    await wrapper.find('[data-testid="dromedary-save-toggle"]').trigger('click')
    await settle()

    expect(wrapper.find('[data-testid="dromedary-save-failed"]').exists()).toBe(true)
  })
})

describe('<DromedaryChart>', () => {
  beforeEach(() => embed.mockClear())
  afterEach(() => resetPackageApis())

  it('draws the spec over the chart\'s own rows, evaluating and loading nothing', async () => {
    const calls = mockDromedary({})

    const wrapper = await mountIntegration(DromedaryChart, 'dromedary', { props: { chart: rendered() } })
    await settle()

    expect(calls).toHaveLength(0)
    expect(wrapper.find('[data-testid="dromedary-chart-title"]').text()).toBe('Revenue by line')

    const [, spec, options] = embed.mock.calls[0] as unknown as [HTMLElement, Record<string, unknown>, Record<string, unknown>]

    expect(spec.mark).toBe('bar')
    expect(spec.data).toEqual({ values: [{ line: 'locks', revenue: 84000 }, { line: 'exits', revenue: 30000 }] })
    expect(options.actions).toBe(false)
    expect(options.ast).toBe(true)
    expect(options.expr).toBeTruthy()

    await expect((options.loader as { load: () => Promise<unknown> }).load()).rejects.toThrow('Charts load nothing.')
  })

  it('never lets a spec bring its own data', async () => {
    mockDromedary({})

    await mountIntegration(DromedaryChart, 'dromedary', { props: { chart: rendered({ spec: { mark: 'bar', data: { url: 'https://example.com/x.json' } } }) } })
    await settle()

    const [, spec] = embed.mock.calls[0] as unknown as [HTMLElement, { data: unknown }]

    expect(spec.data).toEqual({ values: [{ line: 'locks', revenue: 84000 }, { line: 'exits', revenue: 30000 }] })
  })

  it('says why a chart could not run, and draws nothing', async () => {
    mockDromedary({})

    const wrapper = await mountIntegration(DromedaryChart, 'dromedary', {
      props: { chart: rendered({ result: { columns: [], rows: [], truncated: false }, error: 'Query rejected: table [secrets] is not available in this source.' }) }
    })
    await settle()

    expect(wrapper.find('[data-testid="dromedary-chart-failed"]').text()).toContain('table [secrets] is not available')
    expect(embed).not.toHaveBeenCalled()
  })

  it('says so when the rows were cut', async () => {
    mockDromedary({})

    const wrapper = await mountIntegration(DromedaryChart, 'dromedary', {
      props: { chart: rendered({ result: { columns: ['line'], rows: [{ line: 'locks' }], truncated: true } }) }
    })
    await settle()

    expect(wrapper.find('[data-testid="dromedary-chart-truncated"]').exists()).toBe(true)
  })

  it('offers no period for a chart whose query takes none', async () => {
    mockDromedary({})

    const wrapper = await mountIntegration(DromedaryChart, 'dromedary', { props: { chart: rendered() } })
    await settle()

    expect(wrapper.find('[data-testid="dromedary-chart-range"]').exists()).toBe(false)
  })

  it('asks for another period of a ranged chart, and for two dates once both are picked', async () => {
    const calls = mockDromedary({ 'GET /charts/{chart}': { data: rendered({ range: 'last_30_days' }) } })

    const wrapper = await mountIntegration(DromedaryChart, 'dromedary', { props: { chart: rendered({ range: 'last_30_days' }) } })
    await settle()

    expect(calls).toHaveLength(0)
    expect(selectValue(wrapper, 'dromedary-chart-range')).toBe('last_30_days')
    expect(selectValues(wrapper, 'dromedary-chart-range')).toEqual([...RANGES, 'custom'])

    await chooseOption(wrapper, 'dromedary-chart-range', 'this_year')
    await settle()

    expect(callsTo(calls, 'GET', '/charts/{chart}')[0]?.query).toEqual({ range: 'this_year' })
    expect(embed).toHaveBeenCalledTimes(2)

    await chooseOption(wrapper, 'dromedary-chart-range', 'custom')
    await wrapper.find('[data-testid="dromedary-chart-from"]').setValue('2026-01-01')
    await settle()

    expect(callsTo(calls, 'GET', '/charts/{chart}')).toHaveLength(1)

    await wrapper.find('[data-testid="dromedary-chart-to"]').setValue('2026-01-31')
    await settle()

    expect(callsTo(calls, 'GET', '/charts/{chart}')[1]?.query).toEqual({ from: '2026-01-01', to: '2026-01-31' })
  })

  it('runs the query again when asked to', async () => {
    const calls = mockDromedary({ 'GET /charts/{chart}': { data: rendered() } })

    const wrapper = await mountIntegration(DromedaryChart, 'dromedary', { props: { chart: rendered() } })
    await settle()

    await wrapper.find('[data-testid="dromedary-chart-refresh"]').trigger('click')
    await settle()

    expect(callsTo(calls, 'GET', '/charts/{chart}')[0]?.query).toEqual({ fresh: 'true' })
  })

  it('shows a saved result as one figure when it is a single cell, and as a table otherwise', async () => {
    mockDromedary({})

    const one = await mountIntegration(DromedaryChart, 'dromedary', {
      props: { chart: rendered({ spec: { display: 'table' }, result: { columns: ['n'], rows: [{ n: 12345 }], truncated: false } }) }
    })
    await settle()

    expect(one.find('[data-testid="dromedary-chart-figure"]').text()).toBe((12345).toLocaleString())
    expect(one.find('[data-testid="dromedary-chart-table"]').exists()).toBe(false)

    const many = await mountIntegration(DromedaryChart, 'dromedary', { props: { chart: rendered({ spec: { display: 'table' } }) } })
    await settle()

    expect(many.find('[data-testid="dromedary-chart-figure"]').exists()).toBe(false)
    expect(many.find('[data-testid="dromedary-chart-table"]').text()).toContain('locks')
    expect(embed).not.toHaveBeenCalled()
  })

  it('shows a drawn chart as its rows when asked to, and says so when there are none', async () => {
    mockDromedary({})

    const wrapper = await mountIntegration(DromedaryChart, 'dromedary', { props: { chart: rendered(), table: true } })
    await settle()

    expect(wrapper.find('[data-testid="dromedary-chart-table"]').text()).toContain('exits')
    expect(embed).not.toHaveBeenCalled()

    const empty = await mountIntegration(DromedaryChart, 'dromedary', {
      props: { chart: rendered({ result: { columns: ['line'], rows: [], truncated: false } }), table: true }
    })
    await settle()

    expect(empty.find('[data-testid="dromedary-chart-no-rows"]').exists()).toBe(true)
  })
})

describe('saving an answer\'s result', () => {
  beforeEach(() => embed.mockClear())
  afterEach(() => resetPackageApis())

  it('saves the result of an answer that ran a query, once, and shows it with the charts', async () => {
    const saved = rendered({ id: 'chart-9', title: 'Which line sells most?', spec: { display: 'table' }, saved: true })
    const calls = mockDromedary({ 'POST /answers/{answer}/result': reply(201, { data: saved }) })

    const wrapper = await mountIntegration(DromedaryAnswer, 'dromedary', { props: { answer: answer() } })
    await settle()

    await wrapper.find('[data-testid="dromedary-answer-save-result"]').trigger('click')
    await settle()

    expect(callsTo(calls, 'POST', '/answers/{answer}/result')[0]?.path).toBe('/answers/answer-1/result')
    expect(wrapper.find('[data-testid="dromedary-chart-chart-9"]').exists()).toBe(true)
    expect(wrapper.find('[data-testid="dromedary-save-toggle"]').text()).toBe('Saved')
    expect(wrapper.find('[data-testid="dromedary-answer-save-result"]').exists()).toBe(false)
  })

  it('offers nothing to save for an answer that ran no query, or has not settled', async () => {
    mockDromedary({ 'GET /answers/{answer}': { data: answer({ status: 'running' }) } })

    const none = await mountIntegration(DromedaryAnswer, 'dromedary', { props: { answer: answer({ steps: [] }) } })
    const running = await mountIntegration(DromedaryAnswer, 'dromedary', { props: { answer: answer({ status: 'running' }), pollMs: 100000 } })
    await settle()

    expect(none.find('[data-testid="dromedary-answer-save-result"]').exists()).toBe(false)
    expect(running.find('[data-testid="dromedary-answer-save-result"]').exists()).toBe(false)

    running.unmount()
  })
})
