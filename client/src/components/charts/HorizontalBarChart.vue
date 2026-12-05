<template>
  <section class="hbar" :aria-label="title">
    <header class="hbar__header">
      <div class="hbar__title">{{ title }}</div>
      <slot name="actions" />
    </header>

    <div v-if="points.length" class="hbar__plot">
      <div
        v-for="point in points"
        :key="point.label"
        class="hbar__row"
      >
        <div class="hbar__label">{{ point.label }}</div>
        <div class="hbar__track">
          <div
            class="hbar__bar"
            :style="{ width: barWidth(point.value) }"
          />
        </div>
        <div class="hbar__value">{{ point.value }}</div>
      </div>

      <div class="hbar__axis" aria-hidden="true">
        <span class="hbar__axis-label" />
        <span class="hbar__ticks">
          <span
            v-for="tick in scale.ticks"
            :key="tick"
          >{{ formatTick(tick) }}</span>
        </span>
        <span class="hbar__axis-value" />
      </div>
    </div>

    <div v-else class="hbar__empty">Нет данных</div>
  </section>
</template>

<script lang="ts" setup>
import { computed } from 'vue'
import { formatPlayCountTick, resolveBarScale } from 'src/charts/barScale'
import { ChartPoint } from 'src/charts/types'

const props = withDefaults(defineProps<{
  title: string
  points: ChartPoint[]
  formatTick?: (value: number) => string
}>(), {
  formatTick: formatPlayCountTick
})

const scale = computed(() => resolveBarScale(props.points))

const barWidth = (value: number): string => {
  if (scale.value.max <= 0) {
    return '0%'
  }

  return `${Math.max(0, Math.min(100, (value / scale.value.max) * 100))}%`
}
</script>

<style lang="scss" scoped>
.hbar {
  padding: 16px;
  border-radius: 12px;
  background: #fff;

  &__header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 16px;
  }

  &__title {
    font-size: 0.95rem;
    font-weight: 600;
    line-height: 32px;
  }

  &__row,
  &__axis {
    display: grid;
    grid-template-columns: 72px minmax(0, 1fr) 42px;
    gap: 8px;
    align-items: center;
  }

  &__row + &__row {
    margin-top: 10px;
  }

  &__label,
  &__value {
    color: #5f6368;
    font-size: 0.8rem;
    font-variant-numeric: tabular-nums;
  }

  &__value {
    text-align: right;
  }

  &__track {
    height: 14px;
    overflow: hidden;
    border-radius: 999px;
    background: rgba(25, 118, 210, 0.12);
  }

  &__bar {
    height: 100%;
    border-radius: inherit;
    background: #1976d2;
  }

  &__axis {
    margin-top: 8px;
  }

  &__ticks {
    display: flex;
    justify-content: space-between;
    color: #8a8f98;
    font-size: 0.68rem;
    font-variant-numeric: tabular-nums;
  }

  &__empty {
    color: #8a8f98;
    font-size: 0.85rem;
  }
}
</style>
