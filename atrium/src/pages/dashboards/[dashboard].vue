<script setup lang="ts">
import { integrationData, useAtriumIntegration } from '@refactor-circus/atrium'
import DromedaryChart from '../../components/DromedaryChart.vue'
import type { Dashboard } from '../../components/api'

/**
 * The `dromedary.dashboard` screen: a dashboard's pinned charts
 * (`dromedary.dashboards.show`), each drawn over the rows its query returns
 * now, with a button to unpin it (`dromedary.dashboards.unpin`).
 */
const route = useRoute()
const { t } = useI18n()
const { client } = useAtriumIntegration('dromedary')

const id = computed(() => String(route.params.dashboard))
const dashboard = shallowRef<Dashboard | null>(null)
const error = shallowRef<unknown>(null)
const pending = ref(true)

const status = computed(() => atriumStatus(error.value))
const title = computed(() => dashboard.value?.name ?? t('dromedary.dashboard.title'))
const charts = computed(() => dashboard.value?.charts ?? [])

async function load(): Promise<void> {
  if (!client) {
    return
  }

  pending.value = true
  error.value = null

  try {
    dashboard.value = integrationData(await client.GET('/dashboards/{dashboard}', { params: { path: { dashboard: id.value } } })).data
  } catch (e) {
    dashboard.value = null
    error.value = e
  } finally {
    pending.value = false
  }
}

async function unpin(chart: string): Promise<void> {
  if (!client) {
    return
  }

  try {
    dashboard.value = integrationData(await client.DELETE('/dashboards/{dashboard}/charts/{chart}', { params: { path: { dashboard: id.value, chart } } })).data
  } catch (e) {
    error.value = e
  }
}

async function destroy(): Promise<void> {
  if (!client) {
    return
  }

  try {
    integrationData(await client.DELETE('/dashboards/{dashboard}', { params: { path: { dashboard: id.value } } }))

    await navigateTo('/dromedary/dashboards')
  } catch (e) {
    error.value = e
  }
}

watch(id, () => void load(), { immediate: true })

useHead({ title: () => title.value })
</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar :title="title">
        <template #leading>
          <UButton to="/dromedary/dashboards" icon="i-lucide-arrow-left" color="neutral" variant="ghost" :aria-label="t('dromedary.back')" />
        </template>
        <template #right>
          <UButton v-if="dashboard" icon="i-lucide-trash-2" color="neutral" variant="ghost" data-testid="dromedary-dashboard-delete" @click="destroy">
            {{ t('dromedary.dashboard.delete') }}
          </UButton>
        </template>
      </UDashboardNavbar>
    </template>
    <template #body>
      <AtriumIntegrationScreen screen-key="dromedary.dashboard" :record="id">
        <AtriumNoAccess v-if="status === 403" />
        <UAlert v-else-if="status === 404" color="neutral" variant="subtle" icon="i-lucide-search-x" :title="t('dromedary.dashboard.not_found')" data-testid="dromedary-dashboard-not-found" />
        <UAlert v-else-if="error" color="error" :title="t('dromedary.dashboard.load_failed')" data-testid="dromedary-dashboard-failed" />
        <USkeleton v-else-if="pending && !dashboard" class="h-40" />
        <UEmpty
          v-else-if="charts.length === 0"
          icon="i-lucide-chart-column"
          :title="t('dromedary.dashboard.empty')"
          :description="t('dromedary.dashboard.empty_description')"
          data-testid="dromedary-dashboard-empty"
        />
        <div v-else class="grid gap-4 lg:grid-cols-2" data-testid="dromedary-dashboard">
          <DromedaryChart v-for="chart in charts" :key="chart.id" :chart="chart">
            <template #actions>
              <UButton size="sm" color="neutral" variant="ghost" icon="i-lucide-pin-off" data-testid="dromedary-chart-unpin" @click="unpin(chart.id)">
                {{ t('dromedary.dashboard.unpin') }}
              </UButton>
            </template>
          </DromedaryChart>
        </div>
      </AtriumIntegrationScreen>
    </template>
  </UDashboardPanel>
</template>
