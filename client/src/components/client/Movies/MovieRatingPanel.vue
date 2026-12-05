<template>
  <div class="movie-rating">
    <div
      v-if="scoreLabel"
      class="movie-rating__score"
      :class="`movie-rating__score--${scoreTone}`"
    >
      {{ scoreLabel }}
    </div>

    <div v-if="scoreLabel" class="movie-rating__source">Кинопоиск</div>

    <div v-if="showScale" class="movie-rating__prompt">Оцените фильм</div>
    <div
      v-if="showScale"
      class="movie-rating__scale"
      @mouseleave="hovered = null"
    >
      <button
        v-for="value in scale"
        :key="value"
        type="button"
        class="movie-rating__value"
        :class="valueClass(value)"
        :disabled="saving"
        :aria-pressed="userRating === value"
        @mouseenter="hovered = value"
        @focus="hovered = value"
        @blur="hovered = null"
        @click="onPick(value)"
      >
        {{ value }}
      </button>
    </div>

    <div v-else class="movie-rating__saved">
      <button
        type="button"
        class="movie-rating__change"
        :disabled="saving"
        aria-haspopup="menu"
      >
        Изменить оценку
        <q-menu
          auto-close
          anchor="bottom left"
          self="top left"
        >
          <q-list class="movie-rating__menu" dense>
            <q-item
              v-close-popup
              clickable
              @click="editing = true"
            >
              <q-item-section>Изменить оценку</q-item-section>
            </q-item>
            <q-item
              v-close-popup
              clickable
              :disable="saving"
              @click="emit('clear')"
            >
              <q-item-section>Удалить оценку</q-item-section>
            </q-item>
          </q-list>
        </q-menu>
      </button>

      <span class="movie-rating__mark">
        <q-icon name="star" size="16px" />
        {{ userRating }}
      </span>
    </div>
  </div>
</template>

<script lang="ts" setup>
import { computed, ref, watch } from 'vue'

const props = defineProps<{
  rating: number | null
  userRating: number | null
  saving?: boolean
}>()

const emit = defineEmits<{
  rate: [value: number]
  clear: []
}>()

const scale = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10]
const hovered = ref<number | null>(null)
const editing = ref(false)
const showScale = computed(() => props.userRating == null || editing.value)

watch(() => props.userRating, () => {
  editing.value = false
})

function onPick(value: number): void {
  if (props.saving) {
    return
  }

  editing.value = false
  emit('rate', value)
}

const scoreLabel = computed(() => (
  props.rating == null ? '' : props.rating.toFixed(1)
))
const scoreTone = computed(() => ratingTone(props.rating))

function ratingTone(value: number | null): 'low' | 'mid' | 'high' {
  const bucket = Math.floor(value ?? 0)

  if (bucket <= 3) {
    return 'low'
  }

  if (bucket <= 6) {
    return 'mid'
  }

  return 'high'
}

function valueClass(value: number): string[] {
  const classes: string[] = []
  const preview = hovered.value === value
  const selected = props.userRating === value

  if (!preview && !selected) {
    return classes
  }

  classes.push(`movie-rating__value--${ratingTone(value)}`)

  if (selected) {
    classes.push('movie-rating__value--selected')
  }

  return classes
}
</script>

<style lang="scss" scoped>
.movie-rating {
  margin-bottom: 1.5rem;

  &__score {
    margin-bottom: 4px;
    font-size: 42px;
    font-weight: 700;
    line-height: 1;

    &--low {
      color: #e53935;
    }

    &--mid {
      color: #9e9e9e;
    }

    &--high {
      color: #43a047;
    }
  }

  &__source {
    margin-bottom: 1.15rem;
    color: #777a8f;
    font-size: 12px;
    line-height: 1.2;
  }

  &__prompt {
    margin-bottom: 8px;
    color: #777a8f;
    font-size: 14px;
    line-height: 1.3;
  }

  &__saved {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 6px 6px 6px 12px;
    border-radius: 12px;
    background: rgba(40, 47, 83, 0.06);
  }

  &__change {
    padding: 6px 0;
    border: 0;
    background: transparent;
    color: #282f53;
    font: inherit;
    font-size: 14px;
    font-weight: 500;
    line-height: 1.2;
    cursor: pointer;

    &:disabled {
      cursor: default;
    }
  }

  &__mark {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 6px 10px;
    border-radius: 10px;
    background: rgba(40, 47, 83, 0.12);
    color: #282f53;
    font-size: 14px;
    font-weight: 700;
    line-height: 1;
  }

  &__menu {
    min-width: 180px;
  }

  &__scale {
    display: flex;
    justify-content: space-between;
    gap: 2px;
  }

  &__value {
    flex: 1 1 0;
    min-width: 0;
    padding: 2px 0;
    border: 0;
    border-radius: 6px;
    background: transparent;
    color: #282f53;
    font: inherit;
    font-size: 16px;
    font-weight: 600;
    line-height: 1.2;
    cursor: pointer;
    transition: color 0.12s ease, background-color 0.12s ease;

    &:disabled {
      cursor: default;
    }

    &--selected {
      font-weight: 700;
    }

    &--low {
      color: #e53935;
      background: rgba(229, 57, 53, 0.12);
    }

    &--mid {
      color: #757575;
      background: rgba(117, 117, 117, 0.16);
    }

    &--high {
      color: #43a047;
      background: rgba(67, 160, 71, 0.14);
    }
  }
}
</style>
