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
export type Dashboard = components['schemas']['DashboardResource']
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
