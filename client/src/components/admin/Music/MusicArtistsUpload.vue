<template>
  <div class="row q-col-gutter-lg q-mb-lg items-start">
    <div class="col-12 col-md-6">
      <q-card flat bordered>
        <q-card-section>
          <MusicLibraryFolderTree
            v-model="fullPath"
            :uploading-path="uploadingPath"
            @upload="startUpload"
          />
        </q-card-section>
      </q-card>
    </div>
    <div class="col-12 col-md-6">
      <q-card flat bordered>
        <q-card-section>
          <div class="text-subtitle1 q-mb-md">Folder path</div>
          <form @submit.prevent.stop="uploadArtist" @reset.prevent.stop="onReset">
            <q-input
              v-model="fullPath"
              ref="fullPathRef"
              :rules="[
                (val: string | null) => !!val || 'Field must not be empty',
                (val: string | null) => (val?.length ?? 0) >= 10 || '10 symbols min'
              ]"
              lazy-rules
              label="Folder path"
              outlined
              dense
            />
            <div class="q-mt-md">
              <q-btn
                type="submit"
                :loading="processLoading"
                label="Upload"
                color="primary"
              />
              <q-btn
                type="reset"
                label="Reset"
                flat
                class="q-ml-sm"
                :disable="processLoading"
              />
            </div>
          </form>
          <div class="text-caption text-grey-7 q-mt-md">
            Select a folder in the library or paste a path.
            The upload icon next to a folder starts that folder immediately.
          </div>
        </q-card-section>
      </q-card>
    </div>
  </div>

  <MusicUploadProgress />

  <div class="text-h6 q-mb-md">Upload sessions</div>
  <MusicUploadsTable />
</template>
<script lang="ts" setup>
import { onUnmounted, ref } from 'vue'
import type { QInput } from 'quasar'
import { useMusicUploadStore } from 'src/stores/modules/musicUploadStore'
import MusicUploadsTable from 'src/components/admin/Music/MusicUploadsTable.vue'
import MusicUploadProgress from 'src/components/admin/Music/MusicUploadProgress.vue'
import MusicLibraryFolderTree from 'src/components/admin/Music/MusicLibraryFolderTree.vue'

const store = useMusicUploadStore()
const fullPath = ref<string | null>(null)
const fullPathRef = ref<QInput | null>(null)
const processLoading = ref(false)
const uploadingPath = ref<string | null>(null)

const startUpload = async (path: string) => {
  const trimmed = path.trim()
  if (!trimmed || processLoading.value) {
    return
  }

  fullPath.value = trimmed
  fullPathRef.value?.resetValidation()
  processLoading.value = true
  uploadingPath.value = trimmed

  try {
    await store.createUpload(trimmed)
  } finally {
    processLoading.value = false
    uploadingPath.value = null
  }
}

const uploadArtist = async () => {
  const isValid = await fullPathRef.value?.validate()
  if (!isValid || !fullPath.value) {
    return
  }

  await startUpload(fullPath.value)
}

const onReset = () => {
  fullPath.value = null
  fullPathRef.value?.resetValidation()
}

onUnmounted(() => {
  store.stopWatching()
})
</script>
