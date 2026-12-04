<template>
  <span v-if="isAdmin" class="fix-note">
    <q-btn
      :icon="matWarningAmber"
      :label="compact ? undefined : 'Need Fix'"
      :round="compact"
      :outline="!hasNote"
      :unelevated="hasNote"
      :color="hasNote ? 'warning' : 'grey-8'"
      :text-color="hasNote ? 'black' : undefined"
      no-caps
      dense
      @click.stop="openDialog"
    >
      <q-tooltip v-if="compact">Need Fix</q-tooltip>
    </q-btn>

    <q-dialog v-model="open">
      <q-card class="fix-note__dialog">
        <q-card-section class="row items-center q-pb-none">
          <div class="text-h6">Need Fix</div>
          <q-space />
          <q-btn icon="close" flat round dense v-close-popup />
        </q-card-section>
        <q-card-section>
          <q-input
            v-model="draft"
            type="textarea"
            autogrow
            filled
            label="Comment"
            hint="Leave empty to clear the mark"
          />
        </q-card-section>
        <q-card-actions align="right">
          <q-btn
            v-if="hasNote"
            flat
            no-caps
            label="Clear"
            :loading="saving"
            @click="save(null)"
          />
          <q-btn flat no-caps label="Cancel" v-close-popup />
          <q-btn
            unelevated
            no-caps
            color="warning"
            text-color="black"
            label="Save"
            :loading="saving"
            @click="save(draft)"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </span>
</template>

<script lang="ts" setup>
import { computed, ref, watch } from 'vue'
import { matWarningAmber } from '@quasar/extras/material-icons'
import { storeToRefs } from 'pinia'
import { useUserStore } from 'src/stores/modules/userStore'
import { musicFixNoteApi, MusicFixNoteKind } from 'src/api/requests/musicFixNoteApi'
import { handleApiError, handleApiSuccess } from 'src/utils/jsonapi'

const props = defineProps<{
  kind: MusicFixNoteKind
  entityId: string
  note?: string | null
  compact?: boolean
}>()

const emit = defineEmits<{
  saved: [note: string | null]
}>()

const { isAdmin } = storeToRefs(useUserStore())
const open = ref(false)
const saving = ref(false)
const current = ref<string | null>(props.note?.trim() ? props.note : null)
const draft = ref('')

const hasNote = computed(() => Boolean(current.value?.trim()))

watch(() => props.note, (value) => {
  current.value = value?.trim() ? value : null
})

const openDialog = () => {
  draft.value = current.value ?? ''
  open.value = true
}

const save = async (value: string | null) => {
  const note = value?.trim() ? value.trim() : null
  saving.value = true

  try {
    const response = await musicFixNoteApi.save(props.kind, props.entityId, note)
    current.value = note
    emit('saved', note)
    handleApiSuccess(response)
    open.value = false
  } catch (error) {
    handleApiError(error)
  } finally {
    saving.value = false
  }
}
</script>

<style lang="scss" scoped>
.fix-note__dialog {
  width: 100%;
  min-width: 420px;
  max-width: 560px;
}
</style>
