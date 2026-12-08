<template>
  <AppModal
    :model-value="modelValue"
    width="560px"
    scrollable
    :persistent="saving"
    @update:model-value="emit('update:modelValue', $event)"
  >
    <template #header>
      Операция
    </template>
    <template #body>
      <div v-if="loading && !transaction" class="transaction-dialog__state">
        <q-spinner color="primary" size="32px" />
      </div>

      <div v-else-if="transaction" class="transaction-dialog">
        <div class="transaction-dialog__amount" :class="`transaction-dialog__amount--${amountTone}`">
          {{ amount }}
        </div>
        <div class="transaction-dialog__title">{{ title }}</div>
        <div v-if="transaction.operation_name" class="transaction-dialog__subtitle">
          {{ transaction.operation_name }}
        </div>

        <dl class="transaction-dialog__facts">
          <div>
            <dt>Дата</dt>
            <dd>{{ dateLabel }}</dd>
          </div>
          <div>
            <dt>Статус</dt>
            <dd>{{ stateLabel }}</dd>
          </div>
          <div v-if="transaction.card">
            <dt>Карта</dt>
            <dd>{{ transaction.card }}</dd>
          </div>
          <div v-if="transaction.spending_category">
            <dt>Вид трат</dt>
            <dd>{{ transaction.spending_category.name }}</dd>
          </div>
          <div v-if="transaction.payment_type">
            <dt>Тип платежа</dt>
            <dd>{{ paymentLabel }}</dd>
          </div>
          <div v-if="transaction.is_nfc">
            <dt>NFC</dt>
            <dd>Да</dd>
          </div>
          <div v-if="balance">
            <dt>Остаток</dt>
            <dd>{{ balance }}</dd>
          </div>
          <div v-if="transaction.external_transaction_id">
            <dt>Внешний id</dt>
            <dd class="transaction-dialog__mono">{{ transaction.external_transaction_id }}</dd>
          </div>
        </dl>

        <div v-if="bonuses.length" class="transaction-dialog__bonuses">
          <div class="transaction-dialog__label">Бонусы</div>
          <div v-for="bonus in bonuses" :key="bonus.id" class="transaction-dialog__bonus">
            <span>{{ bonus.name }}</span>
            <span>
              <span
                v-for="part in bonus.parts"
                :key="part.text"
                :class="`transaction-dialog__bonus--${part.tone}`"
              >{{ part.text }}</span>
            </span>
          </div>
        </div>

        <q-input
          v-model="note"
          class="transaction-dialog__note"
          type="textarea"
          autogrow
          outlined
          label="Описание"
          hint="Заметка видна только вам"
          maxlength="2000"
          counter
        />

        <div class="transaction-dialog__actions">
          <FinanceSpendingMenu
            :categories="categories"
            :selected-id="directCategoryId"
            :inherited-label="inheritedLabel"
            :loading="assigning"
            @select="emit('assign', $event)"
          />
          <q-space />
          <q-btn flat no-caps color="primary" label="Закрыть" :disable="saving" @click="emit('update:modelValue', false)" />
          <q-btn
            unelevated
            no-caps
            color="primary"
            label="Сохранить описание"
            :loading="saving"
            :disable="!dirty"
            @click="save"
          />
        </div>
      </div>
    </template>
  </AppModal>
</template>

<script lang="ts" setup>
import { computed, ref, watch } from 'vue'
import { TransactionDirectionEnum } from 'src/enums/Finance/TransactionDirectionEnum'
import { IFinanceSpendingCategory, IFinanceTransaction } from 'src/types'
import FinanceSpendingMenu from 'src/components/client/Finance/FinanceSpendingMenu.vue'
import {
  formatMoney,
  formatTransactionAmount,
  formatTransactionBalance,
  formatTransactionDate,
  transactionPaymentLabel,
  transactionStateLabel
} from 'src/utils/Finance/transaction'
import AppModal from 'src/components/default/AppModal.vue'

const props = defineProps<{
  modelValue: boolean
  transaction: IFinanceTransaction | null
  categories?: IFinanceSpendingCategory[]
  loading?: boolean
  saving?: boolean
  assigning?: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [open: boolean]
  save: [note: string | null]
  assign: [categoryId: string | null]
}>()

const categories = computed(() => props.categories ?? [])
const directCategoryId = computed(() => (
  props.transaction?.spending_category?.source === 'transaction'
    ? props.transaction.spending_category.id
    : null
))
const inheritedLabel = computed(() => (
  props.transaction?.spending_category?.source === 'correspondent'
    ? `От корреспондента: ${props.transaction.spending_category.name}`
    : null
))

const note = ref('')

watch(() => props.transaction, (transaction) => {
  note.value = transaction?.note ?? ''
}, { immediate: true })

const title = computed(() => props.transaction?.correspondent || 'Без корреспондента')
const amount = computed(() => props.transaction ? formatTransactionAmount(props.transaction) : '')
const dateLabel = computed(() => props.transaction
  ? formatTransactionDate(props.transaction.date, props.transaction.time)
  : '')
const stateLabel = computed(() => props.transaction ? transactionStateLabel(props.transaction.state) : '')
const paymentLabel = computed(() => props.transaction?.payment_type
  ? transactionPaymentLabel(props.transaction.payment_type)
  : '')
const balance = computed(() => props.transaction
  ? formatTransactionBalance(props.transaction.balance_after_transaction, props.transaction.currency)
  : null)

const amountTone = computed(() => {
  if (props.transaction?.direction === TransactionDirectionEnum.Income) return 'in'
  if (props.transaction?.direction === TransactionDirectionEnum.Expense) return 'out'
  return 'none'
})

const dirty = computed(() => {
  const next = note.value.trim() || null
  return next !== (props.transaction?.note ?? null)
})

const bonuses = computed(() => (props.transaction?.bonuses ?? []).map((bonus) => {
  const parts: { text: string, tone: 'in' | 'out' }[] = []
  if (Number(bonus.income) > 0) parts.push({ text: `+${formatMoney(bonus.income)}`, tone: 'in' })
  if (Number(bonus.outcome) > 0) parts.push({ text: `−${formatMoney(bonus.outcome)}`, tone: 'out' })

  return { id: bonus.id, name: bonus.name, parts }
}).filter(bonus => bonus.parts.length || bonus.name))

function save (): void {
  emit('save', note.value.trim() || null)
}
</script>

<style lang="scss" scoped>
.transaction-dialog {
  &__state {
    display: flex;
    justify-content: center;
    padding: 28px 0;
  }

  &__amount {
    font-size: 28px;
    font-weight: 650;
    font-variant-numeric: tabular-nums;
    line-height: 1.2;

    &--in { color: #1f8a4c; }
    &--out { color: #d64545; }
    &--none { color: #6b7280; font-size: 22px; }
  }

  &__title {
    margin-top: 8px;
    font-size: 18px;
    font-weight: 650;
  }

  &__subtitle {
    margin-top: 2px;
    color: #6b7280;
  }

  &__facts {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px 16px;
    margin: 18px 0 0;

    div { min-width: 0; }

    dt {
      color: #6b7280;
      font-size: 12px;
    }

    dd {
      margin: 2px 0 0;
      font-size: 14px;
      overflow-wrap: anywhere;
    }
  }

  &__mono {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 12px;
  }

  &__bonuses {
    margin-top: 18px;
  }

  &__label {
    margin-bottom: 8px;
    color: #6b7280;
    font-size: 12px;
  }

  &__bonus {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 8px 0;
    border-top: 1px solid #eef0f6;
    font-size: 14px;

    &--in { color: #1f8a4c; margin-left: 8px; }
    &--out { color: #d64545; margin-left: 8px; }
  }

  &__note {
    margin-top: 18px;
  }

  &__actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 16px;
  }
}

@media (max-width: 720px) {
  .transaction-dialog__facts {
    grid-template-columns: 1fr;
  }
}
</style>
