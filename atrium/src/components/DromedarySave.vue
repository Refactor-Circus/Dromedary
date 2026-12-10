<script setup lang="ts">
import { integrationData, useAtriumIntegration } from '@refactor-circus/atrium'
import DromedaryAddToDashboard from './DromedaryAddToDashboard.vue'
import type { Chart } from './api'

/**
 * What a person does with a chart they like: save it
 * (`dromedary.charts.save`, undone with `dromedary.charts.unsave`), so it is
 * kept without its conversation, and place it on an Atrium dashboard.
 */
const props = defineProps<{ chart: Chart }>()
const emit = defineEmits<{ changed: [chart: Chart] }>()

const { t } = useI18n()
const { client } = useAtriumIntegration('dromedary')

const current = shallowRef<Chart>(props.chart)
const adding = ref(false)
const working = ref(false)
const failed = ref(false)

watch(() => props.chart, (chart) => {
  current.value = chart
})

function took(chart: Chart): void {
  current.value = { ...current.value, saved: chart.saved, saved_at: chart.saved_at }

  emit('changed', current.value)
}

async function toggle(): Promise<void> {
  if (!client) {
    return
  }

  working.value = true
  failed.value = false

  try {
    const params = { path: { chart: current.value.id } }

    took(integrationData(current.value.saved
      ? await client.DELETE('/charts/{chart}/save', { params })
      : await client.POST('/charts/{chart}/save', { params })).data)
  } catch {
    failed.value = true
  } finally {
    working.value = false
  }
}
</script>

<template>
  <div class="flex flex-wrap items-center gap-2" :data-testid="`dromedary-save-${chart.id}`">
    <UBadge v-if="failed" color="error" variant="subtle" :label="t('dromedary.answer.action_failed')" data-testid="dromedary-save-failed" />
    <UButton
      size="sm"
      color="neutral"
      :variant="current.saved ? 'solid' : 'subtle'"
      :icon="current.saved ? 'i-lucide-bookmark-check' : 'i-lucide-bookmark'"
      :loading="working"
      data-testid="dromedary-save-toggle"
      @click="toggle"
    >
      {{ current.saved ? t('dromedary.chart.saved') : t('dromedary.chart.save') }}
    </UButton>
    <UButton size="sm" color="neutral" variant="subtle" icon="i-lucide-layout-dashboard" data-testid="dromedary-save-add" @click="() => { adding = true }">
      {{ t('dromedary.chart.add') }}
    </UButton>
    <DromedaryAddToDashboard v-model:open="adding" :chart="current" @saved="took" />
  </div>
</template>
