<template>
  <q-form class="finance-form" greedy @submit="onSubmit">
    <q-btn-toggle
      v-model="direction"
      class="finance-form__direction"
      spread
      no-caps
      unelevated
      toggle-color="primary"
      :options="TRANSACTION_DIRECTION_OPTIONS"
    />

    <q-input
      v-model="amount"
      label="Сумма"
      filled
      dense
      inputmode="decimal"
      suffix="₽"
      :rules="[validateAmount]"
    />

    <q-input
      v-model="counterparty"
      label="Название"
      filled
      dense
      maxlength="255"
      :rules="[validateTitle]"
    />

    <q-select
      v-model="operationType"
      label="Тип операции"
      filled
      dense
      emit-value
      map-options
      :options="TRANSACTION_OPERATION_OPTIONS"
      :rules="[validateOperation]"
    />

    <q-input
      v-model="occurredOn"
      label="Дата"
      type="date"
      filled
      dense
      :rules="[validateDate]"
    />

    <q-input
      v-model="occurredTime"
      label="Время"
      filled
      dense
      clearable
      hint="Необязательно"
      mask="time"
      :rules="[validateTime]"
    >
      <template #prepend>
        <q-icon name="access_time" class="cursor-pointer">
          <q-popup-proxy cover transition-show="scale" transition-hide="scale">
            <q-time v-model="occurredTime" format24h mask="HH:mm">
              <div class="row items-center justify-end">
                <q-btn v-close-popup label="Закрыть" color="primary" flat />
              </div>
            </q-time>
          </q-popup-proxy>
        </q-icon>
      </template>
    </q-input>

    <div class="finance-form__actions">
      <q-btn
        flat
        no-caps
        label="Отмена"
        :disable="saving"
        @click="emit('cancel')"
      />
      <q-btn
        type="submit"
        unelevated
        no-caps
        color="primary"
        :label="transaction ? 'Сохранить' : 'Добавить'"
        :loading="saving"
      />
    </div>
  </q-form>
</template>

<script lang="ts" setup>
import { ref, watch } from 'vue'
import { TRANSACTION_DIRECTION_OPTIONS, TransactionDirectionEnum } from 'src/enums/Finance/TransactionDirectionEnum'
import { TRANSACTION_OPERATION_OPTIONS, TransactionOperationTypeEnum } from 'src/enums/Finance/TransactionOperationTypeEnum'
import { IFinanceTransaction, IFinanceTransactionPayload } from 'src/types'
import { normalizeAmountInput, todayIsoDate } from 'src/utils/Finance/transaction'

const props = defineProps<{
  transaction?: IFinanceTransaction | null
  saving?: boolean
}>()

const emit = defineEmits<{
  submit: [payload: IFinanceTransactionPayload]
  cancel: []
}>()

const direction = ref<TransactionDirectionEnum>(TransactionDirectionEnum.Expense)
const amount = ref('')
const counterparty = ref('')
const operationType = ref<TransactionOperationTypeEnum | null>(TransactionOperationTypeEnum.Purchase)
const occurredOn = ref(todayIsoDate())
const occurredTime = ref<string | null>('')

function apply (transaction: IFinanceTransaction | null | undefined): void {
  if (!transaction) {
    direction.value = TransactionDirectionEnum.Expense
    amount.value = ''
    counterparty.value = ''
    operationType.value = TransactionOperationTypeEnum.Purchase
    occurredOn.value = todayIsoDate()
    occurredTime.value = ''
    return
  }

  direction.value = transaction.direction ?? TransactionDirectionEnum.Expense
  amount.value = displayAmount(transaction.amount)
  counterparty.value = transaction.correspondent
  operationType.value = transaction.operation_type
  occurredOn.value = transaction.date
  occurredTime.value = transaction.time ? transaction.time.slice(0, 5) : ''
}

function displayAmount (amount: string | null): string {
  if (amount == null || amount === '') return ''

  const value = Number(amount)
  return Number.isFinite(value) ? Math.abs(value).toFixed(2) : amount
}

watch(() => props.transaction, apply, { immediate: true })

function validateAmount (value: string): true | string {
  return normalizeAmountInput(value) ? true : 'Укажите сумму больше 0, не больше двух знаков после запятой'
}

function validateTitle (value: string): true | string {
  const text = value.trim()
  if (!text) return 'Укажите название'
  if (text.length > 255) return 'Не длиннее 255 символов'
  return true
}

function validateOperation (value: TransactionOperationTypeEnum | null): true | string {
  return value ? true : 'Выберите тип операции'
}

function validateDate (value: string): true | string {
  return /^\d{4}-\d{2}-\d{2}$/.test(value) ? true : 'Укажите дату'
}

function validateTime (value: string | null): true | string {
  const time = (value ?? '').trim()
  if (!time) return true
  return /^\d{2}:\d{2}$/.test(time) ? true : 'Время в формате ЧЧ:ММ'
}

function onSubmit (): void {
  const normalizedAmount = normalizeAmountInput(amount.value)
  if (!normalizedAmount || !operationType.value) return

  const time = (occurredTime.value ?? '').trim()

  emit('submit', {
    amount: normalizedAmount,
    direction: direction.value,
    counterparty: counterparty.value.trim(),
    operation_type: operationType.value,
    occurred_on: occurredOn.value,
    occurred_time: time || null
  })
}
</script>

<style lang="scss" scoped>
.finance-form {
  display: flex;
  flex-direction: column;
  gap: 12px;

  &__direction {
    align-self: flex-start;
  }

  &__actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 4px;
  }
}
</style>
