<script setup lang="ts">
import { atriumStatus, integrationData, useAtriumIntegration } from '@refactor-circus/atrium'
import DromedaryChart from './DromedaryChart.vue'
import type { Chart } from './api'

/**
 * The `dromedary.chart` dashboard widget: one saved chart, named by the
 * placement's `chart` setting, drawn over the rows its query returns now,
 * or shown as those rows when the placement's `display` is `table`.
 * Whoever looks at the dashboard can change the period of a chart with a
 * time range, for themselves. A placement without a chart says how to get
 * one; a chart the viewer may not see, or that is no longer saved, says so.
 */
const props = defineProps<{ data?: Record<string, unknown>, settings?: Record<string, unknown> }>()

const { t } = useI18n()
const { client } = useAtriumIntegration('dromedary')

const chart = shallowRef<Chart | null>(null)
const status = ref<'loading' | 'ready' | 'empty' | 'forbidden' | 'gone' | 'failed'>('loading')

const id = computed(() => typeof props.settings?.chart === 'string' ? props.settings.chart : '')

async function load(): Promise<void> {
  if (id.value === '') {
    status.value = 'empty'

    return
  }

  if (!client) {
    status.value = 'failed'

    return
  }

  status.value = 'loading'

  try {
    chart.value = integrationData(await client.GET('/charts/{chart}', { params: { path: { chart: id.value } } })).data
    status.value = 'ready'
  } catch (error) {
    const code = atriumStatus(error)

    status.value = code === 403 ? 'forbidden' : code === 404 ? 'gone' : 'failed'
  }
}

onMounted(() => void load())
watch(id, () => void load())
</script>

<template>
  <div class="h-full" data-testid="dromedary-chart-widget">
    <USkeleton v-if="status === 'loading'" class="h-full min-h-24" />
    <DromedaryChart v-else-if="status === 'ready' && chart" :chart="chart" :table="settings?.display === 'table'" bare />
    <UEmpty
      v-else-if="status === 'empty'"
      icon="i-lucide-chart-column"
      :title="t('dromedary.widget.empty')"
      :description="t('dromedary.widget.empty_description')"
      :actions="[{ label: t('dromedary.widget.browse'), to: '/dromedary/charts', color: 'neutral', variant: 'subtle' }]"
      data-testid="dromedary-chart-widget-empty"
    />
    <AtriumNoAccess v-else-if="status === 'forbidden'" compact data-testid="dromedary-chart-widget-forbidden" />
    <UAlert v-else-if="status === 'gone'" color="warning" variant="subtle" :title="t('dromedary.widget.gone')" data-testid="dromedary-chart-widget-gone" />
    <UAlert v-else color="error" variant="subtle" :title="t('dromedary.chart.failed')" data-testid="dromedary-chart-widget-failed" />
  </div>
</template>
