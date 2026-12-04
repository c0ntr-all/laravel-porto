<template>
  <q-dialog
    :model-value="open"
    persistent
    position="right"
    transition-show="slide-left"
    transition-hide="slide-right"
    @hide="onHide"
  >
    <q-card class="track-sheet">
      <q-btn
        class="track-sheet__close"
        icon="close"
        flat
        round
        dense
        color="grey-8"
        aria-label="Закрыть"
        @click="requestClose"
      />

      <div v-if="loading" class="track-sheet__state">
        <q-skeleton type="rect" class="track-sheet__cover" />
        <q-skeleton type="text" width="70%" class="q-mt-md" />
        <q-skeleton type="text" width="40%" />
      </div>

      <div v-else-if="loadError" class="track-sheet__state text-grey-7">
        Не удалось открыть трек
      </div>

      <template v-else-if="track">
        <div class="track-sheet__cover">
          <q-img
            v-if="cover"
            :src="cover"
            :alt="track.name"
            ratio="1"
          >
            <div class="track-sheet__cover-overlay absolute-bottom">
              <q-btn
                unelevated
                no-caps
                color="primary"
                :icon="isPlaying ? 'pause' : 'play_arrow'"
                :label="isPlaying ? 'Пауза' : 'Слушать'"
                @click="listen"
              />
              <div class="track-sheet__rating-wrap">
                <q-rating
                  :model-value="track.rate"
                  :max="5"
                  size="1.4em"
                  color="amber"
                  icon="star_border"
                  icon-selected="star"
                  @update:model-value="rateTrack"
                />
              </div>
            </div>
          </q-img>
          <div v-else class="track-sheet__cover-fallback">
            <q-icon name="music_note" size="64px" color="grey-5" />
            <div class="track-sheet__cover-overlay track-sheet__cover-overlay--fallback">
              <q-btn
                unelevated
                no-caps
                color="primary"
                :icon="isPlaying ? 'pause' : 'play_arrow'"
                :label="isPlaying ? 'Пауза' : 'Слушать'"
                @click="listen"
              />
              <div class="track-sheet__rating-wrap">
                <q-rating
                  :model-value="track.rate"
                  :max="5"
                  size="1.4em"
                  color="amber"
                  icon="star_border"
                  icon-selected="star"
                  @update:model-value="rateTrack"
                />
              </div>
            </div>
          </div>
        </div>

        <div class="track-sheet__body">
          <h2 class="track-sheet__title">
            {{ track.name }}
            <span v-if="track.duration" class="track-sheet__duration">· {{ track.duration }}</span>
          </h2>
          <div v-if="track.credits" class="track-sheet__credits">{{ track.credits }}</div>

          <div class="track-sheet__meta">
            <div class="track-sheet__row">
              <div class="track-sheet__label">Исполнитель</div>
              <div class="track-sheet__value">
                <template v-if="artists.length">
                  <template v-for="(artist, index) in artists" :key="artist.id">
                    <router-link :to="{ name: 'artist-albums', params: { id: artist.id } }">
                      {{ artist.name }}
                    </router-link>
                    <span v-if="index < artists.length - 1"> • </span>
                  </template>
                </template>
                <span v-else>{{ track.artist || 'Не указан' }}</span>
              </div>
            </div>

            <div class="track-sheet__row">
              <div class="track-sheet__label">Альбом</div>
              <div class="track-sheet__value">
                <router-link
                  v-if="track.album"
                  :to="{ name: 'album', params: { id: track.album.id } }"
                >
                  {{ track.album.name }}
                </router-link>
                <span v-else>Не указан</span>
              </div>
            </div>

            <div class="track-sheet__row">
              <div class="track-sheet__label">Прослушивания</div>
              <div class="track-sheet__value">{{ playsLabel }}</div>
            </div>

            <div class="track-sheet__row">
              <div class="track-sheet__label">Теги</div>
              <div class="track-sheet__value">
                <div v-if="track.tags?.length" class="track-sheet__tags">
                  <q-chip
                    v-for="tag in track.tags"
                    :key="tag.id"
                    dense
                    outline
                    color="primary"
                    text-color="primary"
                    size="sm"
                  >
                    {{ tag.name }}
                  </q-chip>
                </div>
                <span v-else>Не указаны</span>
              </div>
            </div>
          </div>

        </div>
      </template>
    </q-card>
  </q-dialog>
</template>

<script lang="ts" setup>
import { computed, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { trackApi } from 'src/api/requests/trackApi'
import { mapTrackResponse } from 'src/api/mappers/Music/track.mapper'
import { handleApiError, handleApiSuccess } from 'src/utils/jsonapi'
import { api } from 'src/boot/axios'
import { useMusicPlayer } from 'src/stores/modules/musicPlayer'
import { ITrack } from 'src/types'

const props = defineProps<{
  id: string
}>()

const router = useRouter()
const musicPlayer = useMusicPlayer()
const open = ref(true)
const closing = ref(false)
const loading = ref(true)
const loadError = ref(false)
const track = ref<ITrack | null>(null)
let requestId = 0

const artists = computed(() => track.value?.artists ?? [])
const cover = computed(() => track.value?.image || track.value?.album?.image || '')
const isPlaying = computed(() => (
  Boolean(track.value && musicPlayer.isCurrentTrack(track.value.id) && musicPlayer.isPlaying)
))
const playsLabel = computed(() => formatPlays(track.value?.plays_count ?? 0))

const load = async (id: string): Promise<void> => {
  requestId += 1
  const current = requestId
  loading.value = true
  loadError.value = false

  try {
    const response = await trackApi.getTrack(id)
    if (current !== requestId) {
      return
    }
    track.value = mapTrackResponse(response)
    const savedRate = musicPlayer.getTrackRate(track.value.id)
    if (savedRate !== null) {
      track.value.rate = savedRate
    }
    document.title = track.value.name
  } catch (error) {
    if (current !== requestId) {
      return
    }
    track.value = null
    loadError.value = true
    handleApiError(error)
  } finally {
    if (current === requestId) {
      loading.value = false
    }
  }
}

const listen = (): void => {
  if (!track.value) {
    return
  }
  void musicPlayer.toggleTrack(track.value, [track.value])
}

const rateTrack = async (value: number): Promise<void> => {
  if (!track.value) {
    return
  }

  const previous = track.value.rate ?? 0
  track.value.rate = value

  try {
    const response = await api.post(`v1/music/tracks/${track.value.id}/rate`, { rate: value })
    musicPlayer.setTrackRate(track.value.id, value)
    handleApiSuccess(response.data)
  } catch (error) {
    track.value.rate = previous
    musicPlayer.setTrackRate(track.value.id, previous)
    handleApiError(error)
  }
}

const requestClose = (): void => {
  closing.value = true
  open.value = false
}

const onHide = (): void => {
  if (!closing.value) {
    return
  }

  const previous = window.history.state?.back
  const previousUrl = typeof previous === 'string' ? previous : ''
  const sameTrack = previousUrl.includes(`/music/tracks/${props.id}`)

  if (previousUrl.startsWith('/') && !sameTrack) {
    router.back()
    return
  }

  void router.replace({ name: 'music-tracks' })
}

function formatPlays(count: number): string {
  const abs = Math.abs(count) % 100
  const last = abs % 10
  if (abs > 10 && abs < 20) {
    return `${count} прослушиваний`
  }
  if (last === 1) {
    return `${count} прослушивание`
  }
  if (last >= 2 && last <= 4) {
    return `${count} прослушивания`
  }
  return `${count} прослушиваний`
}

watch(() => props.id, (id) => {
  if (id) {
    void load(id)
  }
}, { immediate: true })
</script>

<style lang="scss" scoped>
.track-sheet {
  position: relative;
  display: flex;
  flex-direction: column;
  width: min(420px, 100vw);
  height: 100%;
  max-height: 100vh;
  overflow: hidden;
  border-radius: 0;
  background: #fff;

  &__close {
    position: absolute;
    top: 12px;
    right: 12px;
    z-index: 2;
    background: rgba(255, 255, 255, 0.92);
  }

  &__cover {
    flex: 0 0 auto;
    position: relative;
    z-index: 0;
    background: #f3f3f3;

    :deep(.q-img) {
      display: block;
      width: 100%;
    }
  }

  &__cover-fallback {
    display: flex;
    align-items: center;
    justify-content: center;
    aspect-ratio: 1;
    position: relative;
  }

  &__cover-overlay {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px;
    background: linear-gradient(to top, rgba(0, 0, 0, 0.68), rgba(0, 0, 0, 0.28), rgba(0, 0, 0, 0));
  }

  &__cover-overlay--fallback {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
  }

  &__rating-wrap {
    padding: 4px 8px;
    border-radius: 999px;
    background: rgba(0, 0, 0, 0.42);
  }

  &__body {
    display: flex;
    flex-direction: column;
    gap: 16px;
    flex: 1 1 auto;
    position: relative;
    z-index: 1;
    background: #fff;
    padding: 20px 20px 28px;
    overflow: auto;
  }

  &__title {
    margin: 0;
    font-size: 1.6rem;
    line-height: 1.2;
    font-weight: 700;
  }

  &__credits {
    margin-top: 0;
    color: #777;
  }

  &__duration {
    font-weight: 500;
    color: #777;
    font-size: 0.95rem;
  }

  &__meta {
    display: flex;
    flex-direction: column;
    gap: 12px;
  }

  &__row {
    display: flex;
    flex-direction: column;
    gap: 2px;
  }

  &__label {
    font-size: 0.75rem;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: #888;
  }

  &__value {
    font-size: 1rem;
    line-height: 1.4;

    a {
      color: inherit;
      text-decoration: none;

      &:hover {
        text-decoration: underline;
      }
    }
  }

  &__tags {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
  }

  &__state {
    padding: 72px 20px 28px;
  }
}
</style>
