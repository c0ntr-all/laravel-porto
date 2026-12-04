<template>
  <div>
    <q-input
      :model-value="model"
      :label="label"
      :hint="hint"
      outlined
      dense
      @update:model-value="onInput"
    >
      <template #append>
        <q-btn
          icon="folder_open"
          flat
          round
          dense
          @click.stop="openPicker"
        >
          <q-tooltip>Choose folder</q-tooltip>
        </q-btn>
      </template>
    </q-input>

    <q-dialog v-model="open">
      <q-card class="folder-picker">
        <q-card-section class="row items-center">
          <div class="text-h6">Choose folder</div>
          <q-space />
          <q-btn icon="close" flat round dense v-close-popup />
        </q-card-section>
        <q-separator />
        <q-card-section>
          <MusicLibraryFolderTree
            v-if="open"
            v-model="draft"
            hide-upload
            hide-title
            scroll-height="320px"
          />
        </q-card-section>
        <q-separator />
        <q-card-actions align="right">
          <q-btn flat no-caps v-close-popup>Cancel</q-btn>
          <q-btn
            color="primary"
            unelevated
            no-caps
            :disable="!draft"
            @click="apply"
          >
            Select
          </q-btn>
        </q-card-actions>
      </q-card>
    </q-dialog>
  </div>
</template>

<script lang="ts" setup>
import { ref } from 'vue'
import MusicLibraryFolderTree from 'src/components/admin/Music/MusicLibraryFolderTree.vue'

defineProps<{
  label: string
  hint?: string
}>()

const model = defineModel<string>({ default: '' })

const open = ref(false)
const draft = ref<string | null>(null)

const onInput = (value: string | number | null) => {
  model.value = value == null ? '' : String(value)
}

const openPicker = () => {
  draft.value = model.value.trim() === '' ? null : model.value
  open.value = true
}

const apply = () => {
  if (!draft.value) {
    return
  }

  model.value = draft.value
  open.value = false
}
</script>

<style lang="scss" scoped>
.folder-picker {
  width: 640px;
  max-width: 94vw;
}
</style>
