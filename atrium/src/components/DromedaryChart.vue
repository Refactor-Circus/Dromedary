<script setup lang="ts">
import { integrationData, useAtriumIntegration } from '@refactor-circus/atrium'
import type { Chart } from './api'

/**
 * One chart: its Vega-Lite spec drawn over the rows its query returns now
 * (`dromedary.charts.show`, unless the chart came with them). The spec is
 * the analyst's, so it is drawn with Vega's expression interpreter (nothing
 * is evaluated as JavaScript) and a loader that loads nothing: the only
 * data a chart can show is its own query's.
 */
const props = defineProps<{ chart: Chart }>()

const { t } = useI18n()
const { client } = useAtriumIntegration('dromedary')

const target = useTemplateRef<HTMLElement>('target')
const shown = shallowRef<Chart | null>(null)
const failure = shallowRef<string | null>(null)
const pending = ref(true)

let finalize: (() => void) | null = null

const refuse = (): Promise<never> => Promise.reject(new Error('Charts load nothing.'))

async function draw(): Promise<void> {
  pending.value = true
  failure.value = null

  try {
    const chart = props.chart.result !== undefined || !client
      ? props.chart
      : integrationData(await client.GET('/charts/{chart}', { params: { path: { chart: props.chart.id } } })).data

    shown.value = chart

    if (chart.error) {
      failure.value = chart.error

      return
    }

    const [{ default: embed }, { expressionInterpreter }] = await Promise.all([import('vega-embed'), import('vega-interpreter')])

    if (!target.value) {
      return
    }

    finalize?.()

    const result = await embed(
      target.value,
      { width: 'container', ...chart.spec, data: { values: chart.result?.rows ?? [] } } as never,
      {
        actions: false,
        renderer: 'svg',
        ast: true,
        expr: expressionInterpreter,
        loader: { load: refuse, sanitize: refuse, http: refuse, file: refuse } as never
      }
    )

    finalize = () => result.finalize()
  } catch {
    failure.value = t('dromedary.chart.failed')
  } finally {
    pending.value = false
  }
}

onMounted(() => void draw())
watch(() => props.chart.id, () => void draw())
onBeforeUnmount(() => finalize?.())
</script>

<template>
  <UCard :data-testid="`dromedary-chart-${chart.id}`">
    <template #header>
      <div class="flex min-w-0 flex-wrap items-center justify-between gap-2">
        <h3 class="font-medium" data-testid="dromedary-chart-title">{{ chart.title }}</h3>
        <slot name="actions" />
      </div>
    </template>

    <UAlert v-if="failure" color="error" variant="subtle" :title="failure" data-testid="dromedary-chart-failed" />
    <USkeleton v-else-if="pending" class="h-48" />
    <div ref="target" class="w-full" data-testid="dromedary-chart-canvas" />
    <p v-if="shown?.result?.truncated" class="mt-2 text-sm text-muted" data-testid="dromedary-chart-truncated">{{ t('dromedary.chart.truncated') }}</p>
  </UCard>
</template>
