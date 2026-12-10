<script setup lang="ts">
import {
  atriumLayout,
  atriumOrdered,
  integrationData,
  useAtriumApi,
  useAtriumIntegration,
  type AtriumDashboard,
  type AtriumDashboardListResponse,
  type AtriumDashboardResponse
} from '@refactor-circus/atrium'
import { CHART_WIDGET, type Chart } from './api'

/**
 * Places a chart on one of the viewer's Atrium dashboards, or on a new one,
 * as a `dromedary.chart` widget whose setting is the chart's id. The chart
 * is saved first (`dromedary.charts.save`), so it outlives its conversation
 * and everyone the dashboard is shared with can see it. The dashboard is
 * Atrium's: this reads its layout and saves it back with one more widget.
 */
const props = defineProps<{ chart: Chart }>()
const emit = defineEmits<{ saved: [chart: Chart] }>()
const open = defineModel<boolean>('open', { default: false })

const NEW = 'new'

const { t } = useI18n()
const { client } = useAtriumIntegration('dromedary')
const api = useAtriumApi()

const dashboards = shallowRef<AtriumDashboard[]>([])
const chosen = ref('')
const name = ref('')
const working = ref(false)
const failed = ref(false)
const done = ref(false)

const items = computed(() => [
  ...dashboards.value.map(dashboard => ({ value: dashboard.uuid, label: dashboard.name })),
  { value: NEW, label: t('dromedary.add.new') }
])
const ready = computed(() => chosen.value !== '' && (chosen.value !== NEW || name.value.trim() !== ''))

watch(open, async (opened) => {
  if (!opened) {
    return
  }

  failed.value = false
  done.value = false

  try {
    // Only the dashboards the viewer may change.
    dashboards.value = (await api<AtriumDashboardListResponse>('/dashboards')).data.filter(dashboard => dashboard.permission !== 'view')
  } catch {
    dashboards.value = []
  }

  chosen.value = dashboards.value[0]?.uuid ?? NEW
})

async function add(): Promise<void> {
  if (!client || !ready.value) {
    return
  }

  working.value = true
  failed.value = false

  try {
    if (!props.chart.saved) {
      emit('saved', integrationData(await client.POST('/charts/{chart}/save', { params: { path: { chart: props.chart.id } } })).data)
    }

    const uuid = chosen.value === NEW
      ? (await api<{ data: AtriumDashboard }>('/dashboards', { method: 'POST', body: { name: name.value.trim() } })).data.uuid
      : chosen.value

    const dashboard = (await api<AtriumDashboardResponse>(`/dashboards/${encodeURIComponent(uuid)}`)).data

    if (!dashboard) {
      throw new Error('The dashboard is gone.')
    }

    await api(`/dashboards/${encodeURIComponent(uuid)}/layout`, {
      method: 'PUT',
      body: {
        version: dashboard.version,
        widgets: atriumLayout([
          ...atriumOrdered(dashboard.widgets ?? []).map(placement => ({ uuid: placement.uuid, key: placement.key, grid: placement.grid, settings: placement.settings ?? {} })),
          { key: CHART_WIDGET.key, grid: { row: null, column: null, width: CHART_WIDGET.width, height: CHART_WIDGET.height }, settings: { chart: props.chart.id } }
        ])
      }
    })

    done.value = true
    name.value = ''
  } catch {
    failed.value = true
  } finally {
    working.value = false
  }
}
</script>

<template>
  <UModal v-model:open="open" :title="t('dromedary.add.title')" :description="chart.title">
    <template #body>
      <div class="space-y-3" data-testid="dromedary-add">
        <UAlert v-if="done" color="success" variant="subtle" :title="t('dromedary.add.done')" data-testid="dromedary-add-done" />
        <UAlert v-else-if="failed" color="error" variant="subtle" :title="t('dromedary.add.failed')" data-testid="dromedary-add-failed" />
        <UFormField :label="t('dromedary.add.dashboard')" name="dashboard">
          <AtriumSelect v-model="chosen" :items="items" class="w-full" data-testid="dromedary-add-dashboard" />
        </UFormField>
        <UFormField v-if="chosen === NEW" :label="t('dromedary.add.name')" name="name">
          <UInput v-model="name" class="w-full" data-testid="dromedary-add-name" />
        </UFormField>
        <p class="text-sm text-muted">{{ t('dromedary.add.hint') }}</p>
      </div>
    </template>
    <template #footer>
      <UButton icon="i-lucide-layout-dashboard" :loading="working" :disabled="!ready" data-testid="dromedary-add-submit" @click="add">
        {{ t('dromedary.add.submit') }}
      </UButton>
    </template>
  </UModal>
</template>
