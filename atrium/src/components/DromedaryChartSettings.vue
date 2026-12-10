<script setup lang="ts">
import { integrationData, useAtriumIntegration } from '@refactor-circus/atrium'
import type { Chart } from './api'

/**
 * The settings editor of the `dromedary.chart` widget, which Atrium opens in
 * a dashboard's edit mode and as the widget is added: which saved chart the
 * placement shows (`dromedary.charts.index`), and whether as its drawing or
 * as its rows. It hands the settings back; Atrium stores them when the
 * layout is saved.
 */
const props = defineProps<{
  settings: Record<string, unknown>
  defaults?: Record<string, unknown>
  errors?: Record<string, string[]>
  title?: string
}>()

const emit = defineEmits<{ apply: [settings: Record<string, unknown>] }>()

const { t } = useI18n()
const { client } = useAtriumIntegration('dromedary')

const charts = shallowRef<Chart[]>([])
const pending = ref(true)
const failed = ref(false)
const chosen = ref(typeof props.settings.chart === 'string' ? props.settings.chart : '')
const display = ref(props.settings.display === 'table' ? 'table' : 'auto')

const items = computed(() => charts.value.map(chart => ({ value: chart.id, label: `${chart.title} (${chart.source})` })))
const displays = computed(() => [
  { value: 'auto', label: t('dromedary.settings.display_auto') },
  { value: 'table', label: t('dromedary.settings.display_table') }
])

onMounted(async () => {
  try {
    charts.value = client ? integrationData(await client.GET('/charts', { params: { query: { per_page: 100 } } })).data : []
  } catch {
    failed.value = true
  } finally {
    pending.value = false
  }
})

function apply(): void {
  const { display: _display, ...rest } = props.settings

  emit('apply', { ...rest, chart: chosen.value, ...(display.value === 'table' ? { display: 'table' } : {}) })
}
</script>

<template>
  <div class="space-y-3" data-testid="dromedary-chart-settings">
    <UAlert v-if="failed" color="error" variant="subtle" :title="t('dromedary.charts.load_failed')" data-testid="dromedary-chart-settings-failed" />
    <USkeleton v-else-if="pending" class="h-10" />
    <UEmpty
      v-else-if="items.length === 0"
      icon="i-lucide-bookmark"
      :title="t('dromedary.charts.empty')"
      :description="t('dromedary.charts.empty_description')"
      data-testid="dromedary-chart-settings-empty"
    />
    <template v-else>
      <UFormField :label="t('dromedary.settings.chart')" name="chart" :error="errors?.chart?.[0]">
        <AtriumSelect v-model="chosen" :items="items" :blank="t('dromedary.settings.choose')" class="w-full" data-testid="dromedary-chart-settings-chart" />
      </UFormField>
      <UFormField :label="t('dromedary.settings.display')" name="display">
        <AtriumSelect v-model="display" :items="displays" class="w-full" data-testid="dromedary-chart-settings-display" />
      </UFormField>
      <div class="flex justify-end">
        <UButton :disabled="chosen === ''" data-testid="dromedary-chart-settings-apply" @click="apply">
          {{ t('dromedary.settings.apply') }}
        </UButton>
      </div>
    </template>
  </div>
</template>
