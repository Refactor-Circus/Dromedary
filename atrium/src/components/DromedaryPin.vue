<script setup lang="ts">
import { integrationData, useAtriumIntegration } from '@refactor-circus/atrium'
import type { Chart, Dashboard } from './api'

/**
 * Pins a chart to one of its source's dashboards (`dromedary.dashboards.pin`).
 * The dashboards load when the control is first shown.
 */
const props = defineProps<{ chart: Chart }>()

const { t } = useI18n()
const { client } = useAtriumIntegration('dromedary')

const dashboards = shallowRef<Dashboard[]>([])
const chosen = ref('')
const pinned = ref(false)
const failed = ref(false)
const saving = ref(false)

const items = computed(() => dashboards.value.map(dashboard => ({ value: dashboard.id, label: dashboard.name })))

onMounted(async () => {
  try {
    dashboards.value = client ? integrationData(await client.GET('/dashboards', { params: { query: { source: props.chart.source } } })).data : []
  } catch {
    // Without dashboards to offer, the control says there are none.
  }
})

async function pin(): Promise<void> {
  if (!client || chosen.value === '') {
    return
  }

  saving.value = true
  failed.value = false

  try {
    integrationData(await client.POST('/dashboards/{dashboard}/charts', {
      params: { path: { dashboard: chosen.value } },
      body: { chart: props.chart.id }
    }))

    pinned.value = true
  } catch {
    failed.value = true
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div class="flex flex-wrap items-center gap-2" :data-testid="`dromedary-pin-${chart.id}`">
    <UBadge v-if="pinned" color="success" variant="subtle" :label="t('dromedary.chart.pinned')" data-testid="dromedary-pin-done" />
    <UBadge v-else-if="failed" color="error" variant="subtle" :label="t('dromedary.answer.action_failed')" data-testid="dromedary-pin-failed" />
    <span v-if="items.length === 0" class="text-sm text-muted" data-testid="dromedary-pin-none">{{ t('dromedary.chart.no_dashboards') }}</span>
    <template v-else>
      <AtriumSelect v-model="chosen" :items="items" :blank="t('dromedary.chart.pin_to')" class="w-48" data-testid="dromedary-pin-dashboard" />
      <UButton size="sm" color="neutral" variant="subtle" icon="i-lucide-pin" :loading="saving" :disabled="chosen === ''" data-testid="dromedary-pin-submit" @click="pin">
        {{ t('dromedary.chart.pin') }}
      </UButton>
    </template>
  </div>
</template>
