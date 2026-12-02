<template>
  <article class="finance-card" :class="`finance-card--${transaction.direction}`">
    <div class="finance-card__icon" aria-hidden="true">
      <q-icon :name="icon" size="22px" />
    </div>

    <div class="finance-card__body">
      <div class="finance-card__title" :title="transaction.counterparty">
        {{ transaction.counterparty }}
      </div>
      <div class="finance-card__description">
        <span class="finance-card__amount">{{ amount }}</span>
        <span class="finance-card__operation"> · {{ operationLabel }}</span>
      </div>
    </div>

    <time class="finance-card__date" :datetime="datetime">
      {{ dateLabel }}
    </time>

    <div class="finance-card__actions">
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
import { IFinanceTransaction } from 'src/types'
import {
  formatTransactionAmount,
  formatTransactionDate,
  transactionIcon,
  transactionOperationLabel
} from 'src/utils/Finance/transaction'

const props = defineProps<{
  transaction: IFinanceTransaction
  opening?: boolean
}>()

const emit = defineEmits<{
  edit: [transaction: IFinanceTransaction]
  remove: [transaction: IFinanceTransaction]
}>()

const icon = computed(() => transactionIcon(props.transaction.operation_type))
const amount = computed(() => formatTransactionAmount(props.transaction))
const operationLabel = computed(() => transactionOperationLabel(props.transaction.operation_type))
const dateLabel = computed(() => formatTransactionDate(
  props.transaction.occurred_on,
  props.transaction.occurred_time
))
const datetime = computed(() => {
  const time = props.transaction.occurred_time
  return time ? `${props.transaction.occurred_on}T${time}` : props.transaction.occurred_on
})
</script>

<style lang="scss" scoped>
.finance-card {
  display: flex;
  align-items: center;
  gap: 16px;
  min-height: 76px;
  padding: 14px 16px;
  background: #fff;
  border-radius: 12px;

  &__icon {
    display: flex;
    flex: 0 0 auto;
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

  &__body {
    flex: 1 1 auto;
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

  &__description {
    margin-top: 2px;
    overflow: hidden;
    font-size: 13px;
    line-height: 1.4;
    color: #6b7280;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  &--expense &__amount {
    color: #c62828;
  }

  &--income &__amount {
    color: #2e7d32;
  }

  &__date {
    flex: 0 0 auto;
    font-size: 13px;
    color: #6b7280;
    white-space: nowrap;
  }

  &__actions {
    display: flex;
    flex: 0 0 auto;
    gap: 2px;
  }
}

@media (max-width: 600px) {
  .finance-card {
    flex-wrap: wrap;

    &__date {
      width: 100%;
      padding-left: 60px;
    }

    &__actions {
      margin-left: auto;
    }
  }
}
</style>
