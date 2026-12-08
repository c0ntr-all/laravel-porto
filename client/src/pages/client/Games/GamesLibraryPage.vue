<template>
  <header class="games-library__head">
    <div>
      <h1 class="games-library__title">Библиотека</h1>
      <p v-if="!libraryStore.isLoading || sortedGames.length" class="games-library__total">
        {{ totalLabel }}
      </p>
      <p v-else class="games-library__total games-library__total--muted">
        Загрузка библиотеки…
      </p>
    </div>

    <q-btn-toggle
      v-model="viewMode"
      unelevated
      dense
      toggle-color="primary"
      color="grey-2"
      text-color="primary"
      :options="viewModeOptions"
    >
      <template #tile>
        <q-icon name="grid_view" size="sm" />
        <q-tooltip>Блоки</q-tooltip>
      </template>
      <template #list>
        <q-icon name="view_agenda" size="sm" />
        <q-tooltip>Список</q-tooltip>
      </template>
    </q-btn-toggle>
  </header>

  <div
    v-if="libraryStore.isLoading && !sortedGames.length"
    :class="isList ? 'games-list' : 'games-grid'"
  >
    <q-skeleton
      v-for="item in 8"
      :key="item"
      class="games-skeleton"
      :class="{ 'games-skeleton--row': isList }"
      square
    />
  </div>

  <template v-else-if="sortedGames.length">
    <div v-if="!isList" class="games-grid">
      <GameCard
        v-for="item in sortedGames"
        :key="item.id"
        :game="item"
        :can-sync="canSync(item)"
        :syncing="libraryStore.syncingGameId === item.id"
        @sync="libraryStore.syncAchievements(item.id)"
      />
    </div>
    <div v-else class="games-list">
      <GameCardRow
        v-for="item in sortedGames"
        :key="item.id"
        :game="item"
        :can-sync="canSync(item)"
        :syncing="libraryStore.syncingGameId === item.id"
        @sync="libraryStore.syncAchievements(item.id)"
      />
    </div>
  </template>

  <q-card v-else class="q-mb-md" flat>
    <AppNoResultsPlug
      title="Библиотека пуста"
      body="Добавьте игру со страницы игры."
    />
  </q-card>
</template>

<script lang="ts" setup>
import { computed, onMounted } from 'vue'
import { useGameLibraryStore } from 'src/stores/modules/gameLibraryStore'
import { useSteamProfileStore } from 'src/stores/modules/steamProfileStore'
import { IGame } from 'src/types/Game'
import { GamesViewModeEnum } from 'src/enums/Game/GamesViewModeEnum'
import { useGamesViewMode } from 'src/composables/client/Games/useGamesViewMode'
import { compareGameNames, formatGamesCount } from 'src/utils/game'
import GameCard from 'src/components/client/Games/GameCard.vue'
import GameCardRow from 'src/components/client/Games/GameCardRow.vue'
import AppNoResultsPlug from 'src/components/default/AppNoResultsPlug.vue'

const libraryStore = useGameLibraryStore()
const steamProfileStore = useSteamProfileStore()
const { viewMode } = useGamesViewMode()

const viewModeOptions = [
  { value: GamesViewModeEnum.TILE, slot: 'tile' },
  { value: GamesViewModeEnum.LIST, slot: 'list' }
]

const isList = computed(() => viewMode.value === GamesViewModeEnum.LIST)

const sortedGames = computed(() => (
  [...libraryStore.games].sort(compareGameNames)
))

const totalLabel = computed(() => (
  `${formatGamesCount(sortedGames.value.length)} в библиотеке`
))

function canSync(game: IGame): boolean {
  return steamProfileStore.hasSteamId && game.steam_id != null && game.steam_id > 0
}

onMounted(() => {
  void libraryStore.getLibrary()

  if (!steamProfileStore.loaded) {
    void steamProfileStore.load()
  }
})
</script>

<style lang="scss" scoped>
.games-library {
  &__head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 1.25rem;
  }

  &__title {
    margin: 0 0 4px;
    font-size: 2rem;
    line-height: 1.2;
    font-weight: 700;
    color: #282f53;
  }

  &__total {
    margin: 0;
    color: #777a8f;
    font-size: 15px;
    line-height: 1.4;

    &--muted {
      opacity: 0.75;
    }
  }
}

.games-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap: 1.5rem 1.25rem;
}

.games-list {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.games-skeleton {
  aspect-ratio: 460 / 215;
  border-radius: 16px;

  &--row {
    aspect-ratio: auto;
    height: 92px;
  }
}
</style>
