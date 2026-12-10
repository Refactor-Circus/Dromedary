<script setup lang="ts">
import { integrationData, useAtriumIntegration } from '@refactor-circus/atrium'
import DromedaryChart from './DromedaryChart.vue'
import DromedarySave from './DromedarySave.vue'
import { isSettled, isTable, statusColor, type Chart, type Message } from './api'

/**
 * One answer: its status, the written analysis, the steps the analyst took
 * (with their query) and the charts it rendered. While the answer has not
 * settled it is polled (`dromedary.answers.show`). It can be cancelled while
 * it runs, and marked correct once answered.
 */
const props = withDefaults(defineProps<{ answer: Message, pollMs?: number }>(), { pollMs: 1500 })

const { t } = useI18n()
const { client } = useAtriumIntegration('dromedary')

const current = shallowRef<Message>(props.answer)
const failed = ref(false)
const acting = ref(false)

let timer: ReturnType<typeof setTimeout> | null = null

const settled = computed(() => isSettled(current.value.status))
const steps = computed(() => current.value.steps ?? [])
const charts = computed(() => current.value.charts ?? [])
/** An answer that ran a query can have its result saved, once: a chart without a drawing. */
const savable = computed(() => current.value.status === 'answered'
  && steps.value.some(step => step.tool === 'run-query' && step.error === null)
  && !charts.value.some(isTable))
const usage = computed(() => current.value.usage as { input_tokens?: number, output_tokens?: number } | null)

async function refresh(): Promise<void> {
  if (!client) {
    return
  }

  try {
    current.value = integrationData(await client.GET('/answers/{answer}', { params: { path: { answer: current.value.id } } })).data
  } catch {
    // A failed poll is tried again on the next tick.
  }

  schedule()
}

function schedule(): void {
  if (timer !== null) {
    clearTimeout(timer)
    timer = null
  }

  if (!settled.value) {
    timer = setTimeout(() => void refresh(), props.pollMs)
  }
}

async function act(action: 'cancel' | 'verify'): Promise<void> {
  if (!client) {
    return
  }

  acting.value = true
  failed.value = false

  try {
    const path = { answer: current.value.id }

    if (action === 'cancel') {
      integrationData(await client.POST('/answers/{answer}/cancel', { params: { path } }))
    } else {
      integrationData(await client.POST('/answers/{answer}/verify', { params: { path } }))
    }

    await refresh()
  } catch {
    failed.value = true
  } finally {
    acting.value = false
  }
}

watch(() => props.answer, (answer) => {
  current.value = answer
  schedule()
})

async function saveResult(): Promise<void> {
  if (!client) {
    return
  }

  acting.value = true
  failed.value = false

  try {
    const chart: Chart = integrationData(await client.POST('/answers/{answer}/result', { params: { path: { answer: current.value.id } } })).data

    current.value = { ...current.value, charts: [...charts.value, chart] }
  } catch {
    failed.value = true
  } finally {
    acting.value = false
  }
}

onMounted(schedule)
onBeforeUnmount(() => {
  if (timer !== null) {
    clearTimeout(timer)
  }
})
</script>

<template>
  <UCard :data-testid="`dromedary-answer-${current.id}`" :data-status="current.status">
    <template #header>
      <div class="flex min-w-0 flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
          <UBadge :color="statusColor(current.status)" variant="subtle" :label="t(`dromedary.answer.status.${current.status ?? 'pending'}`)" data-testid="dromedary-answer-status" />
          <UBadge v-if="current.verified" color="success" variant="subtle" icon="i-lucide-badge-check" :label="t('dromedary.answer.verified')" data-testid="dromedary-answer-verified" />
        </div>
        <div class="flex items-center gap-2">
          <UButton v-if="!settled" size="sm" color="neutral" variant="ghost" icon="i-lucide-square" :loading="acting" data-testid="dromedary-answer-cancel" @click="act('cancel')">
            {{ t('dromedary.answer.cancel') }}
          </UButton>
          <UButton v-if="savable" size="sm" color="neutral" variant="subtle" icon="i-lucide-table" :loading="acting" data-testid="dromedary-answer-save-result" @click="saveResult">
            {{ t('dromedary.answer.save_result') }}
          </UButton>
          <UButton v-if="current.status === 'answered' && !current.verified" size="sm" color="neutral" variant="subtle" icon="i-lucide-check" :loading="acting" data-testid="dromedary-answer-verify" @click="act('verify')">
            {{ t('dromedary.answer.verify') }}
          </UButton>
        </div>
      </div>
    </template>

    <UAlert v-if="failed" color="error" variant="subtle" :title="t('dromedary.answer.action_failed')" class="mb-3" data-testid="dromedary-answer-action-failed" />
    <UAlert v-if="current.failure" color="error" variant="subtle" :title="current.failure" class="mb-3" data-testid="dromedary-answer-failure" />
    <p v-if="!settled" class="text-sm text-muted" data-testid="dromedary-answer-working">{{ t('dromedary.answer.working') }}</p>
    <p v-if="current.content" class="whitespace-pre-wrap" data-testid="dromedary-answer-content">{{ current.content }}</p>

    <div v-if="charts.length > 0" class="mt-4 grid gap-4" data-testid="dromedary-answer-charts">
      <DromedaryChart v-for="chart in charts" :key="chart.id" :chart="chart">
        <template #actions>
          <DromedarySave :chart="chart" />
        </template>
      </DromedaryChart>
    </div>

    <UCollapsible v-if="steps.length > 0" class="mt-4" data-testid="dromedary-answer-steps">
      <UButton color="neutral" variant="ghost" size="sm" icon="i-lucide-list-tree" trailing-icon="i-lucide-chevron-down" data-testid="dromedary-answer-steps-toggle">
        {{ t('dromedary.answer.steps', { count: steps.length }) }}
      </UButton>
      <template #content>
        <div class="mt-2 space-y-3">
          <div v-for="step in steps" :key="step.position" class="rounded-md border border-default p-3" :data-testid="`dromedary-step-${step.position}`">
            <div class="flex flex-wrap items-center gap-2 text-sm">
              <UBadge color="neutral" variant="subtle" size="sm" :label="step.tool" />
              <span v-if="step.row_count !== null" class="text-muted tabular-nums">{{ t('dromedary.answer.rows', { count: step.row_count }) }}</span>
              <span v-if="step.duration_ms !== null" class="text-muted tabular-nums">{{ step.duration_ms }} ms</span>
            </div>
            <pre v-if="step.input" class="mt-2 overflow-x-auto text-xs" data-testid="dromedary-step-input">{{ step.input }}</pre>
            <p v-if="step.error" class="mt-2 text-sm text-error" data-testid="dromedary-step-error">{{ step.error }}</p>
          </div>
        </div>
      </template>
    </UCollapsible>

    <p v-if="settled && usage?.input_tokens !== undefined" class="mt-3 text-xs text-muted tabular-nums" data-testid="dromedary-answer-usage">
      {{ t('dromedary.answer.tokens', { input: usage.input_tokens, output: usage.output_tokens ?? 0 }) }}
    </p>
  </UCard>
</template>
