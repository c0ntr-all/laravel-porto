<template>
  <q-dialog
    :model-value="modelValue"
    maximized
    @update:model-value="emit('update:modelValue', $event)"
  >
    <div class="cover-lightbox" @click="emit('update:modelValue', false)">
      <q-btn
        class="cover-lightbox__close"
        icon="close"
        flat
        round
        color="white"
        aria-label="Close"
        @click.stop="emit('update:modelValue', false)"
      />
      <img
        v-if="src"
        class="cover-lightbox__image"
        :src="src"
        :alt="alt"
        @click.stop
      >
    </div>
  </q-dialog>
</template>

<script lang="ts" setup>
defineProps<{
  modelValue: boolean
  src?: string | null
  alt?: string
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()
</script>

<style lang="scss" scoped>
.cover-lightbox {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  height: 100%;
  background: #000;
}

.cover-lightbox__image {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.cover-lightbox__close {
  position: absolute;
  top: 12px;
  right: 12px;
  z-index: 1;
}
</style>
