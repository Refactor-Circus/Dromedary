<script setup lang="ts">
import { integrationData, useAtriumIntegration } from '@refactor-circus/atrium'
import DromedaryChart from '../../components/DromedaryChart.vue'
import DromedaryRename from '../../components/DromedaryRename.vue'
import DromedarySave from '../../components/DromedarySave.vue'
import type { Chart } from '../../components/api'

/**
 * The `dromedary.charts` screen: the saved charts of the sources the viewer
 * may query (`dromedary.charts.index`), each drawn over the rows its query
 * returns now, with the controls to rename it, place it on a dashboard or
 * stop keeping it.
 */
const { t } = useI18n()
const { client } = useAtriumIntegration('dromedary')

const charts = shallowRef<Chart[]>([])
const error = shallowRef<unknown>(null)
const pending = ref(true)

useHead({ title: () => t('dromedary.charts.title') })

async function load(): Promise<void> {
  if (!client) {
    return
  }

  pending.value = true
  error.value = null

  try {
    charts.value = integrationData(await client.GET('/charts', { params: { query: { per_page: 100 } } })).data
  } catch (e) {
    error.value = e
  } finally {
    pending.value = false
  }
}

/** A chart that is no longer saved leaves the list. */
function changed(chart: Chart): void {
  if (!chart.saved) {
    charts.value = charts.value.filter(other => other.id !== chart.id)
  }
}

/** A renamed chart keeps its place and its rows. */
function renamed(chart: Chart): void {
  charts.value = charts.value.map(other => other.id === chart.id ? { ...other, title: chart.title } : other)
}

onMounted(() => void load())
</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar :title="t('dromedary.charts.title')" />
    </template>
    <template #body>
      <AtriumIntegrationScreen screen-key="dromedary.charts">
        <div class="space-y-4" data-testid="dromedary-charts-page">
          <AtriumNoAccess v-if="atriumStatus(error) === 403" />
          <UAlert v-else-if="error" color="error" :title="t('dromedary.charts.load_failed')" data-testid="dromedary-charts-failed" />
          <USkeleton v-else-if="pending && charts.length === 0" class="h-48" />
          <UEmpty
            v-else-if="charts.length === 0"
            icon="i-lucide-bookmark"
            :title="t('dromedary.charts.empty')"
            :description="t('dromedary.charts.empty_description')"
            data-testid="dromedary-charts-empty"
          />
          <div v-else class="grid gap-4 lg:grid-cols-2" data-testid="dromedary-charts">
            <DromedaryChart v-for="chart in charts" :key="chart.id" :chart="chart">
              <template #actions>
                <DromedaryRename :chart="chart" @changed="renamed" />
                <DromedarySave :chart="chart" @changed="changed" />
              </template>
            </DromedaryChart>
          </div>
        </div>
      </AtriumIntegrationScreen>
    </template>
  </UDashboardPanel>
</template>
