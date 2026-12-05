<template>
  <div class="history-page">
    <q-tabs
      :model-value="tab"
      class="history-tabs"
      active-color="primary"
      indicator-color="primary"
      align="left"
      no-caps
      dense
      @update:model-value="openTab"
    >
      <q-tab name="scrobbles" label="Scrobbles" />
      <q-tab name="artists" label="Artists" />
      <q-tab name="albums" label="Albums" />
      <q-tab name="tracks" label="Tracks" />
    </q-tabs>

    <div class="history-summary">
      <template v-if="tab === 'scrobbles'">
        <article class="history-summary__card">
          <div class="history-summary__label">Total scrobbles</div>
          <div class="history-summary__value">{{ totalLabel }}</div>
        </article>
        <article class="history-summary__card">
          <div class="history-summary__label">Scrobbles per day</div>
          <div class="history-summary__value">{{ perDayLabel }}</div>
        </article>
      </template>
      <article v-else class="history-summary__card">
        <div class="history-summary__label">{{ catalogCard.label }}</div>
        <div class="history-summary__value">{{ catalogCard.value }}</div>
      </article>
    </div>

    <div class="history-page__body">
      <div v-if="tab === 'scrobbles'" class="history-page__main">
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

            <HistoryPager
              :page="historyStore.page.currentPage"
              :last-page="historyStore.page.lastPage"
              :total="historyStore.page.total"
              :disable="historyStore.isPageLoading"
              @update:page="onPageChange"
            />
          </q-card-section>

          <AppNoResultsPlug
            v-else
            title="No listening history yet"
            body="Played tracks will show up here"
          />
        </q-card>
      </div>

      <div v-else-if="tab === 'artists'" class="history-page__main">
        <MusicTracksListSkeleton v-if="historyStore.artists.isLoading && !historyStore.artists.items.length" />
        <q-card v-else class="q-mb-md" flat>
          <q-card-section v-if="historyStore.artists.items.length" class="q-pa-lg">
            <div class="history-catalog">
              <HistoryArtistRow
                v-for="artist in historyStore.artists.items"
                :key="artist.id"
                :artist="artist"
                :max="artistMax"
              />
            </div>
            <HistoryPager
              :page="historyStore.artists.page.currentPage"
              :last-page="historyStore.artists.page.lastPage"
              :total="historyStore.artists.page.total"
              :disable="historyStore.artists.isLoading"
              @update:page="onPageChange"
            />
          </q-card-section>
          <AppNoResultsPlug
            v-else
            title="No artists scrobbled yet"
            body="Artists appear after at least one of their tracks is played"
          />
        </q-card>
      </div>

      <div v-else-if="tab === 'albums'" class="history-page__main">
        <MusicTracksListSkeleton v-if="historyStore.albums.isLoading && !historyStore.albums.items.length" />
        <q-card v-else class="q-mb-md" flat>
          <q-card-section v-if="historyStore.albums.items.length" class="q-pa-lg">
            <div class="history-catalog">
              <HistoryAlbumRow
                v-for="album in historyStore.albums.items"
                :key="album.id"
                :album="album"
                :max="albumMax"
              />
            </div>
            <HistoryPager
              :page="historyStore.albums.page.currentPage"
              :last-page="historyStore.albums.page.lastPage"
              :total="historyStore.albums.page.total"
              :disable="historyStore.albums.isLoading"
              @update:page="onPageChange"
            />
          </q-card-section>
          <AppNoResultsPlug
            v-else
            title="No albums scrobbled yet"
            body="Albums appear after at least one of their tracks is played"
          />
        </q-card>
      </div>

      <div v-else class="history-page__main">
        <MusicTracksListSkeleton v-if="historyStore.tracks.isLoading && !historyStore.tracks.items.length" />
        <q-card v-else class="q-mb-md" flat>
          <q-card-section v-if="historyStore.tracks.items.length" class="q-pa-lg">
            <div class="history-catalog">
              <HistoryRankRow
                v-for="track in historyStore.tracks.items"
                :key="track.id"
                :count="track.plays_count ?? 0"
                :max="trackMax"
              >
                <MusicTrackCard
                  :track="track"
                  :actions="trackActions"
                  @play="playTrack(track)"
                />
              </HistoryRankRow>
            </div>
            <HistoryPager
              :page="historyStore.tracks.page.currentPage"
              :last-page="historyStore.tracks.page.lastPage"
              :total="historyStore.tracks.page.total"
              :disable="historyStore.tracks.isLoading"
              @update:page="onPageChange"
            />
          </q-card-section>
          <AppNoResultsPlug
            v-else
            title="No tracks scrobbled yet"
            body="Played tracks will show up here"
          />
        </q-card>
      </div>

      <aside class="history-page__aside">
        <HorizontalBarChart
          title="Date Range"
          :points="chartPoints"
        >
          <template #actions>
            <HistoryChartRangeButton :range="chartRange" @apply="onChartRange" />
          </template>
        </HorizontalBarChart>
      </aside>
    </div>
  </div>
</template>

<script lang="ts" setup>
import { computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useMusicHistoryStore } from 'src/stores/modules/musicHistoryStore'
import { useMusicPlayer } from 'src/stores/modules/musicPlayer'
import MusicTrackCard from 'src/components/client/Music/MusicTrackCard.vue'
import HistoryRankRow from 'src/components/client/Music/HistoryRankRow.vue'
import HistoryPager from 'src/components/client/Music/HistoryPager.vue'
import HistoryArtistRow from 'src/components/client/Music/HistoryArtistRow.vue'
import HistoryAlbumRow from 'src/components/client/Music/HistoryAlbumRow.vue'
import MusicTracksListSkeleton from 'src/components/client/Music/MusicTracksListSkeleton.vue'
import AppNoResultsPlug from 'src/components/default/AppNoResultsPlug.vue'
import HorizontalBarChart from 'src/components/charts/HorizontalBarChart.vue'
import HistoryChartRangeButton from 'src/components/client/Music/HistoryChartRangeButton.vue'
import { HistoryChartRange, historyRangeFromQuery, historyRangeSearch } from 'src/components/client/Music/historyChartRange'
import { formatHistoryTime, groupHistoryByDay } from 'src/utils/musicHistory'
import { ITrack } from 'src/types'

type HistoryTab = 'scrobbles' | 'artists' | 'albums' | 'tracks'

const historyStore = useMusicHistoryStore()
const musicPlayer = useMusicPlayer()
const route = useRoute()
const router = useRouter()
const trackActions = ['addToPlaylist']

const tab = computed<HistoryTab>(() => {
  const section = Array.isArray(route.params.section) ? route.params.section[0] : route.params.section
  if (section === 'artists' || section === 'albums' || section === 'tracks') {
    return section
  }

  return 'scrobbles'
})

const openTab = (value: HistoryTab): void => {
  if (value === tab.value) {
    return
  }

  void router.push({
    path: value === 'scrobbles' ? '/music/history' : `/music/history/${value}`,
    query: route.query
  })
}

const maxCount = (values: number[]): number => values.reduce((max, value) => Math.max(max, value), 0)

const formatCount = (value: number): string => (
  new Intl.NumberFormat('ru-RU').format(value)
)

const historyItems = computed(() => (
  historyStore.items.filter((item): item is typeof item & { track: ITrack } => Boolean(item.track))
))

const historyGroups = computed(() => groupHistoryByDay(historyItems.value))

const artistMax = computed(() => maxCount(
  historyStore.artists.items.map(artist => artist.plays_count ?? 0)
))
const albumMax = computed(() => maxCount(
  historyStore.albums.items.map(album => album.plays_count ?? 0)
))
const trackMax = computed(() => maxCount(
  historyStore.tracks.items.map(track => track.plays_count ?? 0)
))

const totalLabel = computed(() => formatCount(historyStore.stats.total))

const catalogCard = computed(() => {
  if (tab.value === 'artists') {
    return { label: 'Artists Scrobbled', value: formatCount(historyStore.stats.artistsTotal) }
  }
  if (tab.value === 'albums') {
    return { label: 'Albums Scrobbled', value: formatCount(historyStore.stats.albumsTotal) }
  }

  return { label: 'Tracks Scrobbled', value: formatCount(historyStore.stats.tracksTotal) }
})

const chartRange = computed(() => historyRangeFromQuery(route.query))

const chartPoints = computed(() => {
  if (tab.value === 'artists') return historyStore.stats.artistPoints
  if (tab.value === 'albums') return historyStore.stats.albumPoints
  if (tab.value === 'tracks') return historyStore.stats.trackPoints
  return historyStore.stats.points
})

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
  const queue = tab.value === 'tracks'
    ? historyStore.tracks.items
    : historyItems.value.map(item => item.track)
  musicPlayer.toggleTrack(track, queue)
}

const onChartRange = (range: HistoryChartRange): void => {
  const nextQuery = { ...route.query }
  delete nextQuery.range
  delete nextQuery.from
  delete nextQuery.to
  Object.assign(nextQuery, historyRangeSearch(range))
  void router.replace({ query: nextQuery })
}

const onPageChange = (page: number): void => {
  if (tab.value === 'artists') {
    void historyStore.artists.get(page)
    return
  }
  if (tab.value === 'albums') {
    void historyStore.albums.get(page)
    return
  }
  if (tab.value === 'tracks') {
    void historyStore.tracks.get(page)
    return
  }
  void historyStore.getHistory(page)
}

watch(tab, (value) => {
  if (value === 'artists' && !historyStore.artists.loaded) {
    void historyStore.artists.get(1)
  }
  if (value === 'albums' && !historyStore.albums.loaded) {
    void historyStore.albums.get(1)
  }
  if (value === 'tracks' && !historyStore.tracks.loaded) {
    void historyStore.tracks.get(1)
  }
}, { immediate: true })

watch(() => `${chartRange.value.preset}:${chartRange.value.from}:${chartRange.value.to}`, () => {
  const range = chartRange.value
  void historyStore.getStats(range.from && range.to ? { from: range.from, to: range.to } : undefined)
}, { immediate: true })

onMounted(() => {
  void historyStore.getHistory(1)
})
</script>

<style lang="scss" scoped>
.history-tabs {
  margin-bottom: 16px;
}

.history-catalog {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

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
  width: 100%;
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
