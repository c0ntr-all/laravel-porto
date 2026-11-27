<template>
  <q-input
    :model-value="modelValue ?? ''"
    label="Остановился на (если не до конца)"
    hint="Время просмотра, например 00:32 или 00:32:15"
    outlined
    dense
    clearable
    placeholder="00:32:15"
    :rules="[
      val => !val || /^\d{1,2}:\d{2}(:\d{2})?$/.test(String(val).trim()) || 'Формат H:i или H:i:s'
    ]"
    @update:model-value="onChange"
  />
</template>

<script lang="ts" setup>
defineProps<{
  modelValue: string | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: string | null]
}>()

function onChange (value: string | number | null) {
  const raw = String(value ?? '').trim()
  emit('update:modelValue', !raw || raw === '00:00:00' ? null : raw)
}
</script>
