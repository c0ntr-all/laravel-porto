<template>
  <div class="finance-page">
    <div class="finance-page__toolbar">
      <q-btn-toggle
        v-model="direction"
        no-caps
        unelevated
        toggle-color="primary"
        color="white"
        text-color="primary"
        :options="directionFilterOptions"
      />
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
        :opening="openingId === item.id"
        @edit="openEdit"
        @remove="confirmRemove"
      />

      <div v-if="store.hasMore" ref="sentinel" class="finance-page__sentinel" />

      <div v-if="store.isLoadingMore" class="finance-page__state">
        <q-spinner color="primary" size="28px" />
      </div>
    </div>

    <AppNoResultsPlug
      v-else
      title="Пока нет операций"
      body="Добавьте расход или доход"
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
  </div>
</template>

<script lang="ts" setup>
import { ref, watch } from 'vue'
import { Dialog } from 'quasar'
import { useFinanceStore } from 'src/stores/modules/financeStore'
import { useScrollSentinel } from 'src/composables/useScrollSentinel'
import { TransactionDirectionEnum } from 'src/enums/Finance/TransactionDirectionEnum'
import { IFinanceTransaction, IFinanceTransactionPayload } from 'src/types'
import FinanceCsvImportDialog from 'src/components/client/Finance/FinanceCsvImportDialog.vue'
import FinanceJsonlImportDialog from 'src/components/client/Finance/FinanceJsonlImportDialog.vue'
import FinanceTransactionCard from 'src/components/client/Finance/FinanceTransactionCard.vue'
import FinanceTransactionForm from 'src/components/client/Finance/FinanceTransactionForm.vue'
import AppModal from 'src/components/default/AppModal.vue'
import AppNoResultsPlug from 'src/components/default/AppNoResultsPlug.vue'

type DirectionFilter = 'all' | TransactionDirectionEnum

const store = useFinanceStore()
const direction = ref<DirectionFilter>('all')
const formOpen = ref(false)
const importOpen = ref(false)
const jsonlOpen = ref(false)
const editing = ref<IFinanceTransaction | null>(null)
const openingId = ref<string | null>(null)

const directionFilterOptions = [
  { label: 'Все', value: 'all' },
  { label: 'Расходы', value: TransactionDirectionEnum.Expense },
  { label: 'Доходы', value: TransactionDirectionEnum.Income }
]

const { sentinel } = useScrollSentinel(
  () => { void store.load(true) },
  () => store.hasMore && !store.isLoading && !store.isLoadingMore
)

watch(direction, (value) => {
  store.setDirection(value === 'all' ? null : value)
  void store.load()
})

function openCreate (): void {
  editing.value = null
  formOpen.value = true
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
    void store.deleteTransaction(transaction.id)
  })
}

async function onSubmit (payload: IFinanceTransactionPayload): Promise<void> {
  const ok = editing.value
    ? await store.updateTransaction(editing.value.id, payload)
    : await store.createTransaction(payload)

  if (ok) formOpen.value = false
}

store.setDirection(direction.value === 'all' ? null : direction.value)
void store.load()
</script>

<style lang="scss" scoped>
.finance-page {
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
</style>
