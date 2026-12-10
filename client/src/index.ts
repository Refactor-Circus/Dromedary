import createClient, { type Client, type ClientOptions } from 'openapi-fetch';

// `tsc` emits no output for the generated `schema.d.ts`, so the import goes
// through `../src/` and resolves the same way from `src/` and from `dist/`.
import type { components, paths } from '../src/schema.js';

export type { components, paths } from '../src/schema.js';

/** A typed fetch client for Dromedary's JSON API. */
export type DromedaryClient = Client<paths>;

/** A data source, as `dromedary.sources.*` answer it. */
export type Source = components['schemas']['SourceResource'];

/** A conversation, as `dromedary.conversations.*` answer it. */
export type Conversation = components['schemas']['ConversationResource'];

/** A question or an answer, as `dromedary.answers.*` answer it. */
export type Message = components['schemas']['MessageResource'];

/** One thing the analyst did while answering. */
export type Step = NonNullable<Message['steps']>[number];

/** A chart, with its rows when one is shown. */
export type Chart = components['schemas']['ChartResource'];

/** A dashboard, as `dromedary.dashboards.*` answer it. */
export type Dashboard = components['schemas']['DashboardResource'];

/** What the business means by a term. */
export type Definition = components['schemas']['DefinitionResource'];

/** A question and the query known to answer it. */
export type VerifiedQuery = components['schemas']['VerifiedQueryResource'];

/** A note about one table of a source. */
export type TableNote = components['schemas']['TableNoteResource'];

/** The states an answer goes through; the last three are final. */
export type AnswerStatus = 'pending' | 'running' | 'answered' | 'failed' | 'cancelled';

/** Whether an answer has settled and polling can stop. */
export function isSettled(status: string | null | undefined): boolean {
  return status === 'answered' || status === 'failed' || status === 'cancelled';
}

/**
 * Create a client for Dromedary's JSON API.
 *
 * `baseUrl` is the host's `dromedary.routes.prefix` URL, for example
 * `https://app.test/api/dromedary`: the client assumes no prefix.
 */
export function createDromedaryClient(options: ClientOptions & { baseUrl: string }): DromedaryClient {
  return createClient<paths>(options);
}
