<template>
  <div class="history-page">
    <div class="history-summary">
      <article class="history-summary__card">
        <div class="history-summary__label">Total scrobbles</div>
        <div class="history-summary__value">{{ totalLabel }}</div>
      </article>
      <article class="history-summary__card">
        <div class="history-summary__label">Scrobbles per day</div>
        <div class="history-summary__value">{{ perDayLabel }}</div>
      </article>
    </div>

    <div class="history-page__body">
      <div class="history-page__main">
        <MusicTracksListSkeleton v-if="historyStore.isLoading" />

        <q-card v-else class="q-mb-md" flat>
          <q-card-section v-if="historyGroups.length" class="q-pa-lg">
            <div class="history-list">
              <section
                v-for="group in historyGroups"
                :key="group.day || 'unknown'"
                class="history-day"
              >
                <header class="history-day__header">
                  <h3 class="history-day__title">{{ group.label }}</h3>
                  <span class="history-day__count">
                    {{ group.items.length }}
                    {{ group.items.length === 1 ? 'play' : 'plays' }}
                  </span>
                </header>

                <div class="history-day__items q-gutter-xs">
                  <div
                    v-for="item in group.items"
                    :key="item.id"
                    class="history-row"
                  >
                    <time class="history-row__time" :datetime="item.created_at || undefined">
                      {{ formatHistoryTime(item.created_at) || '—' }}
                    </time>
                    <div class="history-row__track">
                      <MusicTrackCard
                        v-if="item.track"
                        :track="item.track"
                        :actions="trackActions"
                        @play="playTrack(item.track)"
                      />
                    </div>
                  </div>
                </div>
              </section>
            </div>

            <div
              v-if="historyStore.page.lastPage > 1"
              class="history-pager"
            >
              <q-pagination
                :model-value="historyStore.page.currentPage"
                :max="historyStore.page.lastPage"
                :max-pages="7"
                :disable="historyStore.isPageLoading"
                direction-links
                boundary-links
                color="primary"
                @update:model-value="onPageChange"
              />
            </div>
          </q-card-section>

          <AppNoResultsPlug
            v-else
            title="No listening history yet"
            body="Played tracks will show up here"
          />
        </q-card>
      </div>

      <aside class="history-page__aside">
        <HorizontalBarChart
          title="Plays by year"
          :points="historyStore.stats.points"
        />
      </aside>
    </div>
  </div>
</template>

<script lang="ts" setup>
import { computed, onMounted } from 'vue'
import { useMusicHistoryStore } from 'src/stores/modules/musicHistoryStore'
import { useMusicPlayer } from 'src/stores/modules/musicPlayer'
import MusicTrackCard from 'src/components/client/Music/MusicTrackCard.vue'
import MusicTracksListSkeleton from 'src/components/client/Music/MusicTracksListSkeleton.vue'
import AppNoResultsPlug from 'src/components/default/AppNoResultsPlug.vue'
import HorizontalBarChart from 'src/components/charts/HorizontalBarChart.vue'
import { formatHistoryTime, groupHistoryByDay } from 'src/utils/musicHistory'
import { ITrack } from 'src/types'

const historyStore = useMusicHistoryStore()
const musicPlayer = useMusicPlayer()
const trackActions = ['addToPlaylist']

const historyItems = computed(() => (
  historyStore.items.filter((item): item is typeof item & { track: ITrack } => Boolean(item.track))
))

const historyGroups = computed(() => groupHistoryByDay(historyItems.value))

const totalLabel = computed(() => (
  new Intl.NumberFormat('ru-RU').format(historyStore.stats.total)
))

const perDayLabel = computed(() => {
  const value = historyStore.stats.perDay
  if (!Number.isFinite(value)) {
    return '0'
  }

  return new Intl.NumberFormat('ru-RU', {
    maximumFractionDigits: 2
  }).format(value)
})

const playTrack = (track: ITrack) => {
  musicPlayer.toggleTrack(track, historyItems.value.map(item => item.track))
}

const onPageChange = (page: number): void => {
  void historyStore.getHistory(page)
}

onMounted(() => {
  void historyStore.getHistory(1)
  void historyStore.getStats()
})
</script>

<style lang="scss" scoped>
.history-summary {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-bottom: 16px;

  &__card {
    min-width: 180px;
    padding: 16px 18px;
    border-radius: 12px;
    background: #fff;
  }

  &__label {
    color: #757575;
    font-size: 0.75rem;
    letter-spacing: 0.04em;
    text-transform: uppercase;
  }

  &__value {
    margin-top: 4px;
    font-size: 1.8rem;
    line-height: 1.1;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
  }
}

.history-page__body {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 340px;
  gap: 16px;
  align-items: start;
}

.history-list {
  max-width: 760px;
}

.history-pager {
  display: flex;
  justify-content: center;
  margin-top: 20px;
}

.history-day {
  & + & {
    margin-top: 28px;
  }

  &__header {
    display: flex;
    align-items: baseline;
    gap: 12px;
    margin-bottom: 14px;
    padding-bottom: 8px;
    border-bottom: 1px solid rgba(0, 0, 0, 0.08);
    position: sticky;
    top: 0;
    z-index: 1;
    background: #fff;
  }

  &__title {
    margin: 0;
    font-size: 1.05rem;
    font-weight: 600;
    letter-spacing: 0.01em;
  }

  &__count {
    color: #757575;
    font-size: 0.8rem;
  }
}

.history-row {
  display: grid;
  grid-template-columns: 52px minmax(0, 1fr);
  gap: 12px;
  align-items: start;

  &__time {
    margin-top: 18px;
    color: #757575;
    font-size: 0.8rem;
    font-variant-numeric: tabular-nums;
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    line-height: 1.2;
  }

  &__track {
    min-width: 0;
  }
}

@media (max-width: 1023px) {
  .history-page__body {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 599px) {
  .history-row {
    grid-template-columns: 44px minmax(0, 1fr);
    gap: 8px;
  }

  .history-row__time {
    margin-top: 14px;
    font-size: 0.75rem;
  }
}
</style>
