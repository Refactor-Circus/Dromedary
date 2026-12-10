<script setup lang="ts">
import { integrationData, useAtriumIntegration } from '@refactor-circus/atrium'
import { RANGES, cell, isTable, type Chart } from './api'

/**
 * One chart: its Vega-Lite spec drawn over the rows its query returns now
 * (`dromedary.charts.show`, unless the chart came with them). A chart whose
 * query takes a time range offers the named periods and two dates of the
 * viewer's own; choosing one asks for that period's rows. The choice is the
 * viewer's and is not stored. A chart without a drawing (a saved result),
 * or one asked to, shows its rows: one figure for a single cell, a table
 * otherwise. The spec is the analyst's, so it is drawn with
 * Vega's expression interpreter (nothing is evaluated as JavaScript) and a
 * loader that loads nothing: the only data a chart can show is its own
 * query's.
 */
const props = defineProps<{
  chart: Chart
  /** Without a card around it, for a place that has its own, such as a dashboard widget. */
  bare?: boolean
  /** Show the rows instead of the drawing. A chart without a drawing always does. */
  table?: boolean
}>()

const { t } = useI18n()
const { client } = useAtriumIntegration('dromedary')

const CUSTOM = 'custom'

const target = useTemplateRef<HTMLElement>('target')
const shown = shallowRef<Chart | null>(null)
const failure = shallowRef<string | null>(null)
const pending = ref(true)
const range = ref<string>(props.chart.range ?? '')
const from = ref('')
const to = ref('')

const ranged = computed(() => props.chart.range !== null && props.chart.range !== undefined)
const asRows = computed(() => props.table === true || isTable(props.chart))
const columns = computed(() => shown.value?.result?.columns ?? [])
const rows = computed(() => (shown.value?.result?.rows ?? []) as Record<string, unknown>[])
/** One table column per result column, read by its exact name: a name may hold dots. */
const tableColumns = computed(() => columns.value.map(column => ({
  id: column,
  header: column,
  accessorFn: (row: Record<string, unknown>) => cell(row[column])
})))
const figure = computed(() => columns.value.length === 1 && rows.value.length === 1 ? rows.value[0]![columns.value[0]!] : undefined)
const ranges = computed(() => [
  ...RANGES.map(value => ({ value, label: t(`dromedary.range.${value}`) })),
  { value: CUSTOM, label: t('dromedary.range.custom') }
])

let finalize: (() => void) | null = null

const refuse = (): Promise<never> => Promise.reject(new Error('Charts load nothing.'))

/** The period to ask for: none for the chart's own, or while two dates are not both picked. */
function period(): Record<string, string> | null {
  if (!ranged.value || range.value === props.chart.range) {
    return {}
  }

  if (range.value !== CUSTOM) {
    return { range: range.value }
  }

  return from.value !== '' && to.value !== '' ? { from: from.value, to: to.value } : null
}

async function draw(fresh = false): Promise<void> {
  const asked = period()

  if (asked === null) {
    return
  }

  pending.value = true
  failure.value = null

  try {
    const query = { ...asked, ...(fresh ? { fresh: true } : {}) }
    const given = props.chart.result !== undefined && Object.keys(query).length === 0

    const chart = given || !client
      ? props.chart
      : integrationData(await client.GET('/charts/{chart}', { params: { path: { chart: props.chart.id }, query } })).data

    shown.value = chart

    if (chart.error) {
      failure.value = chart.error

      return
    }

    if (asRows.value) {
      finalize?.()
      finalize = null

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
watch(() => props.chart.id, () => {
  range.value = props.chart.range ?? ''

  void draw()
})
watch([range, from, to, asRows], () => void draw())
onBeforeUnmount(() => finalize?.())
</script>

<template>
  <div :class="bare ? 'flex h-full flex-col' : 'rounded-lg bg-default p-4 ring ring-default sm:p-6'" :data-testid="`dromedary-chart-${chart.id}`">
    <div class="mb-3 flex min-w-0 flex-wrap items-center justify-between gap-2">
      <h3 class="font-medium" data-testid="dromedary-chart-title">{{ chart.title }}</h3>
      <div class="flex flex-wrap items-center gap-2">
        <template v-if="ranged">
          <AtriumSelect v-model="range" :items="ranges" size="sm" class="w-40" :aria-label="t('dromedary.range.label')" data-testid="dromedary-chart-range" />
          <template v-if="range === CUSTOM">
            <UInput v-model="from" type="date" size="sm" :aria-label="t('dromedary.range.from')" data-testid="dromedary-chart-from" />
            <UInput v-model="to" type="date" size="sm" :aria-label="t('dromedary.range.to')" data-testid="dromedary-chart-to" />
          </template>
        </template>
        <UButton size="sm" color="neutral" variant="ghost" icon="i-lucide-refresh-cw" :aria-label="t('dromedary.chart.refresh')" :loading="pending" data-testid="dromedary-chart-refresh" @click="draw(true)" />
        <slot name="actions" />
      </div>
    </div>

    <UAlert v-if="failure" color="error" variant="subtle" :title="failure" data-testid="dromedary-chart-failed" />
    <USkeleton v-else-if="pending" class="h-48" />
    <template v-else-if="asRows">
      <p v-if="figure !== undefined" class="text-4xl font-semibold tabular-nums" data-testid="dromedary-chart-figure">{{ cell(figure) }}</p>
      <p v-else-if="rows.length === 0" class="text-sm text-muted" data-testid="dromedary-chart-no-rows">{{ t('dromedary.chart.no_rows') }}</p>
      <UTable v-else :data="rows" :columns="tableColumns" sticky class="min-h-0 flex-1" data-testid="dromedary-chart-table" />
    </template>
    <div v-show="!asRows" ref="target" class="w-full" data-testid="dromedary-chart-canvas" />
    <p v-if="shown?.result?.truncated" class="mt-2 text-sm text-muted" data-testid="dromedary-chart-truncated">{{ t('dromedary.chart.truncated') }}</p>
  </div>
</template>
