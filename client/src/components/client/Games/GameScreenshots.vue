<template>
  <section class="game-screenshots">
    <div class="game-screenshots__head">
      <h2 class="game-screenshots__title">Ваши скриншоты</h2>
      <div class="game-screenshots__actions">
        <q-btn
          v-if="hasAlbum"
          flat
          no-caps
          color="primary"
          icon="photo_album"
          label="Открыть в галерее"
          :to="{ name: 'gallery-album', params: { id: screenshotStore.albumId } }"
        />
        <q-btn
          v-else-if="items.length"
          unelevated
          no-caps
          color="primary"
          icon="photo_album"
          label="Создать альбом в галерее"
          :loading="creatingAlbum"
          @click="createAlbum"
        />
      </div>
    </div>

    <p v-if="items.length && !hasAlbum" class="game-screenshots__hint">
      Это позволит комментировать фото, добавлять теги и полноценно управлять ими в галерее
    </p>

    <div v-if="isLoading || pendingAlbum" class="game-screenshots__grid">
      <q-skeleton
        v-for="item in 4"
        :key="item"
        class="game-screenshots__skeleton"
      />
    </div>

    <p v-else-if="loadFailed" class="game-screenshots__empty">
      Не удалось загрузить скриншоты.
    </p>

    <div v-else-if="showingAlbum" class="game-screenshots__grid">
      <button
        v-for="item in albumPhotos"
        :key="item.id"
        type="button"
        class="game-screenshots__item"
        @click="openAlbum(item.id)"
      >
        <img
          class="game-screenshots__thumb"
          :src="albumThumb(item)"
          :alt="item.name || 'Скриншот'"
        >
        <span v-if="capturedAt(item.taken_at)" class="game-screenshots__date">
          {{ capturedAt(item.taken_at) }}
        </span>
      </button>
    </div>

    <div v-else-if="items.length" class="game-screenshots__grid">
      <button
        v-for="(item, index) in items"
        :key="item.name"
        type="button"
        class="game-screenshots__item"
        @click="openFile(index)"
      >
        <img
          class="game-screenshots__thumb"
          :src="imageUrl(item.thumb_url || item.url)"
          :alt="item.name"
        >
        <span v-if="capturedAt(item.taken_at)" class="game-screenshots__date">
          {{ capturedAt(item.taken_at) }}
        </span>
      </button>
    </div>

    <p v-else class="game-screenshots__empty">
      Скриншотов для этой игры нет.
    </p>

    <GalleryCarousel
      v-if="showingAlbum"
      v-model="albumViewerOpen"
      v-model:current-slide-id="currentSlideId"
      :slides="albumPhotos"
    />

    <q-dialog v-model="viewerOpen" maximized>
      <div class="game-screenshots__stage">
        <q-btn
          class="game-screenshots__close"
          icon="close"
          flat
          round
          color="white"
          aria-label="Закрыть"
          @click="viewerOpen = false"
        />
        <button
          v-if="selectedIndex > 0"
          type="button"
          class="game-screenshots__arrow game-screenshots__arrow--prev"
          aria-label="Предыдущий"
          @click="step(-1)"
        >
          <q-icon name="chevron_left" size="36px" />
        </button>
        <img
          v-if="selected"
          class="game-screenshots__full"
          :src="imageUrl(selected.url)"
          :alt="selected.name"
        >
        <button
          v-if="selectedIndex < items.length - 1"
          type="button"
          class="game-screenshots__arrow game-screenshots__arrow--next"
          aria-label="Следующий"
          @click="step(1)"
        >
          <q-icon name="chevron_right" size="36px" />
        </button>
        <div v-if="selected && capturedAt(selected.taken_at)" class="game-screenshots__caption">
          {{ capturedAt(selected.taken_at) }}
        </div>
      </div>
    </q-dialog>
  </section>
</template>

<script lang="ts" setup>
import { computed, onUnmounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { mapGalleryAlbumResponse } from 'src/api/mappers/gallery.mapper'
import { galleryApi } from 'src/api/requests/galleryApi'
import { gameScreenshotApi } from 'src/api/requests/gameScreenshotApi'
import GalleryCarousel from 'src/components/client/Gallery/GalleryCarousel.vue'
import { useGameScreenshotStore } from 'src/stores/modules/gameScreenshotStore'
import { IGalleryAlbum, IGalleryMediaItem } from 'src/types/gallery'
import { isGalleryVideo, resolveAuthedMediaUrl, resolveMediaUrl } from 'src/utils/gallery'
import { formatScreenshotCapturedAt, notifyGameApiError, resolveGameScreenshotUrl } from 'src/utils/game'

const props = defineProps<{
  gameId: string
}>()

const router = useRouter()
const screenshotStore = useGameScreenshotStore()
const viewerOpen = ref(false)
const selectedIndex = ref(0)
const creatingAlbum = ref(false)
const album = ref<IGalleryAlbum | null>(null)
const albumLoading = ref(false)
const albumViewerOpen = ref(false)
const currentSlideId = ref('')
let albumRequest = 0

const isLoading = computed(() => (
  screenshotStore.isLoading && screenshotStore.activeGameId === props.gameId
))

const loadFailed = computed(() => (
  screenshotStore.loadFailed && screenshotStore.activeGameId === props.gameId
))

const items = computed(() => {
  if (screenshotStore.loadedGameId !== props.gameId) {
    return []
  }

  return screenshotStore.screenshots
})

const hasAlbum = computed(() => (
  screenshotStore.loadedGameId === props.gameId && Boolean(screenshotStore.albumId)
))

const pendingAlbum = computed(() => (
  hasAlbum.value && album.value === null && albumLoading.value
))

const albumPhotos = computed(() => {
  const media = (album.value?.media ?? []).filter(item => !isGalleryVideo(item))

  return [...media].sort((left, right) => {
    const leftKey = left.taken_at || left.created_at || ''
    const rightKey = right.taken_at || right.created_at || ''

    return rightKey.localeCompare(leftKey)
  })
})

const showingAlbum = computed(() => albumPhotos.value.length > 0)

const selected = computed(() => items.value[selectedIndex.value] ?? null)

function imageUrl(path: string): string {
  return resolveGameScreenshotUrl(path)
}

function capturedAt(value?: string | null): string | null {
  return formatScreenshotCapturedAt(value)
}

function albumThumb(item: IGalleryMediaItem): string {
  if (item.file_missing || item.thumb_status === 'pending' || item.thumb_status === 'failed') {
    return resolveAuthedMediaUrl(item.original || item.original_path)
  }

  return resolveMediaUrl(item.list_thumb_path) || resolveAuthedMediaUrl(item.original || item.original_path)
}

function openFile(index: number): void {
  selectedIndex.value = index
  viewerOpen.value = true
}

function openAlbum(id: string): void {
  currentSlideId.value = id
  albumViewerOpen.value = true
}

function step(delta: number): void {
  const next = selectedIndex.value + delta

  if (next < 0 || next >= items.value.length) {
    return
  }

  selectedIndex.value = next
}

function onKeydown(event: KeyboardEvent): void {
  if (!viewerOpen.value) {
    return
  }

  if (event.key === 'ArrowLeft') {
    step(-1)
  } else if (event.key === 'ArrowRight') {
    step(1)
  }
}

async function createAlbum(): Promise<void> {
  creatingAlbum.value = true

  try {
    const response = await gameScreenshotApi.createAlbum(props.gameId)
    const created = mapGalleryAlbumResponse(response)

    await router.push({ name: 'gallery-album', params: { id: created.id } })
  } catch (error) {
    notifyGameApiError(error)
  } finally {
    creatingAlbum.value = false
  }
}

watch(viewerOpen, (open) => {
  if (open) {
    window.addEventListener('keydown', onKeydown)
    return
  }

  window.removeEventListener('keydown', onKeydown)
})

watch(
  () => [props.gameId, screenshotStore.albumId, screenshotStore.loadedGameId] as const,
  async ([gameId, albumId, loadedGameId]) => {
    const request = ++albumRequest

    if (!albumId || loadedGameId !== gameId) {
      album.value = null
      albumLoading.value = false
      return
    }

    albumLoading.value = true

    try {
      const response = await galleryApi.getAlbum(albumId)

      if (request !== albumRequest) {
        return
      }

      album.value = mapGalleryAlbumResponse(response)
    } catch {
      if (request !== albumRequest) {
        return
      }

      album.value = null
    } finally {
      if (request === albumRequest) {
        albumLoading.value = false
      }
    }
  }
)

watch(
  () => props.gameId,
  (gameId) => {
    viewerOpen.value = false
    albumViewerOpen.value = false
    selectedIndex.value = 0
    currentSlideId.value = ''
    void screenshotStore.getScreenshots(gameId)
  },
  { immediate: true }
)

onUnmounted(() => {
  window.removeEventListener('keydown', onKeydown)
})
</script>

<style lang="scss" scoped>
.game-screenshots {
  margin-top: 2.5rem;

  &__head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
  }

  &__title {
    margin: 0;
    font-size: 1.35rem;
    line-height: 1.3;
    font-weight: 700;
    color: #282f53;
  }

  &__actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
  }

  &__hint {
    max-width: 640px;
    margin: 8px 0 0;
    color: #777a8f;
    font-size: 14px;
    line-height: 1.45;
  }

  &__grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 12px;
    margin-top: 1rem;
  }

  &__skeleton,
  &__item {
    height: 140px;
    border-radius: 12px;
  }

  &__item {
    position: relative;
    padding: 0;
    border: 0;
    overflow: hidden;
    background: #ececf4;
    cursor: pointer;
  }

  &__thumb {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
  }

  &__date {
    position: absolute;
    left: 8px;
    bottom: 8px;
    max-width: calc(100% - 16px);
    padding: 2px 7px;
    border-radius: 6px;
    background: rgba(17, 17, 17, 0.72);
    color: #fff;
    font-size: 12px;
    line-height: 1.35;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  &__empty {
    margin: 1rem 0 0;
    color: #777a8f;
    font-size: 14px;
    line-height: 1.45;
  }

  &__stage {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
    background: #000;
  }

  &__full {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: contain;
  }

  &__close {
    position: absolute;
    top: 12px;
    right: 12px;
    z-index: 2;
  }

  &__arrow {
    position: absolute;
    top: 50%;
    z-index: 2;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 48px;
    height: 72px;
    padding: 0;
    border: 0;
    border-radius: 8px;
    transform: translateY(-50%);
    background: rgba(0, 0, 0, 0.45);
    color: #fff;
    cursor: pointer;

    &--prev {
      left: 16px;
    }

    &--next {
      right: 16px;
    }
  }

  &__caption {
    position: absolute;
    left: 50%;
    bottom: 20px;
    z-index: 2;
    transform: translateX(-50%);
    padding: 4px 10px;
    border-radius: 8px;
    background: rgba(17, 17, 17, 0.72);
    color: #fff;
    font-size: 14px;
    line-height: 1.35;
  }
}
</style>
