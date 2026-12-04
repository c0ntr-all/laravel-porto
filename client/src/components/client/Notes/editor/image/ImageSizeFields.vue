<template>
  <div class="image-size-fields">
    <div class="image-size-fields__size">
      <q-input
        :model-value="widthText"
        type="number"
        label="Ширина, px"
        outlined
        dense
        :min="IMAGE_SIZE_MIN"
        :max="IMAGE_SIZE_MAX"
        step="1"
        :error="widthInvalid"
        error-message="Целое число от 1 до 9999"
        @update:model-value="onWidth"
      />
      <q-input
        :model-value="heightText"
        type="number"
        label="Высота, px"
        outlined
        dense
        :min="IMAGE_SIZE_MIN"
        :max="IMAGE_SIZE_MAX"
        step="1"
        :error="heightInvalid"
        error-message="Целое число от 1 до 9999"
        @update:model-value="onHeight"
      />
    </div>
    <q-checkbox
      :model-value="keepRatio"
      dense
      label="Сохранять пропорции"
      @update:model-value="onKeepRatio"
    />
  </div>
</template>

<script lang="ts" setup>
import { computed, ref } from 'vue'
import { INoteImageSize } from 'src/types'
import { IMAGE_SIZE_MAX, IMAGE_SIZE_MIN, parsePixel } from 'src/components/client/Notes/editor/image/imageSize'

const model = defineModel<INoteImageSize>({ required: true })

const widthText = ref(textOf(model.value.width))
const heightText = ref(textOf(model.value.height))
const keepRatio = ref(true)
const ratioWidth = ref(model.value.width && model.value.width > 0 ? model.value.width : 1)
const ratioHeight = ref(model.value.height && model.value.height > 0 ? model.value.height : 1)

const widthInvalid = computed(() => widthText.value.trim() !== '' && parsePixel(widthText.value) == null)
const heightInvalid = computed(() => heightText.value.trim() !== '' && parsePixel(heightText.value) == null)

function textOf (value: number | null): string {
  return value == null ? '' : String(value)
}

function clamp (value: number): number {
  if (!Number.isFinite(value)) return IMAGE_SIZE_MIN
  return Math.min(IMAGE_SIZE_MAX, Math.max(IMAGE_SIZE_MIN, Math.round(value)))
}

function publish (): void {
  model.value = {
    width: parsePixel(widthText.value),
    height: parsePixel(heightText.value)
  }
}

function lockRatio (): void {
  const width = parsePixel(widthText.value)
  const height = parsePixel(heightText.value)
  if (width == null || height == null) return
  ratioWidth.value = width
  ratioHeight.value = height
}

function onWidth (value: string | number | null): void {
  widthText.value = value == null ? '' : String(value)
  const width = parsePixel(widthText.value)
  if (keepRatio.value && width != null && ratioWidth.value > 0) {
    heightText.value = String(clamp(width * ratioHeight.value / ratioWidth.value))
  }
  publish()
}

function onHeight (value: string | number | null): void {
  heightText.value = value == null ? '' : String(value)
  const height = parsePixel(heightText.value)
  if (keepRatio.value && height != null && ratioHeight.value > 0) {
    widthText.value = String(clamp(height * ratioWidth.value / ratioHeight.value))
  }
  publish()
}

function onKeepRatio (value: boolean | null): void {
  keepRatio.value = value === true
  if (keepRatio.value) lockRatio()
}
</script>

<style lang="scss" scoped>
.image-size-fields {
  display: flex;
  flex-direction: column;
  gap: 12px;

  &__size {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
  }
}
</style>
