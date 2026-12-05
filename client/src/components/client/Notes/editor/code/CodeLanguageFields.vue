<template>
  <q-select
    v-model="language"
    :options="NOTE_CODE_LANGUAGES"
    option-value="id"
    option-label="label"
    emit-value
    map-options
    outlined
    dense
    label="Язык"
  />
</template>

<script lang="ts" setup>
import { computed } from 'vue'
import { NOTE_CODE_LANGUAGES } from 'src/utils/Notes/noteCode'

const model = defineModel<{ language: string }>({ required: true })

const language = computed({
  get: () => model.value.language,
  set: (value: string) => {
    model.value = { language: value }
  }
})
</script>
