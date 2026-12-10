<script setup lang="ts">
import { integrationData, useAtriumIntegration } from '@refactor-circus/atrium'
import { firstError, type Message, type Source } from './api'

/**
 * The question box (`dromedary.conversations.store`). Without a source it
 * offers the sources the person may query; in a conversation the source and
 * the conversation are fixed. `asked` fires with the pending answer.
 */
const props = defineProps<{ source?: string, conversation?: string }>()
const emit = defineEmits<{ asked: [answer: Message] }>()

const { t } = useI18n()
const { client } = useAtriumIntegration('dromedary')

const sources = shallowRef<Source[]>([])
const loaded = ref(props.source !== undefined)
const form = reactive({ source: props.source ?? '', question: '' })
const error = shallowRef<unknown>(null)
const saving = ref(false)

const items = computed(() => sources.value.map(source => ({ value: source.key, label: source.label })))
const status = computed(() => atriumStatus(error.value))
const message = computed(() => {
  if (error.value === null) {
    return null
  }

  if (status.value === 403) {
    return t('dromedary.ask.forbidden')
  }

  if (status.value === 429) {
    return t('dromedary.ask.too_many')
  }

  return firstError(error.value) ?? t('dromedary.ask.failed')
})

onMounted(async () => {
  if (props.source !== undefined) {
    return
  }

  try {
    sources.value = client ? integrationData(await client.GET('/sources')).data : []

    if (sources.value.length === 1) {
      form.source = sources.value[0]!.key
    }
  } catch {
    // No sources to offer: the box says so.
  } finally {
    loaded.value = true
  }
})

async function submit(): Promise<void> {
  if (!client || form.source === '' || form.question.trim() === '') {
    return
  }

  saving.value = true
  error.value = null

  try {
    const answer = integrationData(await client.POST('/conversations', {
      body: {
        source: form.source,
        question: form.question,
        ...(props.conversation !== undefined ? { conversation: props.conversation } : {})
      }
    })).data

    form.question = ''
    emit('asked', answer)
  } catch (e) {
    error.value = e
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <UCard data-testid="dromedary-ask">
    <UAlert v-if="message" color="error" variant="subtle" :title="message" class="mb-3" data-testid="dromedary-ask-error" />
    <UAlert
      v-if="loaded && props.source === undefined && items.length === 0"
      color="neutral"
      variant="subtle"
      icon="i-lucide-database"
      :title="t('dromedary.ask.no_sources')"
      data-testid="dromedary-ask-no-sources"
    />
    <UForm v-else :state="form" class="flex flex-wrap items-end gap-3" data-testid="dromedary-ask-form" @submit="submit">
      <UFormField v-if="props.source === undefined" :label="t('dromedary.ask.source')" name="source" class="w-56">
        <AtriumSelect v-model="form.source" :items="items" :blank="t('dromedary.ask.source_placeholder')" class="w-full" data-testid="dromedary-ask-source" />
      </UFormField>
      <UFormField :label="t('dromedary.ask.question')" name="question" class="min-w-64 flex-1">
        <UTextarea v-model="form.question" :rows="2" autoresize :placeholder="t('dromedary.ask.placeholder')" class="w-full" data-testid="dromedary-ask-question" />
      </UFormField>
      <UButton type="submit" icon="i-lucide-send" :loading="saving" :disabled="form.source === '' || form.question.trim() === ''" data-testid="dromedary-ask-submit">
        {{ t('dromedary.ask.submit') }}
      </UButton>
    </UForm>
  </UCard>
</template>
