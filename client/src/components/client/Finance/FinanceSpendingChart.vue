<template>
  <section class="spending-chart" aria-label="Траты по видам">
    <div class="spending-chart__title">Виды трат</div>
    <div class="spending-chart__body">
      <div class="spending-chart__visual">
        <svg class="spending-chart__svg" viewBox="0 0 42 42" aria-hidden="true">
          <circle
            class="spending-chart__track"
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
        <div class="spending-chart__center">
          <div class="spending-chart__total">{{ totalLabel }}</div>
          <div class="spending-chart__caption">траты</div>
        </div>
        <q-inner-loading :showing="loading" color="primary" />
      </div>

      <ul v-if="slices.length" class="spending-chart__legend">
        <li v-for="slice in slices" :key="slice.key" class="spending-chart__item">
          <span class="spending-chart__swatch" :style="{ background: slice.color }" />
          <q-icon :name="slice.icon" size="16px" color="grey-8" />
          <span class="spending-chart__label">{{ slice.name }}</span>
          <span class="spending-chart__amount">{{ slice.money }}</span>
        </li>
      </ul>
      <div v-else class="spending-chart__empty">
        Нет трат по выбранным фильтрам
      </div>
    </div>
  </section>
</template>

<script lang="ts" setup>
import { computed } from 'vue'
import { IFinanceSpendingSlice } from 'src/types'
import { formatMoney } from 'src/utils/Finance/transaction'

const CIRCUMFERENCE = 100
const PALETTE = ['#4f6bed', '#1f8a4c', '#d64545', '#e39b2b', '#7c4dff', '#00897b', '#c2185b', '#5c6bc0']

const props = defineProps<{
  categories: IFinanceSpendingSlice[]
  loading?: boolean
}>()

const slices = computed(() => props.categories.map((category, index) => ({
  key: category.id ?? 'none',
  name: category.name,
  icon: category.icon || 'category',
  color: category.id ? PALETTE[index % PALETTE.length] : '#9aa3b2',
  amount: Number(category.amount) || 0,
  money: formatMoney(category.amount)
})))

const total = computed(() => slices.value.reduce((sum, slice) => sum + slice.amount, 0))
const totalLabel = computed(() => formatMoney(total.value))

const drawn = computed(() => {
  if (total.value <= 0) return []

  const visible = slices.value.filter(slice => slice.amount > 0)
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
    const length = (slice.amount / total.value) * CIRCUMFERENCE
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
</script>

<style lang="scss" scoped>
.spending-chart {
  padding: 18px 20px;
  background: #fff;
  border-radius: 16px;

  &__title {
    margin-bottom: 12px;
    font-size: 14px;
    font-weight: 650;
  }

  &__body {
    display: flex;
    align-items: center;
    gap: 20px;
  }

  &__visual {
    position: relative;
    flex: 0 0 148px;
    width: 148px;
    height: 148px;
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
    inset: 32px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
  }

  &__total {
    font-size: 14px;
    font-weight: 650;
    font-variant-numeric: tabular-nums;
  }

  &__caption,
  &__empty {
    color: #6b7280;
    font-size: 12px;
  }

  &__legend {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 8px;
    max-height: 148px;
    margin: 0;
    padding: 0;
    overflow: auto;
    list-style: none;
  }

  &__item {
    display: grid;
    grid-template-columns: 10px 16px minmax(0, 1fr) auto;
    gap: 8px;
    align-items: center;
  }

  &__swatch {
    width: 10px;
    height: 10px;
    border-radius: 999px;
  }

  &__label {
    overflow: hidden;
    font-size: 13px;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  &__amount {
    font-size: 13px;
    font-weight: 650;
    font-variant-numeric: tabular-nums;
  }
}

@media (max-width: 720px) {
  .spending-chart__body {
    flex-direction: column;
    align-items: stretch;
  }
}
</style>
