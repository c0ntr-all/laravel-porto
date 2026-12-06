<template>
  <section class="game-achievements">
    <h2 class="game-achievements__title">Доступные достижения</h2>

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

    <ul v-else-if="items.length" class="game-achievements__list">
      <li
        v-for="item in items"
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
          <p v-if="item.steam_hidden" class="game-achievements__hidden">Скрытое</p>
        </div>

        <div v-if="percent(item)" class="game-achievements__percent">
          {{ percent(item) }}
        </div>
      </li>
    </ul>

    <p v-else class="game-achievements__empty">
      Достижения из Steam ещё не импортированы.
    </p>
  </section>
</template>

<script lang="ts" setup>
import { computed, watch } from 'vue'
import { useGameAchievementStore } from 'src/stores/modules/gameAchievementStore'
import { IGameAchievement } from 'src/types/Game'
import { achievementUnlockPercent, formatAchievementPercent, steamAchievementIconUrl } from 'src/utils/game'

const props = defineProps<{
  gameId: string
  steamId: number | null
}>()

const achievementStore = useGameAchievementStore()

const isLoading = computed(() => (
  achievementStore.isLoading && achievementStore.activeGameId === props.gameId
))

const loadFailed = computed(() => (
  achievementStore.loadFailed && achievementStore.activeGameId === props.gameId
))

const items = computed(() => {
  if (achievementStore.loadedGameId !== props.gameId) {
    return []
  }

  return [...achievementStore.achievements].sort((left, right) => {
    const byPercent = achievementUnlockPercent(right.steam_player_percent_unlocked) -
      achievementUnlockPercent(left.steam_player_percent_unlocked)

    if (byPercent !== 0) {
      return byPercent
    }

    return left.steam_localized_name.localeCompare(right.steam_localized_name, 'ru', { sensitivity: 'base' })
  })
})

function iconUrl(item: IGameAchievement): string | null {
  return steamAchievementIconUrl(props.steamId, item.steam_icon_gray)
}

function percent(item: IGameAchievement): string {
  return formatAchievementPercent(item.steam_player_percent_unlocked)
}

watch(
  () => props.gameId,
  (gameId) => {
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
    align-items: flex-start;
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

  &__percent {
    flex: 0 0 auto;
    color: #282f53;
    font-size: 14px;
    font-weight: 600;
    line-height: 1.35;
  }

  &__empty {
    margin-top: 0;
  }
}

@media (max-width: 600px) {
  .game-achievements__item {
    flex-wrap: wrap;
  }

  .game-achievements__percent {
    width: 100%;
    padding-left: 80px;
  }
}
</style>
