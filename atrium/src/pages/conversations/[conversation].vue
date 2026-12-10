<script setup lang="ts">
import { integrationData, useAtriumIntegration } from '@refactor-circus/atrium'
import DromedaryAnswer from '../../components/DromedaryAnswer.vue'
import DromedaryAsk from '../../components/DromedaryAsk.vue'
import type { Conversation } from '../../components/api'

/**
 * The `dromedary.conversation` screen: one conversation
 * (`dromedary.conversations.show`), each question with its answer, and the
 * question box to go on with it. Each answer polls itself until it settles.
 */
const route = useRoute()
const { t } = useI18n()
const { client } = useAtriumIntegration('dromedary')

const id = computed(() => String(route.params.conversation))
const conversation = shallowRef<Conversation | null>(null)
const error = shallowRef<unknown>(null)
const pending = ref(true)
const deleteFailed = ref(false)

const status = computed(() => atriumStatus(error.value))
const title = computed(() => conversation.value?.title ?? t('dromedary.conversation.title'))

async function load(): Promise<void> {
  if (!client) {
    return
  }

  pending.value = true
  error.value = null

  try {
    conversation.value = integrationData(await client.GET('/conversations/{conversation}', { params: { path: { conversation: id.value } } })).data
  } catch (e) {
    conversation.value = null
    error.value = e
  } finally {
    pending.value = false
  }
}

async function destroy(): Promise<void> {
  if (!client) {
    return
  }

  deleteFailed.value = false

  try {
    integrationData(await client.DELETE('/conversations/{conversation}', { params: { path: { conversation: id.value } } }))

    await navigateTo('/dromedary/conversations')
  } catch {
    deleteFailed.value = true
  }
}

watch(id, () => void load(), { immediate: true })

useHead({ title: () => title.value })
</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar :title="title">
        <template #leading>
          <UButton to="/dromedary/conversations" icon="i-lucide-arrow-left" color="neutral" variant="ghost" :aria-label="t('dromedary.back')" />
        </template>
        <template #right>
          <UButton v-if="conversation" icon="i-lucide-trash-2" color="neutral" variant="ghost" data-testid="dromedary-conversation-delete" @click="destroy">
            {{ t('dromedary.conversation.delete') }}
          </UButton>
        </template>
      </UDashboardNavbar>
    </template>
    <template #body>
      <AtriumIntegrationScreen screen-key="dromedary.conversation" :record="id">
        <AtriumNoAccess v-if="status === 403" />
        <UAlert
          v-else-if="status === 404"
          color="neutral"
          variant="subtle"
          icon="i-lucide-search-x"
          :title="t('dromedary.conversation.not_found')"
          :description="t('dromedary.conversation.not_found_description')"
          data-testid="dromedary-conversation-not-found"
        />
        <UAlert v-else-if="error" color="error" :title="t('dromedary.conversation.load_failed')" data-testid="dromedary-conversation-failed" />
        <USkeleton v-else-if="pending && !conversation" class="h-40" />
        <div v-else-if="conversation" class="space-y-4" data-testid="dromedary-conversation">
          <UAlert v-if="deleteFailed" color="error" variant="subtle" :title="t('dromedary.conversation.delete_failed')" data-testid="dromedary-conversation-delete-failed" />

          <template v-for="message in conversation.messages ?? []" :key="message.id">
            <div v-if="message.role === 'user'" class="flex justify-end" :data-testid="`dromedary-question-${message.id}`">
              <p class="max-w-prose whitespace-pre-wrap rounded-lg bg-elevated px-4 py-2">{{ message.content }}</p>
            </div>
            <DromedaryAnswer v-else :answer="message" />
          </template>

          <DromedaryAsk :source="conversation.source" :conversation="conversation.id" @asked="load" />
        </div>
      </AtriumIntegrationScreen>
    </template>
  </UDashboardPanel>
</template>
