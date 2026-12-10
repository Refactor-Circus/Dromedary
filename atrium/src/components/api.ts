import type { components } from '../../../client/src/schema'
import { AtriumIntegrationError } from '@refactor-circus/atrium'

/*
 * The shapes Dromedary's API answers with, and the small things every
 * screen needs to read them.
 */

export type Source = components['schemas']['SourceResource']
export type Conversation = components['schemas']['ConversationResource']
export type Message = components['schemas']['MessageResource']
export type Step = NonNullable<Message['steps']>[number]
export type Chart = components['schemas']['ChartResource']
export type ChartRange = NonNullable<Chart['range']>
export type Definition = components['schemas']['DefinitionResource']
export type VerifiedQuery = components['schemas']['VerifiedQueryResource']
export type TableNote = components['schemas']['TableNoteResource']

/** Whether an answer has settled, so polling can stop. */
export function isSettled(status: string | null | undefined): boolean {
  return status === 'answered' || status === 'failed' || status === 'cancelled'
}

/** The badge color of an answer's status. */
export function statusColor(status: string | null | undefined): 'neutral' | 'info' | 'success' | 'error' | 'warning' {
  switch (status) {
    case 'answered': return 'success'
    case 'failed': return 'error'
    case 'cancelled': return 'warning'
    case 'running': return 'info'
    default: return 'neutral'
  }
}

/** The field errors of a 422 from Dromedary's API, by field; none for any other failure. */
export function fieldErrors(error: unknown): Record<string, string[]> {
  if (!(error instanceof AtriumIntegrationError) || error.status !== 422) {
    return {}
  }

  const errors = (error.body as { errors?: unknown } | null | undefined)?.errors

  return typeof errors === 'object' && errors !== null ? errors as Record<string, string[]> : {}
}

/** The first field error of a failure, when it has one. */
export function firstError(error: unknown): string | null {
  return Object.values(fieldErrors(error))[0]?.[0] ?? null
}

/** The named periods a chart with a time range can be shown for, in the order they are offered. */
export const RANGES: ChartRange[] = [
  'today', 'yesterday', 'last_7_days', 'last_30_days', 'last_90_days', 'last_12_months',
  'this_month', 'last_month', 'this_year', 'all_time'
]

/** The widget a saved chart is placed on an Atrium dashboard as, and its size there. */
export const CHART_WIDGET = { key: 'dromedary.chart', width: 6, height: 3 } as const

/** Whether a chart has no drawing: a saved result, shown as its rows. */
export function isTable(chart: Chart): boolean {
  return (chart.spec as { display?: unknown }).display === 'table'
}

/** A cell as text: figures grouped, nothing for null. */
export function cell(value: unknown): string {
  if (value === null || value === undefined) {
    return ''
  }

  return typeof value === 'number' ? value.toLocaleString() : String(value)
}
