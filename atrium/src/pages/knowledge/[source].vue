<script setup lang="ts">
import { integrationData, useAtriumIntegration } from '@refactor-circus/atrium'
import { fieldErrors, type Definition, type TableNote, type VerifiedQuery } from '../../components/api'

/**
 * The `dromedary.knowledge` screen: what the analyst has been taught about
 * one source. Definitions (`dromedary.definitions.*`), verified queries
 * (`dromedary.verified-queries.*`) and table notes
 * (`dromedary.table-notes.*`), each listed with a form to add one and a
 * button to delete one.
 */
const route = useRoute()
const { t } = useI18n()
const { client } = useAtriumIntegration('dromedary')

const source = computed(() => String(route.params.source))

const definitions = shallowRef<Definition[]>([])
const queries = shallowRef<VerifiedQuery[]>([])
const notes = shallowRef<TableNote[]>([])
const error = shallowRef<unknown>(null)
const saveError = shallowRef<unknown>(null)
const pending = ref(true)

const definition = reactive({ term: '', meaning: '', query: '' })
const query = reactive({ question: '', query: '' })
const note = reactive({ table: '', note: '' })

const errors = computed(() => fieldErrors(saveError.value))
const saveFailed = computed(() => saveError.value !== null && Object.keys(errors.value).length === 0)

useHead({ title: () => `${t('dromedary.knowledge.title')}: ${source.value}` })

async function load(): Promise<void> {
  if (!client) {
    return
  }

  pending.value = true
  error.value = null

  try {
    const path = { source: source.value }
    const [d, q, n] = await Promise.all([
      client.GET('/sources/{source}/definitions', { params: { path, query: { per_page: 100 } } }),
      client.GET('/sources/{source}/verified-queries', { params: { path, query: { per_page: 100 } } }),
      client.GET('/sources/{source}/table-notes', { params: { path, query: { per_page: 100 } } })
    ])

    definitions.value = integrationData(d).data
    queries.value = integrationData(q).data
    notes.value = integrationData(n).data
  } catch (e) {
    error.value = e
  } finally {
    pending.value = false
  }
}

async function save(run: () => Promise<unknown>): Promise<void> {
  saveError.value = null

  try {
    await run()
    await load()
  } catch (e) {
    saveError.value = e
  }
}

const addDefinition = (): Promise<void> => save(async () => {
  integrationData(await client!.POST('/sources/{source}/definitions', {
    params: { path: { source: source.value } },
    body: { term: definition.term, meaning: definition.meaning, ...(definition.query !== '' ? { query: definition.query } : {}) }
  }))
  Object.assign(definition, { term: '', meaning: '', query: '' })
})

const addQuery = (): Promise<void> => save(async () => {
  integrationData(await client!.POST('/sources/{source}/verified-queries', { params: { path: { source: source.value } }, body: { question: query.question, query: query.query } }))
  Object.assign(query, { question: '', query: '' })
})

const addNote = (): Promise<void> => save(async () => {
  integrationData(await client!.POST('/sources/{source}/table-notes', { params: { path: { source: source.value } }, body: { table: note.table, note: note.note } }))
  Object.assign(note, { table: '', note: '' })
})

const removeDefinition = (id: string): Promise<void> => save(async () => {
  integrationData(await client!.DELETE('/definitions/{definition}', { params: { path: { definition: id } } }))
})

const removeQuery = (id: string): Promise<void> => save(async () => {
  integrationData(await client!.DELETE('/verified-queries/{verifiedQuery}', { params: { path: { verifiedQuery: id } } }))
})

const removeNote = (id: string): Promise<void> => save(async () => {
  integrationData(await client!.DELETE('/table-notes/{tableNote}', { params: { path: { tableNote: id } } }))
})

watch(source, () => void load(), { immediate: true })
</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar :title="`${t('dromedary.knowledge.title')}: ${source}`">
        <template #leading>
          <UButton to="/dromedary/knowledge" icon="i-lucide-arrow-left" color="neutral" variant="ghost" :aria-label="t('dromedary.back')" />
        </template>
      </UDashboardNavbar>
    </template>
    <template #body>
      <AtriumIntegrationScreen screen-key="dromedary.knowledge" :record="source">
        <AtriumNoAccess v-if="atriumStatus(error) === 403" />
        <UAlert v-else-if="error" color="error" :title="t('dromedary.knowledge.load_failed')" data-testid="dromedary-knowledge-failed" />
        <USkeleton v-else-if="pending && definitions.length + queries.length + notes.length === 0" class="h-40" />
        <div v-else class="space-y-4" data-testid="dromedary-knowledge">
          <AtriumNoAccess v-if="atriumStatus(saveError) === 403" compact />
          <UAlert v-else-if="saveFailed" color="error" variant="subtle" :title="t('dromedary.knowledge.save_failed')" data-testid="dromedary-knowledge-save-failed" />

          <UCard data-testid="dromedary-definitions">
            <template #header>
              <h2 class="font-medium">{{ t('dromedary.knowledge.definitions') }}</h2>
              <p class="text-sm text-muted">{{ t('dromedary.knowledge.definitions_hint') }}</p>
            </template>
            <p v-if="definitions.length === 0" class="text-sm text-muted" data-testid="dromedary-definitions-empty">{{ t('dromedary.knowledge.empty') }}</p>
            <div v-for="item in definitions" :key="item.id" class="flex items-start justify-between gap-3 border-b border-default py-2 last:border-0" :data-testid="`dromedary-definition-${item.id}`">
              <div class="min-w-0">
                <p class="font-medium">{{ item.term }}</p>
                <p class="text-sm">{{ item.meaning }}</p>
                <pre v-if="item.query" class="mt-1 overflow-x-auto text-xs">{{ item.query }}</pre>
              </div>
              <UButton icon="i-lucide-trash-2" color="neutral" variant="ghost" size="sm" :aria-label="t('dromedary.knowledge.delete')" data-testid="dromedary-definition-delete" @click="removeDefinition(item.id)" />
            </div>
            <UForm :state="definition" class="mt-3 flex flex-wrap items-start gap-3" data-testid="dromedary-definition-form" @submit="addDefinition">
              <UFormField :label="t('dromedary.knowledge.term')" name="term" :error="errors.term?.[0]" class="w-48">
                <UInput v-model="definition.term" required class="w-full" data-testid="dromedary-definition-term" />
              </UFormField>
              <UFormField :label="t('dromedary.knowledge.meaning')" name="meaning" :error="errors.meaning?.[0]" class="min-w-56 flex-1">
                <UInput v-model="definition.meaning" required class="w-full" data-testid="dromedary-definition-meaning" />
              </UFormField>
              <UFormField :label="t('dromedary.knowledge.query')" name="query" :error="errors.query?.[0]" class="min-w-56 flex-1">
                <UInput v-model="definition.query" class="w-full font-mono" data-testid="dromedary-definition-query" />
              </UFormField>
              <UButton type="submit" icon="i-lucide-plus" class="mt-field-label" data-testid="dromedary-definition-add">{{ t('dromedary.knowledge.add') }}</UButton>
            </UForm>
          </UCard>

          <UCard data-testid="dromedary-queries">
            <template #header>
              <h2 class="font-medium">{{ t('dromedary.knowledge.queries') }}</h2>
              <p class="text-sm text-muted">{{ t('dromedary.knowledge.queries_hint') }}</p>
            </template>
            <p v-if="queries.length === 0" class="text-sm text-muted" data-testid="dromedary-queries-empty">{{ t('dromedary.knowledge.empty') }}</p>
            <div v-for="item in queries" :key="item.id" class="flex items-start justify-between gap-3 border-b border-default py-2 last:border-0" :data-testid="`dromedary-query-${item.id}`">
              <div class="min-w-0">
                <p class="font-medium">{{ item.question }}</p>
                <pre class="mt-1 overflow-x-auto text-xs">{{ item.query }}</pre>
              </div>
              <UButton icon="i-lucide-trash-2" color="neutral" variant="ghost" size="sm" :aria-label="t('dromedary.knowledge.delete')" data-testid="dromedary-query-delete" @click="removeQuery(item.id)" />
            </div>
            <UForm :state="query" class="mt-3 flex flex-wrap items-start gap-3" data-testid="dromedary-query-form" @submit="addQuery">
              <UFormField :label="t('dromedary.knowledge.question')" name="question" :error="errors.question?.[0]" class="min-w-56 flex-1">
                <UInput v-model="query.question" required class="w-full" data-testid="dromedary-query-question" />
              </UFormField>
              <UFormField :label="t('dromedary.knowledge.query')" name="query" :error="errors.query?.[0]" class="min-w-56 flex-1">
                <UInput v-model="query.query" required class="w-full font-mono" data-testid="dromedary-query-query" />
              </UFormField>
              <UButton type="submit" icon="i-lucide-plus" class="mt-field-label" data-testid="dromedary-query-add">{{ t('dromedary.knowledge.add') }}</UButton>
            </UForm>
          </UCard>

          <UCard data-testid="dromedary-notes">
            <template #header>
              <h2 class="font-medium">{{ t('dromedary.knowledge.notes') }}</h2>
              <p class="text-sm text-muted">{{ t('dromedary.knowledge.notes_hint') }}</p>
            </template>
            <p v-if="notes.length === 0" class="text-sm text-muted" data-testid="dromedary-notes-empty">{{ t('dromedary.knowledge.empty') }}</p>
            <div v-for="item in notes" :key="item.id" class="flex items-start justify-between gap-3 border-b border-default py-2 last:border-0" :data-testid="`dromedary-note-${item.id}`">
              <div class="min-w-0">
                <p class="font-medium font-mono">{{ item.table }}</p>
                <p class="text-sm">{{ item.note }}</p>
              </div>
              <UButton icon="i-lucide-trash-2" color="neutral" variant="ghost" size="sm" :aria-label="t('dromedary.knowledge.delete')" data-testid="dromedary-note-delete" @click="removeNote(item.id)" />
            </div>
            <UForm :state="note" class="mt-3 flex flex-wrap items-start gap-3" data-testid="dromedary-note-form" @submit="addNote">
              <UFormField :label="t('dromedary.knowledge.table')" name="table" :error="errors.table?.[0]" class="w-48">
                <UInput v-model="note.table" required class="w-full font-mono" data-testid="dromedary-note-table" />
              </UFormField>
              <UFormField :label="t('dromedary.knowledge.note')" name="note" :error="errors.note?.[0]" class="min-w-56 flex-1">
                <UInput v-model="note.note" required class="w-full" data-testid="dromedary-note-note" />
              </UFormField>
              <UButton type="submit" icon="i-lucide-plus" class="mt-field-label" data-testid="dromedary-note-add">{{ t('dromedary.knowledge.add') }}</UButton>
            </UForm>
          </UCard>
        </div>
      </AtriumIntegrationScreen>
    </template>
  </UDashboardPanel>
</template>
