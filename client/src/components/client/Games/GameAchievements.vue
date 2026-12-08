<template>
  <section class="game-achievements">
    <h2 class="game-achievements__title">
      Доступные достижения
      <span v-if="sourceItems.length" class="game-achievements__count">
        (Выполнено {{ achievedCount }} из {{ sourceItems.length }})
      </span>
    </h2>

    <div v-if="sourceItems.length" class="game-achievements__tools">
      <q-input
        v-model="query"
        class="game-achievements__search"
        dense
        outlined
        clearable
        placeholder="Поиск по названию и описанию"
      >
        <template #prepend>
          <q-icon name="search" />
        </template>
      </q-input>

      <q-btn-toggle
        v-model="achievementFilter"
        class="game-achievements__toggle"
        no-caps
        unelevated
        toggle-color="primary"
        color="white"
        text-color="grey-8"
        :options="filterOptions"
      />

      <q-btn-toggle
        v-model="achievementSort"
        class="game-achievements__toggle"
        no-caps
        unelevated
        toggle-color="primary"
        color="white"
        text-color="grey-8"
        :options="sortOptions"
      />
    </div>

    <div v-if="isLoading" class="game-achievements__list">
      <q-skeleton
        v-for="item in 4"
        :key="item"
        class="game-achievements__skeleton"
      />
    </div>

    <p v-else-if="loadFailed" class="game-achievements__empty">
      Не удалось загрузить достижения.
    </p>

    <ul v-else-if="visibleItems.length" class="game-achievements__list">
      <li
        v-for="item in visibleItems"
        :key="item.id"
        class="game-achievements__item"
      >
        <div class="game-achievements__icon">
          <q-img
            v-if="iconUrl(item)"
            :src="iconUrl(item) || ''"
            :alt="item.steam_localized_name"
            fit="cover"
          >
            <template #error>
              <div class="game-achievements__icon-fallback">
                <q-icon name="emoji_events" size="22px" />
              </div>
            </template>
          </q-img>
          <div v-else class="game-achievements__icon-fallback">
            <q-icon name="emoji_events" size="22px" />
          </div>
        </div>

        <div class="game-achievements__body">
          <div class="game-achievements__name">{{ item.steam_localized_name }}</div>
          <p v-if="item.steam_localized_desc" class="game-achievements__desc">
            {{ item.steam_localized_desc }}
          </p>
          <div v-if="showProgress(item)" class="game-achievements__progress">
            <q-linear-progress
              :value="progressRatio(item)"
              color="primary"
              rounded
              size="8px"
            />
            <span>{{ progressLabel(item) }}</span>
          </div>
          <p v-if="item.steam_hidden" class="game-achievements__hidden">Скрытое</p>
        </div>

        <div class="game-achievements__side">
          <div v-if="percent(item)" class="game-achievements__percent">
            {{ percent(item) }}
          </div>
          <div v-if="item.achieved" class="game-achievements__received">
            Получено<span v-if="receivedAt(item)"> {{ receivedAt(item) }}</span>
          </div>
        </div>
      </li>
    </ul>

    <p v-else-if="sourceItems.length" class="game-achievements__empty">
      Ничего не найдено.
    </p>

    <p v-else class="game-achievements__empty">
      Достижения из Steam ещё не импортированы.
    </p>
  </section>
</template>

<script lang="ts" setup>
import { computed, ref, watch } from 'vue'
import { useGameAchievementStore } from 'src/stores/modules/gameAchievementStore'
import { IGameAchievement } from 'src/types/Game'
import { achievementUnlockPercent, formatAchievementPercent, formatGameAirDate, steamAchievementIconUrl } from 'src/utils/game'

const props = defineProps<{
  gameId: string
  steamId: number | null
}>()

const filterOptions = [
  { label: 'Все', value: 'all', icon: 'apps' },
  { label: 'Полученные', value: 'achieved', icon: 'emoji_events' },
  { label: 'Неполученные', value: 'locked', icon: 'lock' }
]

const sortOptions = [
  { label: 'Глобальная статистика', value: 'global', icon: 'public' },
  { label: 'Дата получения', value: 'date', icon: 'event' }
]

const achievementStore = useGameAchievementStore()
const query = ref('')
const achievementFilter = ref('all')
const achievementSort = ref('global')

const isLoading = computed(() => (
  achievementStore.isLoading && achievementStore.activeGameId === props.gameId
))

const loadFailed = computed(() => (
  achievementStore.loadFailed && achievementStore.activeGameId === props.gameId
))

const sourceItems = computed(() => {
  if (achievementStore.loadedGameId !== props.gameId) {
    return []
  }

  return achievementStore.achievements
})

const achievedCount = computed(() => sourceItems.value.filter(item => item.achieved).length)

const visibleItems = computed(() => {
  const needle = query.value.trim().toLocaleLowerCase('ru')
  let items = [...sourceItems.value]

  if (achievementFilter.value === 'achieved') {
    items = items.filter(item => item.achieved)
  } else if (achievementFilter.value === 'locked') {
    items = items.filter(item => !item.achieved)
  }

  if (needle) {
    items = items.filter(item => {
      const name = item.steam_localized_name.toLocaleLowerCase('ru')
      const description = (item.steam_localized_desc ?? '').toLocaleLowerCase('ru')

      return name.includes(needle) || description.includes(needle)
    })
  }

  items.sort(achievementSort.value === 'date' ? byUnlockDate : byGlobalPercent)

  return items
})

function byGlobalPercent(left: IGameAchievement, right: IGameAchievement): number {
  const byPercent = achievementUnlockPercent(right.steam_player_percent_unlocked) -
    achievementUnlockPercent(left.steam_player_percent_unlocked)

  if (byPercent !== 0) {
    return byPercent
  }

  return left.steam_localized_name.localeCompare(right.steam_localized_name, 'ru', { sensitivity: 'base' })
}

function byUnlockDate(left: IGameAchievement, right: IGameAchievement): number {
  const leftTime = unlockStamp(left)
  const rightTime = unlockStamp(right)

  if (leftTime !== rightTime) {
    if (leftTime === null) {
      return 1
    }

    if (rightTime === null) {
      return -1
    }

    return rightTime - leftTime
  }

  return left.steam_localized_name.localeCompare(right.steam_localized_name, 'ru', { sensitivity: 'base' })
}

function unlockStamp(item: IGameAchievement): number | null {
  if (!item.achieved || !item.unlock_time) {
    return null
  }

  const parsed = Date.parse(item.unlock_time.replace(' ', 'T'))

  return Number.isNaN(parsed) ? null : parsed
}

function iconUrl(item: IGameAchievement): string | null {
  const file = item.achieved
    ? (item.steam_icon || item.steam_icon_gray)
    : item.steam_icon_gray

  return steamAchievementIconUrl(props.steamId, file)
}

function percent(item: IGameAchievement): string {
  return formatAchievementPercent(item.steam_player_percent_unlocked)
}

function receivedAt(item: IGameAchievement): string {
  return formatGameAirDate(item.unlock_time)
}

function showProgress(item: IGameAchievement): boolean {
  const max = item.steam_max_progress_int
  const min = item.steam_min_progress_int ?? 0

  return item.progress_known && max !== null && max > min
}

function progressCurrent(item: IGameAchievement): number {
  const max = item.steam_max_progress_int ?? 0
  const min = item.steam_min_progress_int ?? 0

  if (item.achieved) {
    return max
  }

  const value = item.stat_value ?? min

  return Math.min(max, Math.max(min, value))
}

function progressRatio(item: IGameAchievement): number {
  const max = item.steam_max_progress_int ?? 0
  const min = item.steam_min_progress_int ?? 0
  const span = max - min

  if (span <= 0) {
    return 0
  }

  return (progressCurrent(item) - min) / span
}

function progressLabel(item: IGameAchievement): string {
  const max = item.steam_max_progress_int ?? 0

  return `${progressCurrent(item)} из ${max}`
}

watch(
  () => props.gameId,
  (gameId) => {
    query.value = ''
    achievementFilter.value = 'all'
    achievementSort.value = 'global'
    void achievementStore.getAchievements(gameId)
  },
  { immediate: true }
)
</script>

<style lang="scss" scoped>
.game-achievements {
  margin-top: 2.5rem;

  &__title {
    margin: 0 0 1rem;
    font-size: 1.35rem;
    line-height: 1.3;
    font-weight: 700;
    color: #282f53;
  }

  &__count {
    font-size: 1rem;
    font-weight: 600;
    color: #777a8f;
  }

  &__tools {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
    margin-bottom: 1rem;
  }

  &__search {
    flex: 1 1 240px;
    min-width: 200px;
    background: #fff;
  }

  &__toggle {
    border: 1px solid rgba(40, 47, 83, 0.12);
    border-radius: 8px;
  }

  &__list {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    margin: 0;
    padding: 0;
    list-style: none;
  }

  &__skeleton {
    height: 84px;
    border-radius: 16px;
  }

  &__item {
    display: flex;
    align-items: stretch;
    gap: 1rem;
    padding: 12px;
    border-radius: 16px;
    background: #fff;
    border: 1px solid rgba(40, 47, 83, 0.08);
    box-shadow: 0 6px 16px rgba(40, 47, 83, 0.06);
  }

  &__icon {
    flex: 0 0 64px;
    width: 64px;
    height: 64px;
    overflow: hidden;
    border-radius: 8px;
    background: #ececf4;

    :deep(.q-img) {
      width: 64px;
      height: 64px;
    }
  }

  &__icon-fallback {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
    color: #9aa0b8;
  }

  &__body {
    min-width: 0;
    flex: 1;
  }

  &__name {
    font-size: 16px;
    font-weight: 600;
    line-height: 1.35;
    color: #282f53;
  }

  &__desc,
  &__hidden,
  &__empty {
    margin: 4px 0 0;
    color: #777a8f;
    font-size: 14px;
    line-height: 1.45;
  }

  &__progress {
    display: grid;
    grid-template-columns: minmax(0, 220px) auto;
    align-items: center;
    gap: 10px;
    margin-top: 8px;
    color: #282f53;
    font-size: 13px;
    font-weight: 600;
  }

  &__side {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    justify-content: space-between;
    gap: 8px;
    margin-left: auto;
    text-align: right;
  }

  &__percent {
    color: #282f53;
    font-size: 14px;
    font-weight: 600;
    line-height: 1.35;
  }

  &__received {
    color: #5c6b8a;
    font-size: 13px;
    font-weight: 600;
    line-height: 1.35;
    white-space: nowrap;
  }

  &__empty {
    margin-top: 0;
  }
}

@media (max-width: 600px) {
  .game-achievements__item {
    flex-wrap: wrap;
  }

  .game-achievements__side {
    width: 100%;
    flex-direction: row;
    justify-content: space-between;
    padding-left: 80px;
  }

  .game-achievements__progress {
    grid-template-columns: minmax(0, 1fr) auto;
  }

  .game-achievements__received {
    white-space: normal;
  }
}
</style>
