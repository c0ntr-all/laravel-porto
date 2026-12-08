<template>
  <article
    class="finance-card"
    :class="[
      `finance-card--${tone}`,
      `finance-card--${transaction.state}`
    ]"
    tabindex="0"
    @click="emit('open', transaction)"
    @keydown.enter.prevent="emit('open', transaction)"
  >
    <div class="finance-card__icon" aria-hidden="true">
      <q-icon :name="icon" size="22px" />
    </div>

    <div class="finance-card__main">
      <div class="finance-card__title" :title="title">
        {{ title }}
      </div>
      <div v-if="operationLabel" class="finance-card__subtitle" :title="operationLabel">
        {{ operationLabel }}
      </div>
      <div v-if="meta.length" class="finance-card__meta">
        <span
          v-for="item in meta"
          :key="item.key"
          class="finance-card__chip"
          :class="item.tone ? `finance-card__chip--${item.tone}` : undefined"
          :title="item.label"
        >
          <q-icon v-if="item.icon" :name="item.icon" size="14px" />
          <span class="finance-card__chip-label">{{ item.label }}</span>
        </span>
      </div>
    </div>

    <div class="finance-card__aside">
      <div class="finance-card__amount" :class="`finance-card__amount--${amountTone}`">
        {{ amount }}
      </div>
      <time class="finance-card__date" :datetime="datetime">
        {{ dateLabel }}
      </time>
      <div v-if="balance" class="finance-card__balance">
        {{ balance }}
      </div>
    </div>

    <div class="finance-card__actions" @click.stop>
      <FinanceSpendingMenu
        :categories="categories"
        :selected-id="directCategoryId"
        :inherited-label="inheritedLabel"
        :loading="assigning"
        @select="emit('assign', $event)"
      />
      <q-btn
        flat
        round
        dense
        icon="edit"
        color="primary"
        aria-label="Изменить"
        :loading="opening"
        @click="emit('edit', transaction)"
      />
      <q-btn
        flat
        round
        dense
        icon="delete"
        color="negative"
        aria-label="Удалить"
        @click="emit('remove', transaction)"
      />
    </div>
  </article>
</template>

<script lang="ts" setup>
import { computed } from 'vue'
import { TransactionDirectionEnum } from 'src/enums/Finance/TransactionDirectionEnum'
import { TransactionStateEnum } from 'src/enums/Finance/TransactionStateEnum'
import { IFinanceSpendingCategory, IFinanceTransaction } from 'src/types'
import FinanceSpendingMenu from 'src/components/client/Finance/FinanceSpendingMenu.vue'
import {
  formatTransactionAmount,
  formatTransactionBalance,
  formatTransactionDate,
  transactionDirectionIcon,
  transactionPaymentLabel,
  transactionStateLabel
} from 'src/utils/Finance/transaction'

interface CardMeta {
  key: string
  label: string
  icon?: string
  tone?: 'cancel' | 'waiting'
}

const props = defineProps<{
  transaction: IFinanceTransaction
  categories?: IFinanceSpendingCategory[]
  opening?: boolean
  assigning?: boolean
}>()

const emit = defineEmits<{
  open: [transaction: IFinanceTransaction]
  edit: [transaction: IFinanceTransaction]
  remove: [transaction: IFinanceTransaction]
  assign: [categoryId: string | null]
}>()

const categories = computed(() => props.categories ?? [])
const directCategoryId = computed(() => (
  props.transaction.spending_category?.source === 'transaction'
    ? props.transaction.spending_category.id
    : null
))
const inheritedLabel = computed(() => (
  props.transaction.spending_category?.source === 'correspondent'
    ? `От корреспондента: ${props.transaction.spending_category.name}`
    : null
))

const title = computed(() => props.transaction.correspondent || 'Без корреспондента')
const operationLabel = computed(() => props.transaction.operation_name)
const icon = computed(() => transactionDirectionIcon(props.transaction.direction, props.transaction.state))
const amount = computed(() => formatTransactionAmount(props.transaction))
const balance = computed(() => formatTransactionBalance(
  props.transaction.balance_after_transaction,
  props.transaction.currency
))
const dateLabel = computed(() => formatTransactionDate(props.transaction.date, props.transaction.time))
const datetime = computed(() => {
  const time = props.transaction.time
  return time ? `${props.transaction.date}T${time}` : props.transaction.date
})

const tone = computed(() => {
  if (props.transaction.direction === TransactionDirectionEnum.Income) return 'income'
  if (props.transaction.direction === TransactionDirectionEnum.Expense) return 'expense'
  return 'neutral'
})

const amountTone = computed(() => {
  const value = Number(props.transaction.amount)
  if (!Number.isFinite(value) || props.transaction.amount == null || props.transaction.amount === '') {
    return 'none'
  }
  if (value > 0) return 'in'
  if (value < 0) return 'out'
  return 'none'
})

const meta = computed<CardMeta[]>(() => {
  const items: CardMeta[] = []
  const state = props.transaction.state

  if (state === TransactionStateEnum.Cancel) {
    items.push({ key: 'state', label: transactionStateLabel(state), tone: 'cancel' })
  } else if (state === TransactionStateEnum.Waiting) {
    items.push({ key: 'state', label: transactionStateLabel(state), tone: 'waiting' })
  }

  if (props.transaction.card) {
    items.push({ key: 'card', label: props.transaction.card, icon: 'credit_card' })
  }

  if (props.transaction.is_nfc) {
    items.push({ key: 'nfc', label: 'NFC', icon: 'contactless' })
  }

  if (props.transaction.payment_type) {
    items.push({
      key: 'payment',
      label: transactionPaymentLabel(props.transaction.payment_type)
    })
  }

  if (props.transaction.spending_category) {
    items.push({
      key: 'spending',
      label: props.transaction.spending_category.name,
      icon: props.transaction.spending_category.icon
    })
  }

  if (props.transaction.note) {
    items.push({ key: 'note', label: 'Заметка', icon: 'sticky_note_2' })
  }

  return items
})
</script>

<style lang="scss" scoped>
.finance-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto auto;
  align-items: center;
  gap: 16px;
  min-height: 84px;
  padding: 14px 16px;
  background: #fff;
  border-radius: 12px;
  cursor: pointer;
  transition: box-shadow 0.15s ease;

  &:hover,
  &:focus-visible {
    box-shadow: 0 8px 22px rgba(40, 47, 83, 0.08);
  }

  &__icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 44px;
    height: 44px;
    border-radius: 12px;
  }

  &--expense &__icon {
    color: #c62828;
    background: #fdecea;
  }

  &--income &__icon {
    color: #2e7d32;
    background: #e8f5e9;
  }

  &--neutral &__icon,
  &--cancel &__icon {
    color: #6b7280;
    background: #f3f4f6;
  }

  &--waiting &__icon {
    color: #b26a00;
    background: #fff6e5;
  }

  &__main {
    min-width: 0;
  }

  &__title {
    overflow: hidden;
    font-size: 16px;
    font-weight: 600;
    line-height: 1.3;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  &__subtitle {
    margin-top: 2px;
    overflow: hidden;
    color: #6b7280;
    font-size: 13px;
    line-height: 1.4;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  &__meta {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 8px;
  }

  &__chip {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    max-width: 240px;
    padding: 2px 8px;
    overflow: hidden;
    border-radius: 999px;
    background: #f3f4f6;
    color: #4b5563;
    font-size: 12px;
    line-height: 1.4;
    white-space: nowrap;

    .q-icon {
      flex: 0 0 auto;
    }

    &--cancel {
      background: #fdecea;
      color: #c62828;
    }

    &--waiting {
      background: #fff6e5;
      color: #b26a00;
    }
  }

  &__chip-label {
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  &__aside {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 2px;
    min-width: 132px;
  }

  &__amount {
    font-size: 16px;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    line-height: 1.3;
    white-space: nowrap;

    &--in {
      color: #2e7d32;
    }

    &--out {
      color: #c62828;
    }

    &--none {
      color: #6b7280;
      font-size: 14px;
      font-weight: 600;
    }
  }

  &--cancel &__amount {
    color: #9ca3af;
    text-decoration: line-through;
  }

  &__date,
  &__balance {
    color: #6b7280;
    font-size: 12px;
    line-height: 1.4;
    white-space: nowrap;
  }

  &__balance {
    font-variant-numeric: tabular-nums;
  }

  &__actions {
    display: flex;
    gap: 2px;
  }
}

@media (max-width: 720px) {
  .finance-card {
    grid-template-columns: auto minmax(0, 1fr) auto;

    &__aside {
      grid-column: 2 / -1;
      align-items: flex-start;
      min-width: 0;
      padding-left: 0;
    }

    &__actions {
      grid-row: 1;
      grid-column: 3;
    }
  }
}
</style>
