<script setup lang="ts">
import { integrationData, useAtriumIntegration } from '@refactor-circus/atrium'
import { fieldErrors, type Dashboard, type Source } from '../../components/api'

/**
 * The `dromedary.dashboards` screen: every dashboard
 * (`dromedary.dashboards.index`) and a form to create one
 * (`dromedary.dashboards.store`).
 */
const { t } = useI18n()
const { client } = useAtriumIntegration('dromedary')

const dashboards = shallowRef<Dashboard[]>([])
const sources = shallowRef<Source[]>([])
const error = shallowRef<unknown>(null)
const saveError = shallowRef<unknown>(null)
const pending = ref(true)
const form = reactive({ source: '', name: '' })

const items = computed(() => sources.value.map(source => ({ value: source.key, label: source.label })))
const errors = computed(() => fieldErrors(saveError.value))
const forbidden = computed(() => atriumStatus(saveError.value) === 403)
const saveFailed = computed(() => saveError.value !== null && !forbidden.value && Object.keys(errors.value).length === 0)

useHead({ title: () => t('dromedary.dashboards.title') })

async function load(): Promise<void> {
  if (!client) {
    return
  }

  pending.value = true
  error.value = null

  try {
    dashboards.value = integrationData(await client.GET('/dashboards', { params: { query: { per_page: 100 } } })).data
  } catch (e) {
    error.value = e
  } finally {
    pending.value = false
  }
}

async function create(): Promise<void> {
  if (!client) {
    return
  }

  saveError.value = null

  try {
    integrationData(await client.POST('/dashboards', { body: { source: form.source, name: form.name } }))

    form.name = ''
    await load()
  } catch (e) {
    saveError.value = e
  }
}

onMounted(async () => {
  await load()

  try {
    sources.value = client ? integrationData(await client.GET('/sources')).data : []

    if (sources.value.length === 1) {
      form.source = sources.value[0]!.key
    }
  } catch {
    // Without sources to offer, a dashboard cannot be created here.
  }
})
</script>

<template>
  <UDashboardPanel>
    <template #header>
      <UDashboardNavbar :title="t('dromedary.dashboards.title')" />
    </template>
    <template #body>
      <AtriumIntegrationScreen screen-key="dromedary.dashboards">
        <div class="space-y-4" data-testid="dromedary-dashboards-page">
          <AtriumNoAccess v-if="atriumStatus(error) === 403" />
          <UAlert v-else-if="error" color="error" :title="t('dromedary.dashboards.load_failed')" data-testid="dromedary-dashboards-failed" />
          <USkeleton v-else-if="pending && dashboards.length === 0" class="h-24" />
          <UEmpty
            v-else-if="dashboards.length === 0"
            icon="i-lucide-layout-dashboard"
            :title="t('dromedary.dashboards.empty')"
            :description="t('dromedary.dashboards.empty_description')"
            data-testid="dromedary-dashboards-empty"
          />
          <div v-else class="space-y-2" data-testid="dromedary-dashboards">
            <UCard v-for="dashboard in dashboards" :key="dashboard.id" :data-testid="`dromedary-dashboard-${dashboard.id}`">
              <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                  <p class="font-medium">{{ dashboard.name }}</p>
                  <p class="text-sm text-muted">
                    <UBadge color="neutral" variant="subtle" size="sm" :label="dashboard.source" />
                    <span class="ms-2 tabular-nums">{{ t('dromedary.dashboards.charts', { count: dashboard.charts_count ?? 0 }) }}</span>
                  </p>
                </div>
                <UButton :to="`/dromedary/dashboards/${dashboard.id}`" color="neutral" variant="subtle" trailing-icon="i-lucide-arrow-right" data-testid="dromedary-dashboard-open">
                  {{ t('dromedary.dashboards.open') }}
                </UButton>
              </div>
            </UCard>
          </div>

          <UCard v-if="!error" data-testid="dromedary-dashboard-create">
            <AtriumNoAccess v-if="forbidden" compact class="mb-3" />
            <UAlert v-else-if="saveFailed" color="error" variant="subtle" :title="t('dromedary.dashboards.create_failed')" class="mb-3" data-testid="dromedary-dashboard-create-failed" />
            <UForm :state="form" class="flex flex-wrap items-start gap-3" data-testid="dromedary-dashboard-form" @submit="create">
              <UFormField :label="t('dromedary.ask.source')" name="source" :error="errors.source?.[0]" class="w-56">
                <AtriumSelect v-model="form.source" :items="items" :blank="t('dromedary.ask.source_placeholder')" class="w-full" data-testid="dromedary-dashboard-source" />
              </UFormField>
              <UFormField :label="t('dromedary.dashboards.name')" name="name" :error="errors.name?.[0]" class="min-w-56 flex-1">
                <UInput v-model="form.name" required class="w-full" data-testid="dromedary-dashboard-name" />
              </UFormField>
              <UButton type="submit" icon="i-lucide-plus" class="mt-field-label" :disabled="form.source === ''" data-testid="dromedary-dashboard-submit">
                {{ t('dromedary.dashboards.create') }}
              </UButton>
            </UForm>
          </UCard>
        </div>
      </AtriumIntegrationScreen>
    </template>
  </UDashboardPanel>
</template>
