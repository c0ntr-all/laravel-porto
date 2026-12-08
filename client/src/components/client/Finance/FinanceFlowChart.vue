<template>
  <section class="flow-chart" aria-label="Доход, расход и перевод">
    <div class="flow-chart__visual">
      <svg class="flow-chart__svg" viewBox="0 0 42 42" aria-hidden="true">
        <circle
          class="flow-chart__track"
          cx="21"
          cy="21"
          r="15.9155"
          fill="none"
          stroke-width="4.2"
        />
        <circle
          v-for="slice in drawn"
          :key="slice.key"
          cx="21"
          cy="21"
          r="15.9155"
          fill="none"
          :stroke="slice.color"
          stroke-width="4.2"
          :stroke-dasharray="slice.dash"
          :stroke-dashoffset="slice.offset"
          transform="rotate(-90 21 21)"
        />
      </svg>
      <div class="flow-chart__center">
        <div class="flow-chart__total">{{ turnover }}</div>
        <div class="flow-chart__caption">{{ caption }}</div>
      </div>
      <q-inner-loading :showing="loading" color="primary" />
    </div>

    <ul class="flow-chart__legend">
      <li v-for="slice in slices" :key="slice.key" class="flow-chart__item">
        <span class="flow-chart__swatch" :style="{ background: slice.color }" />
        <span class="flow-chart__label">{{ slice.label }}</span>
        <span class="flow-chart__amount">{{ slice.money }}</span>
        <span class="flow-chart__count">{{ slice.countLabel }}</span>
      </li>
    </ul>
  </section>
</template>

<script lang="ts" setup>
import { computed } from 'vue'
import { IFinanceSummary } from 'src/types'
import { formatMoney, operationsCountLabel } from 'src/utils/Finance/transaction'

const CIRCUMFERENCE = 100

const props = defineProps<{
  summary: IFinanceSummary
  loading?: boolean
}>()

const slices = computed(() => {
  const items = [
    { key: 'income', label: 'Доход', color: '#1f8a4c', bucket: props.summary.income },
    { key: 'expense', label: 'Расход', color: '#d64545', bucket: props.summary.expense },
    { key: 'transfer', label: 'Перевод', color: '#4f6bed', bucket: props.summary.transfer }
  ]

  return items.map(item => ({
    ...item,
    amount: Number(item.bucket.amount) || 0,
    count: item.bucket.count,
    money: formatMoney(item.bucket.amount),
    countLabel: operationsCountLabel(item.bucket.count)
  }))
})

const amountTotal = computed(() => slices.value.reduce((sum, slice) => sum + slice.amount, 0))
const countTotal = computed(() => slices.value.reduce((sum, slice) => sum + slice.count, 0))
const byCount = computed(() => amountTotal.value <= 0 && countTotal.value > 0)

const drawn = computed(() => {
  const weightOf = (slice: { amount: number, count: number }) => (byCount.value ? slice.count : slice.amount)
  const total = slices.value.reduce((sum, slice) => sum + weightOf(slice), 0)
  if (total <= 0) return []

  const visible = slices.value.filter(slice => weightOf(slice) > 0)
  if (visible.length === 1) {
    return [{
      key: visible[0].key,
      color: visible[0].color,
      dash: `${CIRCUMFERENCE} 0`,
      offset: 0
    }]
  }

  let cursor = 0

  return visible.map((slice) => {
    const length = (weightOf(slice) / total) * CIRCUMFERENCE
    const start = cursor
    cursor += length

    return {
      key: slice.key,
      color: slice.color,
      dash: `${length} ${CIRCUMFERENCE - length}`,
      offset: -start
    }
  })
})

const turnover = computed(() => formatMoney(amountTotal.value))
const caption = computed(() => (byCount.value ? 'по количеству' : 'оборот'))
</script>

<style lang="scss" scoped>
.flow-chart {
  display: flex;
  align-items: center;
  gap: 28px;
  margin-bottom: 16px;
  padding: 18px 20px;
  background: #fff;
  border-radius: 16px;

  &__visual {
    position: relative;
    flex: 0 0 168px;
    width: 168px;
    height: 168px;
  }

  &__svg {
    width: 100%;
    height: 100%;
  }

  &__track {
    stroke: #eef0f6;
  }

  &__center {
    position: absolute;
    inset: 34px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
  }

  &__total {
    font-size: 15px;
    font-weight: 650;
    font-variant-numeric: tabular-nums;
    line-height: 1.2;
  }

  &__caption {
    margin-top: 2px;
    color: #6b7280;
    font-size: 12px;
  }

  &__legend {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 12px;
    min-width: 0;
    margin: 0;
    padding: 0;
    list-style: none;
  }

  &__item {
    display: grid;
    grid-template-columns: 12px minmax(0, 1fr) auto;
    grid-template-rows: auto auto;
    column-gap: 10px;
    align-items: center;
  }

  &__swatch {
    grid-row: 1 / span 2;
    width: 12px;
    height: 12px;
    border-radius: 999px;
  }

  &__label {
    font-size: 14px;
    font-weight: 600;
  }

  &__amount {
    font-size: 15px;
    font-weight: 650;
    font-variant-numeric: tabular-nums;
  }

  &__count {
    grid-column: 2 / -1;
    color: #6b7280;
    font-size: 12px;
  }
}

@media (max-width: 720px) {
  .flow-chart {
    flex-direction: column;
    align-items: stretch;
    gap: 16px;
  }
}
</style>
