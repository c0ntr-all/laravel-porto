<template>
  <div class="track-page">
    <q-btn
      class="q-mb-md"
      flat
      no-caps
      color="primary"
      icon="arrow_back"
      label="Назад"
      @click="goBack"
    />

    <q-card v-if="loading" flat class="track-page__card">
      <q-card-section class="track-page__layout">
        <q-skeleton class="track-page__cover" square />
        <div class="track-page__info">
          <q-skeleton type="text" width="50%" />
          <q-skeleton type="text" width="30%" />
        </div>
      </q-card-section>
    </q-card>

    <q-card v-else-if="loadError" flat>
      <q-card-section class="text-grey-7">
        Не удалось открыть трек
      </q-card-section>
    </q-card>

    <q-card v-else-if="track" flat class="track-page__card">
      <q-card-section class="track-page__layout">
        <div class="track-page__cover">
          <q-img
            v-if="cover"
            :src="cover"
            :alt="track.name"
            ratio="1"
          />
          <div v-else class="track-page__cover-fallback">
            <q-icon name="music_note" size="72px" color="grey-5" />
          </div>
        </div>

        <div class="track-page__info">
          <h1 class="track-page__title">{{ track.name }}</h1>
          <div v-if="track.credits" class="track-page__credits">{{ track.credits }}</div>

          <div class="track-page__meta">
            <div>
              <div class="track-page__label">Исполнитель</div>
              <div class="track-page__value">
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
            <div>
              <div class="track-page__label">Альбом</div>
              <div class="track-page__value">
                <router-link
                  v-if="track.album"
                  :to="{ name: 'album', params: { id: track.album.id } }"
                >
                  {{ track.album.name }}
                </router-link>
                <span v-else>Не указан</span>
              </div>
            </div>
            <div>
              <div class="track-page__label">Прослушивания</div>
              <div class="track-page__value">{{ playsLabel }}</div>
            </div>
            <div v-if="track.duration">
              <div class="track-page__label">Длительность</div>
              <div class="track-page__value">{{ track.duration }}</div>
            </div>
          </div>

          <div v-if="track.tags?.length" class="track-page__tags">
            <q-chip
              v-for="tag in track.tags"
              :key="tag.id"
              outline
              dense
              color="primary"
              text-color="primary"
            >
              {{ tag.name }}
            </q-chip>
          </div>

          <div class="track-page__actions">
            <q-btn
              unelevated
              no-caps
              color="primary"
              :icon="isPlaying ? 'pause' : 'play_arrow'"
              :label="isPlaying ? 'Пауза' : 'Слушать'"
              @click="listen"
            />
            <q-rating
              :model-value="track.rate"
              :max="5"
              size="1.8em"
              color="amber"
              icon="star_border"
              icon-selected="star"
              @update:model-value="rateTrack"
            />
          </div>
        </div>
      </q-card-section>
    </q-card>
  </div>
</template>

<script lang="ts" setup>
import { computed, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useTrackDetails } from 'src/composables/client/Music/useTrackDetails'

const props = defineProps<{
  id: string
}>()

const router = useRouter()
const {

  track,
  loading,
  loadError,
  artists,
  cover,
  isPlaying,
  playsLabel,
  listen,
  rateTrack
} = useTrackDetails(computed(() => props.id || null))

const goBack = (): void => {
  const previous = window.history.state?.back
  if (typeof previous === 'string' && previous.startsWith('/')) {
    router.back()
    return
  }
  void router.replace({ name: 'music-tracks' })
}

watch(track, (value) => {
  if (value?.name) {
    document.title = value.name
  }
})
</script>

<style lang="scss" scoped>
.track-page {
  &__card {
    overflow: hidden;
  }

  &__layout {
    display: flex;
    gap: 28px;
    align-items: flex-start;
  }

  &__cover {
    flex: 0 0 280px;
    width: 280px;
    background: #f3f3f3;
    border-radius: 12px;
    overflow: hidden;
  }

  &__cover-fallback {
    display: flex;
    align-items: center;
    justify-content: center;
    aspect-ratio: 1;
  }

  &__info {
    flex: 1 1 auto;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 16px;
  }

  &__title {
    margin: 0;
    font-size: 2.4rem;
    line-height: 1.15;
    font-weight: 700;
  }

  &__credits {
    margin-top: -8px;
    color: #777;
  }

  &__meta {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 16px;
  }

  &__label {
    font-size: 0.75rem;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: #888;
  }

  &__value {
    margin-top: 2px;
    font-size: 1rem;

    a {
      color: inherit;
      text-decoration: none;

      &:hover {
        text-decoration: underline;
      }
    }
  }

  &__actions {
    display: flex;
    align-items: center;
    gap: 20px;
    margin-top: 8px;
  }
}

@media (max-width: 719px) {
  .track-page__layout {
    flex-direction: column;
  }

  .track-page__cover {
    flex-basis: auto;
    width: 100%;
    max-width: 320px;
  }

  .track-page__title {
    font-size: 1.8rem;
  }
}
</style>
