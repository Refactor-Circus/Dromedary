<script setup lang="ts">
import { integrationData, useAtriumIntegration } from '@refactor-circus/atrium'
import { firstError, type Chart } from './api'

/**
 * Renames a saved chart (`dromedary.charts.update`): a pencil that opens a
 * field in its place. Whoever saved the chart, and holders of
 * `dromedary.charts.manage`, may; anyone else is told it did not work.
 */
const props = defineProps<{ chart: Chart }>()
const emit = defineEmits<{ changed: [chart: Chart] }>()

const { t } = useI18n()
const { client } = useAtriumIntegration('dromedary')

const editing = ref(false)
const title = ref(props.chart.title)
const working = ref(false)
const failure = ref<string | null>(null)

function start(): void {
  title.value = props.chart.title
  failure.value = null
  editing.value = true
}

async function save(): Promise<void> {
  if (!client || title.value.trim() === '') {
    return
  }

  working.value = true
  failure.value = null

  try {
    emit('changed', integrationData(await client.PATCH('/charts/{chart}', { params: { path: { chart: props.chart.id } }, body: { title: title.value.trim() } })).data)

    editing.value = false
  } catch (error) {
    failure.value = firstError(error) ?? t('dromedary.answer.action_failed')
  } finally {
    working.value = false
  }
}
</script>

<template>
  <div class="flex flex-wrap items-center gap-2" :data-testid="`dromedary-rename-${chart.id}`">
    <template v-if="editing">
      <UInput v-model="title" size="sm" class="w-56" :aria-label="t('dromedary.chart.rename')" data-testid="dromedary-rename-title" @keydown.enter="save" />
      <UButton size="sm" icon="i-lucide-check" :loading="working" :aria-label="t('dromedary.chart.rename_save')" data-testid="dromedary-rename-save" @click="save" />
      <UButton size="sm" color="neutral" variant="ghost" icon="i-lucide-x" :aria-label="t('dromedary.chart.rename_cancel')" data-testid="dromedary-rename-cancel" @click="() => { editing = false }" />
      <UBadge v-if="failure" color="error" variant="subtle" :label="failure" data-testid="dromedary-rename-failed" />
    </template>
    <UButton v-else size="sm" color="neutral" variant="ghost" icon="i-lucide-pencil" :aria-label="t('dromedary.chart.rename')" data-testid="dromedary-rename-start" @click="start" />
  </div>
</template>
