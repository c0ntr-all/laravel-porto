<template>
  <div v-if="visible" class="library-progress" @click.prevent.stop>
    <p v-if="absent" class="library-progress__absent">Достижения отсутствуют</p>
    <template v-else-if="showBar">
      <div class="library-progress__label">
        Вы получили {{ unlocked }} из {{ total }} достижений
      </div>
      <q-linear-progress
        class="library-progress__bar"
        :value="ratio"
        color="primary"
        rounded
        size="8px"
      />
    </template>
    <q-btn
      v-if="canSync"
      class="library-progress__sync"
      flat
      round
      dense
      icon="sync"
      color="primary"
      aria-label="Подгрузить данные из Steam по игре"
      :loading="syncing"
      @click.prevent.stop="emit('sync')"
    />
  </div>
</template>

<script lang="ts" setup>
import { computed } from 'vue'
import { IGame } from 'src/types/Game'

const props = defineProps<{
  game: IGame
  canSync?: boolean
  syncing?: boolean
}>()

const emit = defineEmits<{
  sync: []
}>()

const unlocked = computed(() => props.game.achievements_unlocked ?? 0)
const total = computed(() => props.game.achievements_total ?? 0)
const absent = computed(() => props.game.achievements_synced === true && total.value === 0)
const showBar = computed(() => props.game.achievements_synced === true && total.value > 0)
const ratio = computed(() => (total.value > 0 ? unlocked.value / total.value : 0))
const visible = computed(() => absent.value || showBar.value || props.canSync)
</script>

<style lang="scss" scoped>
.library-progress {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  margin-top: 8px;

  &__label,
  &__absent {
    flex: 1 1 160px;
    margin: 0;
    font-size: 13px;
    line-height: 1.35;
  }

  &__label {
    color: #282f53;
  }

  &__absent {
    color: #9aa0b8;
  }

  &__bar {
    flex: 1 1 100%;
  }

  &__sync {
    margin-left: auto;
  }
}
</style>
