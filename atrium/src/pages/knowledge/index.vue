<script setup lang="ts">
import { integrationData, useAtriumIntegration } from '@refactor-circus/atrium'
import type { Source } from '../../components/api'

/**
 * The `dromedary.sources` screen: the sources the person may query
 * (`dromedary.sources.index`), each leading to what the analyst has been
 * taught about it.
 */
const { t } = useI18n()
const { client } = useAtriumIntegration('dromedary')

const sources = shallowRef<Source[]>([])
const error = shallowRef<unknown>(null)
const pending = ref(true)

useHead({ title: () => t('dromedary.knowledge.title') })

onMounted(async () => {
  try {
    sources.value = client ? integrationData(await client.GET('/sources')).data : []
  } catch (e) {
    error.value = e
  } finally {
    pending.value = false
  }
})
</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar :title="t('dromedary.knowledge.title')" />
    </template>
    <template #body>
      <AtriumIntegrationScreen screen-key="dromedary.sources">
        <AtriumNoAccess v-if="atriumStatus(error) === 403" />
        <UAlert v-else-if="error" color="error" :title="t('dromedary.knowledge.load_failed')" data-testid="dromedary-sources-failed" />
        <USkeleton v-else-if="pending" class="h-24" />
        <UAlert v-else-if="sources.length === 0" color="neutral" variant="subtle" icon="i-lucide-database" :title="t('dromedary.ask.no_sources')" data-testid="dromedary-sources-empty" />
        <div v-else class="space-y-2" data-testid="dromedary-sources">
          <p class="text-sm text-muted">{{ t('dromedary.knowledge.sources') }}</p>
          <UCard v-for="source in sources" :key="source.key" :data-testid="`dromedary-source-${source.key}`">
            <div class="flex flex-wrap items-center justify-between gap-3">
              <p class="font-medium">{{ source.label }}</p>
              <UButton :to="`/dromedary/knowledge/${source.key}`" color="neutral" variant="subtle" trailing-icon="i-lucide-arrow-right" data-testid="dromedary-source-open">
                {{ t('dromedary.knowledge.manage') }}
              </UButton>
            </div>
          </UCard>
        </div>
      </AtriumIntegrationScreen>
    </template>
  </UDashboardPanel>
</template>
