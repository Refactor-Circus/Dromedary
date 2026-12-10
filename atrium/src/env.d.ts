/// <reference types="vite/client" />
import type { paths } from '../../client/src/schema'

// Types `useAtriumIntegration('dromedary')` and `mockPackageApi('dromedary', …)`
// by Dromedary's API.
declare module '@refactor-circus/atrium' {
  interface AtriumIntegrationPaths {
    dromedary: paths
  }
}
