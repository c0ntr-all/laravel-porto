<template>
  <div v-if="total > 0" class="history-pager">
    <q-pagination
      :model-value="page"
      :max="lastPage"
      :max-pages="7"
      :disable="disable"
      direction-links
      boundary-links
      color="primary"
      @update:model-value="emit('update:page', $event)"
    />
  </div>
</template>

<script lang="ts" setup>
defineProps<{
  page: number
  lastPage: number
  total: number
  disable?: boolean
}>()

const emit = defineEmits<{
  'update:page': [page: number]
}>()
</script>

<style lang="scss" scoped>
.history-pager {
  display: flex;
  justify-content: center;
  margin-top: 20px;
}
</style>
