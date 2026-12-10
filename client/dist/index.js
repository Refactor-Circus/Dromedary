import createClient from 'openapi-fetch';
/** Whether an answer has settled and polling can stop. */
export function isSettled(status) {
    return status === 'answered' || status === 'failed' || status === 'cancelled';
}
/**
 * Create a client for Dromedary's JSON API.
 *
 * `baseUrl` is the host's `dromedary.routes.prefix` URL, for example
 * `https://app.test/api/dromedary`: the client assumes no prefix.
 */
export function createDromedaryClient(options) {
    return createClient(options);
}
