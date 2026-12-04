<template>
  <div class="relative-position">
    <div v-if="!hideTitle" class="text-subtitle1 q-mb-sm">Music library</div>
    <q-banner
      v-if="errorMessage"
      class="q-mb-sm"
      dense
      rounded
    >
      {{ errorMessage }}
    </q-banner>
    <q-scroll-area
      v-if="nodes.length"
      class="music-library-folder-tree"
      :style="{ height: scrollHeight }"
    >
      <q-tree
        :nodes="nodes"
        node-key="path"
        selected-color="primary"
        :selected="selectedPath"
        :expanded="expanded"
        lazy
        dense
        no-selection-unset
        @update:selected="onSelect"
        @update:expanded="onExpanded"
        @lazy-load="onLazyLoad"
      >
        <template #default-header="prop">
          <div class="music-library-folder-tree__row row items-center no-wrap">
            <q-icon
              :key="`${prop.node.path}:${prop.node.uploaded}`"
              :name="prop.node.uploaded ? 'check_box' : 'check_box_outline_blank'"
              :color="prop.node.uploaded ? 'positive' : 'grey-5'"
              size="xs"
              class="q-mr-sm"
            />
            <div class="music-library-folder-tree__label ellipsis">{{ prop.node.label }}</div>
            <q-btn
              v-if="!hideUpload"
              class="music-library-folder-tree__upload"
              icon="upload"
              flat
              round
              dense
              size="sm"
              color="primary"
              :loading="uploadingPath === prop.node.path"
              :disable="uploadingPath != null && uploadingPath !== prop.node.path"
              @click.stop="emit('upload', prop.node.path)"
            >
              <q-tooltip>Upload this folder</q-tooltip>
            </q-btn>
          </div>
        </template>
      </q-tree>
    </q-scroll-area>
    <q-inner-loading :showing="isLoading">
      <q-spinner size="2em" color="primary" />
    </q-inner-loading>
  </div>
</template>

<script lang="ts" setup>
import { onMounted, ref, watch } from 'vue'
import { useMusicUploadStore } from 'src/stores/modules/musicUploadStore'
import {
  IMusicLibraryFolder,
  IMusicLibraryFolderTreeNode
} from 'src/types'

const selectedPath = defineModel<string | null>({ default: null })

withDefaults(defineProps<{
  uploadingPath?: string | null
  hideUpload?: boolean
  hideTitle?: boolean
  scrollHeight?: string
}>(), {
  hideUpload: false,
  hideTitle: false,
  scrollHeight: '420px'
})

const emit = defineEmits<{
  upload: [path: string]
}>()

const store = useMusicUploadStore()
const nodes = ref<IMusicLibraryFolderTreeNode[]>([])
const expanded = ref<string[]>([])
const isLoading = ref(false)
const errorMessage = ref<string | null>(null)

function normalizePath(path: string): string {
  return path.replace(/\//g, '\\').replace(/\\+$/, '').toLowerCase()
}

function parentPath(path: string): string | undefined {
  const normalized = path.replace(/\//g, '\\').replace(/\\+$/, '')
  const index = normalized.lastIndexOf('\\')

  if (index <= 2) {
    return undefined
  }

  return normalized.slice(0, index)
}

function toNode(folder: IMusicLibraryFolder): IMusicLibraryFolderTreeNode {
  return {
    path: folder.path,
    label: folder.name,
    uploaded: folder.uploaded,
    lazy: folder.has_children
  }
}

function mapNodes(
  list: IMusicLibraryFolderTreeNode[],
  update: (node: IMusicLibraryFolderTreeNode) => IMusicLibraryFolderTreeNode
): IMusicLibraryFolderTreeNode[] {
  return list.map(node => {
    const next = update(node)
    const children = next.children
      ? mapNodes(next.children, update)
      : node.children

    if (next === node && children === node.children) {
      return node
    }

    return {
      ...next,
      children
    }
  })
}

function markUploaded(path: string): void {
  const target = normalizePath(path)

  nodes.value = mapNodes(nodes.value, node => {
    if (node.uploaded || normalizePath(node.path) !== target) {
      return node
    }

    return {
      ...node,
      uploaded: true
    }
  })
}

function applyUploadedFlags(flags: Map<string, boolean>): void {
  nodes.value = mapNodes(nodes.value, node => {
    const uploaded = flags.get(normalizePath(node.path))
    if (uploaded === undefined || uploaded === node.uploaded) {
      return node
    }

    return {
      ...node,
      uploaded
    }
  })
}

function onSelect(path: string) {
  if (path) {
    selectedPath.value = path
  }
}

function onExpanded(value: readonly unknown[]) {
  expanded.value = value.map(item => String(item))
}

async function onLazyLoad(info: {
  node: IMusicLibraryFolderTreeNode
  done: (children?: IMusicLibraryFolderTreeNode[]) => void
  fail: () => void
}) {
  const result = await store.getLibraryFolders(info.node.path)

  if (!result) {
    info.fail()
    return
  }

  info.done(result.folders.map(toNode))
}

async function syncImportedFolder(path: string): Promise<void> {
  markUploaded(path)

  const parent = parentPath(path)
  const [parentResult, selfResult] = await Promise.all([
    store.getLibraryFolders(parent, { silent: true }),
    store.getLibraryFolders(path, { silent: true })
  ])

  const flags = new Map<string, boolean>()

  for (const result of [parentResult, selfResult]) {
    if (!result) {
      continue
    }

    result.folders.forEach(folder => {
      flags.set(normalizePath(folder.path), folder.uploaded)
    })
    flags.set(normalizePath(result.path), result.uploaded)
  }

  applyUploadedFlags(flags)
}

onMounted(async () => {
  isLoading.value = true
  errorMessage.value = null

  try {
    const result = await store.getLibraryFolders()
    if (!result) {
      errorMessage.value = 'Could not load the music library folders.'
      return
    }

    nodes.value = [{
      path: result.path,
      label: result.name,
      uploaded: result.uploaded,
      lazy: false,
      children: result.folders.map(toNode)
    }]
    expanded.value = result.path ? [result.path] : []
  } finally {
    isLoading.value = false
  }
})

watch(
  () => store.importedFolderTick,
  () => {
    const path = store.importedFolderPath
    if (!path) {
      return
    }

    void syncImportedFolder(path)
  }
)
</script>

<style lang="scss" scoped>
.music-library-folder-tree {
  :deep(.q-tree__node-header-content) {
    min-width: 0;
  }

  &__row {
    width: 100%;
    min-width: 0;
  }

  &__label {
    flex: 0 1 auto;
    min-width: 0;
  }

  &__upload {
    flex: 0 0 auto;
    margin-left: 2px;
  }
}
</style>
