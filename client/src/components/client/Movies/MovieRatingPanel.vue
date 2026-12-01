<template>
  <div class="movie-rating">
    <div
      v-if="scoreLabel"
      class="movie-rating__score"
      :class="`movie-rating__score--${scoreTone}`"
    >
      {{ scoreLabel }}
    </div>

    <div class="movie-rating__prompt">Оцените фильм</div>
    <div class="movie-rating__scale" @mouseleave="hovered = null">
      <button
        v-for="value in scale"
        :key="value"
        type="button"
        class="movie-rating__value"
        :class="valueClass(value)"
        @mouseenter="hovered = value"
        @focus="hovered = value"
        @blur="hovered = null"
      >
        {{ value }}
      </button>
    </div>
  </div>
</template>

<script lang="ts" setup>
import { computed, ref } from 'vue'

const props = defineProps<{
  rating: number | null
}>()

const scale = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10]
const hovered = ref<number | null>(null)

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

function valueClass(value: number): string | undefined {
  if (hovered.value !== value) {
    return undefined
  }

  return `movie-rating__value--${ratingTone(value)}`
}
</script>

<style lang="scss" scoped>
.movie-rating {
  margin-bottom: 1.5rem;

  &__score {
    margin-bottom: 1.15rem;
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

  &__prompt {
    margin-bottom: 8px;
    color: #777a8f;
    font-size: 14px;
    line-height: 1.3;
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
