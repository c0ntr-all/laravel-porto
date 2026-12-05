<template>
  <div class="history-rank">
    <div class="history-rank__main">
      <slot />
    </div>
    <HistoryPlayMeter :count="count" :max="max" />
  </div>
</template>

<script lang="ts" setup>
import HistoryPlayMeter from 'src/components/client/Music/HistoryPlayMeter.vue'

defineProps<{
  count: number
  max: number
}>()
</script>

<style lang="scss" scoped>
.history-rank {
  display: flex;
  align-items: center;
  gap: 16px;
}

.history-rank__main {
  flex: 1;
  min-width: 0;
}
</style>
