<template>
  <div class="finance-page">
    <div class="finance-page__charts">
      <FinanceFlowChart :summary="store.summary" :loading="store.isSummaryLoading" />
      <FinanceSpendingChart
        :categories="store.summary.categories"
        :loading="store.isSummaryLoading"
      />
    </div>

    <FinanceFiltersBar
      :filters="filters"
      :correspondents="store.correspondents"
      :operation-types="store.operationTypes"
      :spending-categories="store.spendingCategories"
      @update="publish"
    />

    <div class="finance-page__toolbar">
      <q-space />
      <q-btn
        outline
        no-caps
        color="primary"
        icon="upload_file"
        label="Загрузить из CSV"
        @click="importOpen = true"
      />
      <q-btn
        outline
        no-caps
        color="primary"
        icon="data_object"
        label="Загрузить из JSONL"
        @click="jsonlOpen = true"
      />
      <q-btn
        unelevated
        no-caps
        color="primary"
        icon="add"
        label="Добавить"
        @click="openCreate"
      />
    </div>

    <div v-if="store.isLoading" class="finance-page__state">
      <q-spinner color="primary" size="36px" />
    </div>

    <div v-else-if="store.items.length" class="finance-page__list">
      <FinanceTransactionCard
        v-for="item in store.items"
        :key="item.id"
        :transaction="item"
        :categories="store.spendingCategories"
        :opening="openingId === item.id"
        :assigning="assigningId === item.id"
        @open="openTransaction"
        @edit="openEdit"
        @remove="confirmRemove"
        @assign="assignTransaction(item, $event)"
      />

      <div v-if="store.hasMore" ref="sentinel" class="finance-page__sentinel" />

      <div v-if="store.isLoadingMore" class="finance-page__state">
        <q-spinner color="primary" size="28px" />
      </div>
    </div>

    <AppNoResultsPlug
      v-else
      :title="emptyTitle"
      :body="emptyBody"
    />

    <AppModal
      v-model="importOpen"
      width="560px"
      scrollable
      :persistent="store.isImporting"
    >
      <template #header>
        Загрузить из CSV
      </template>
      <template #body>
        <FinanceCsvImportDialog
          v-if="importOpen"
          @cancel="importOpen = false"
          @imported="importOpen = false"
        />
      </template>
    </AppModal>

    <AppModal
      v-model="jsonlOpen"
      width="640px"
      scrollable
      :persistent="store.isImporting"
    >
      <template #header>
        Загрузить из JSONL
      </template>
      <template #body>
        <FinanceJsonlImportDialog
          v-if="jsonlOpen"
          @cancel="jsonlOpen = false"
          @imported="jsonlOpen = false"
        />
      </template>
    </AppModal>

    <AppModal
      v-model="formOpen"
      width="520px"
      :persistent="store.isSaving"
    >
      <template #header>
        {{ editing ? 'Изменить операцию' : 'Новая операция' }}
      </template>
      <template #body>
        <FinanceTransactionForm
          v-if="formOpen"
          :transaction="editing"
          :saving="store.isSaving"
          @submit="onSubmit"
          @cancel="formOpen = false"
        />
      </template>
    </AppModal>

    <FinanceTransactionDialog
      :model-value="Boolean(transactionId)"
      :transaction="detail"
      :categories="store.spendingCategories"
      :loading="detailLoading"
      :saving="store.isSaving"
      :assigning="detail ? assigningId === detail.id : false"
      @update:model-value="onDetailToggle"
      @save="onSaveNote"
      @assign="assignOpenTransaction"
    />
  </div>
</template>

<script lang="ts" setup>
import { computed, onMounted, ref, watch } from 'vue'
import { Dialog } from 'quasar'
import { useFinanceStore } from 'src/stores/modules/financeStore'
import { useFinanceFilters } from 'src/composables/useFinanceFilters'
import { useScrollSentinel } from 'src/composables/useScrollSentinel'
import { IFinanceTransaction, IFinanceTransactionPayload } from 'src/types'
import { filtersActive } from 'src/utils/Finance/filters'
import FinanceCsvImportDialog from 'src/components/client/Finance/FinanceCsvImportDialog.vue'
import FinanceFiltersBar from 'src/components/client/Finance/FinanceFiltersBar.vue'
import FinanceFlowChart from 'src/components/client/Finance/FinanceFlowChart.vue'
import FinanceSpendingChart from 'src/components/client/Finance/FinanceSpendingChart.vue'
import FinanceJsonlImportDialog from 'src/components/client/Finance/FinanceJsonlImportDialog.vue'
import FinanceTransactionCard from 'src/components/client/Finance/FinanceTransactionCard.vue'
import FinanceTransactionDialog from 'src/components/client/Finance/FinanceTransactionDialog.vue'
import FinanceTransactionForm from 'src/components/client/Finance/FinanceTransactionForm.vue'
import AppModal from 'src/components/default/AppModal.vue'
import AppNoResultsPlug from 'src/components/default/AppNoResultsPlug.vue'

const store = useFinanceStore()
const { filters, transactionId, publish, setTransaction } = useFinanceFilters()
const formOpen = ref(false)
const importOpen = ref(false)
const jsonlOpen = ref(false)
const editing = ref<IFinanceTransaction | null>(null)
const openingId = ref<string | null>(null)
const detail = ref<IFinanceTransaction | null>(null)
const detailLoading = ref(false)
const assigningId = ref<string | null>(null)

const emptyTitle = computed(() => filtersActive(filters.value) ? 'Нет операций по фильтрам' : 'Пока нет операций')
const emptyBody = computed(() => filtersActive(filters.value)
  ? 'Измените период, корреспондента или тип операции'
  : 'Добавьте расход или доход')

const { sentinel } = useScrollSentinel(
  () => { void store.load(true) },
  () => store.hasMore && !store.isLoading && !store.isLoadingMore
)

watch(transactionId, async (id) => {
  if (!id) {
    detail.value = null
    detailLoading.value = false
    return
  }

  detailLoading.value = true
  const fresh = await store.fetchTransaction(id)
  if (transactionId.value !== id) return

  detailLoading.value = false
  if (!fresh) {
    setTransaction(null)
    return
  }

  detail.value = fresh
}, { immediate: true })

function openCreate (): void {
  editing.value = null
  formOpen.value = true
}

function openTransaction (transaction: IFinanceTransaction): void {
  setTransaction(transaction.id)
}

async function openEdit (transaction: IFinanceTransaction): Promise<void> {
  if (openingId.value) return

  openingId.value = transaction.id
  const fresh = await store.fetchTransaction(transaction.id)
  openingId.value = null
  if (!fresh) return

  editing.value = fresh
  formOpen.value = true
}

function confirmRemove (transaction: IFinanceTransaction): void {
  Dialog.create({
    title: 'Удалить операцию?',
    message: `«${transaction.correspondent || 'Операция'}» будет удалена.`,
    cancel: { label: 'Отмена', flat: true },
    ok: { label: 'Удалить', color: 'negative', flat: true },
    persistent: true
  }).onOk(() => {
    void store.deleteTransaction(transaction.id).then((ok) => {
      if (ok && transactionId.value === transaction.id) setTransaction(null)
    })
  })
}

async function onSubmit (payload: IFinanceTransactionPayload): Promise<void> {
  const ok = editing.value
    ? await store.updateTransaction(editing.value.id, payload)
    : await store.createTransaction(payload)

  if (ok) formOpen.value = false
}

async function assignTransaction (transaction: IFinanceTransaction, categoryId: string | null): Promise<void> {
  assigningId.value = transaction.id
  const fresh = await store.assignSpendingCategory({
    spendingCategoryId: categoryId,
    spendableType: 'finance_transactions',
    spendableId: transaction.id
  })
  assigningId.value = null
  if (fresh && detail.value?.id === fresh.id) detail.value = fresh
}

function assignOpenTransaction (categoryId: string | null): void {
  if (!detail.value) return
  void assignTransaction(detail.value, categoryId)
}

function onDetailToggle (open: boolean): void {
  if (!open) setTransaction(null)
}

async function onSaveNote (note: string | null): Promise<void> {
  if (!detail.value) return

  const fresh = await store.saveNote(detail.value.id, note)
  if (fresh) detail.value = fresh
}

onMounted(() => {
  void store.loadDirectories()
})
</script>

<style lang="scss" scoped>
.finance-page {
  &__charts {
    display: grid;
    grid-template-columns: minmax(0, 1.05fr) minmax(0, 0.95fr);
    gap: 16px;
    margin-bottom: 16px;

    :deep(.flow-chart) {
      height: 100%;
      margin-bottom: 0;
    }
  }

  &__toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
    margin-bottom: 16px;
  }

  &__list {
    display: flex;
    flex-direction: column;
    gap: 12px;
  }

  &__state {
    display: flex;
    justify-content: center;
    padding: 28px 0;
  }

  &__sentinel {
    height: 1px;
  }
}

@media (max-width: 980px) {
  .finance-page__charts {
    grid-template-columns: 1fr;
  }
}
</style>
