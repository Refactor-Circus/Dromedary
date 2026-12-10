<script setup lang="ts">
import { integrationData, useAtriumIntegration } from '@refactor-circus/atrium'
import DromedaryAsk from '../../components/DromedaryAsk.vue'
import type { Conversation, Message } from '../../components/api'

/**
 * The `dromedary.conversations` screen: the question box, which starts a
 * conversation and opens it, and the person's conversations
 * (`dromedary.conversations.index`), most recently active first.
 */
const { t, locale } = useI18n()
const { client } = useAtriumIntegration('dromedary')

const conversations = shallowRef<Conversation[]>([])
const next = shallowRef<string | null>(null)
const error = shallowRef<unknown>(null)
const pending = ref(true)

useHead({ title: () => t('dromedary.title') })

async function load(cursor: string | null = null): Promise<void> {
  if (!client) {
    return
  }

  pending.value = true
  error.value = null

  try {
    const page = integrationData(await client.GET('/conversations', { params: { query: cursor === null ? {} : { cursor } } }))

    conversations.value = cursor === null ? page.data : [...conversations.value, ...page.data]
    next.value = page.meta?.next_cursor ?? null
  } catch (e) {
    error.value = e
  } finally {
    pending.value = false
  }
}

async function opened(answer: Message): Promise<void> {
  if (answer.conversation) {
    await navigateTo(`/dromedary/conversations/${answer.conversation}`)
  }
}

const when = (iso: string): string => new Date(iso).toLocaleString(locale.value)

onMounted(() => void load())
</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar :title="t('dromedary.title')" />
    </template>
    <template #body>
      <AtriumIntegrationScreen screen-key="dromedary.conversations">
        <div class="space-y-4" data-testid="dromedary-conversations-page">
          <DromedaryAsk @asked="opened" />

          <AtriumNoAccess v-if="atriumStatus(error) === 403" />
          <UAlert v-else-if="error" color="error" :title="t('dromedary.conversations.load_failed')" data-testid="dromedary-conversations-failed" />
          <USkeleton v-else-if="pending && conversations.length === 0" class="h-24" />
          <UEmpty
            v-else-if="conversations.length === 0"
            icon="i-lucide-message-circle-question"
            :title="t('dromedary.conversations.empty')"
            :description="t('dromedary.conversations.empty_description')"
            data-testid="dromedary-conversations-empty"
          />
          <div v-else class="space-y-2" data-testid="dromedary-conversations">
            <UCard v-for="conversation in conversations" :key="conversation.id" :data-testid="`dromedary-conversation-${conversation.id}`">
              <div class="flex min-w-0 flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                  <p class="truncate font-medium">{{ conversation.title }}</p>
                  <p class="text-sm text-muted">
                    <UBadge color="neutral" variant="subtle" size="sm" :label="conversation.source" />
                    <span class="ms-2 tabular-nums">{{ when(conversation.updated_at) }}</span>
                  </p>
                </div>
                <UButton :to="`/dromedary/conversations/${conversation.id}`" color="neutral" variant="subtle" trailing-icon="i-lucide-arrow-right" data-testid="dromedary-conversation-open">
                  {{ t('dromedary.conversations.open') }}
                </UButton>
              </div>
            </UCard>
            <UButton v-if="next" color="neutral" variant="ghost" :loading="pending" data-testid="dromedary-conversations-more" @click="load(next)">
              {{ t('dromedary.conversations.more') }}
            </UButton>
          </div>
        </div>
      </AtriumIntegrationScreen>
    </template>
  </UDashboardPanel>
</template>
