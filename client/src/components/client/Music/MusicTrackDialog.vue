<template>
  <q-dialog
    v-model="isDialogOpen"
    position="right"
    full-height
    transition-show="slide-left"
    transition-hide="slide-right"
  >
    <q-card v-if="selectedTrackId" class="track-sheet column">
      <q-btn
        class="track-sheet__close"
        icon="close"
        flat
        round
        dense
        color="grey-8"
        aria-label="Закрыть"
        @click="closeTrack"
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
          />
          <div v-else class="track-sheet__cover-fallback">
            <q-icon name="music_note" size="64px" color="grey-5" />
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

          <div class="track-sheet__actions">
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
              size="1.6em"
              color="amber"
              icon="star_border"
              icon-selected="star"
              @update:model-value="rateTrack"
            />
          </div>

          <q-btn
            class="track-sheet__page"
            outline
            no-caps
            color="primary"
            icon-right="arrow_forward"
            label="Перейти на страницу трека"
            :to="{ name: 'music-track', params: { id: selectedTrackId } }"
          />
        </div>
      </template>
    </q-card>
  </q-dialog>
</template>

<script lang="ts" setup>
import { useTrackDialogRoute } from 'src/composables/client/Music/useTrackDialogRoute'
import { useTrackDetails } from 'src/composables/client/Music/useTrackDetails'

const { selectedTrackId, isDialogOpen, closeTrack } = useTrackDialogRoute()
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
} = useTrackDetails(selectedTrackId)
</script>

<style lang="scss" scoped>
.track-sheet {
  position: relative;
  display: flex;
  flex-direction: column;
  width: min(420px, 100vw);
  height: 100vh;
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
    height: 240px;
  }

  &__body {
    display: flex;
    flex: 1 1 auto;
    flex-direction: column;
    gap: 16px;
    position: relative;
    z-index: 1;
    background: #fff;
    padding: 20px 20px 28px;
    overflow: auto;
  }

  &__title {
    margin: 0;
    padding-right: 36px;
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

  &__actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
  }

  &__tags {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
  }

  &__page {
    margin-top: auto;
  }

  &__state {
    padding: 72px 20px 28px;
  }
}
</style>
