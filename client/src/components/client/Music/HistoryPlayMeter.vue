<template>
  <div class="history-play-meter">
    <div
      class="history-play-meter__fill bg-primary"
      :style="{ width: `${width}%` }"
    />
    <span
      class="history-play-meter__value"
      :class="width >= 16 ? 'text-white' : 'text-primary'"
    >
      {{ label }}
    </span>
  </div>
</template>

<script lang="ts" setup>
import { computed } from 'vue'

const props = defineProps<{
  count: number
  max: number
}>()

const width = computed(() => {
  if (props.max <= 0 || props.count <= 0) {
    return 0
  }

  return Math.min(100, (props.count / props.max) * 100)
})

const label = computed(() => new Intl.NumberFormat('ru-RU').format(props.count))
</script>

<style lang="scss" scoped>
.history-play-meter {
  position: relative;
  width: 250px;
  height: 32px;
  flex: 0 0 250px;
  overflow: hidden;
  border-radius: 6px;
  background: color-mix(in srgb, var(--q-primary) 14%, white);
}

.history-play-meter__fill {
  position: absolute;
  top: 0;
  bottom: 0;
  left: 0;
}

.history-play-meter__value {
  position: relative;
  z-index: 1;
  display: flex;
  align-items: center;
  height: 100%;
  padding-left: 10px;
  font-size: 0.85rem;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}
</style>
