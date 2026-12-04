<template>
  <div
    class="movies-shell"
    :class="{
      'movies-shell--with-sidebar': hasSidebar,
      'movies-shell--wide': wide
    }"
  >
    <div v-if="hasSidebar" class="movies-shell__sidebar">
      <slot name="sidebar" />
    </div>
    <div class="movies-shell__content">
      <slot />
    </div>
  </div>
</template>

<script lang="ts" setup>
import { computed, useSlots } from 'vue'

defineProps<{
  wide?: boolean
}>()

const slots = useSlots()
const hasSidebar = computed(() => Boolean(slots.sidebar))
</script>

<style lang="scss" scoped>
.movies-shell {
  &--with-sidebar {
    display: grid;
    grid-template-columns: minmax(220px, 260px) minmax(0, 1fr);
    gap: 1.5rem;
    align-items: start;
  }

  &--with-sidebar.movies-shell--wide {
    grid-template-columns: minmax(280px, 320px) minmax(0, 1fr);
  }

  &__sidebar {
    position: sticky;
    top: 12px;
    max-height: calc(100vh - 120px);
    overflow: auto;
    overscroll-behavior: contain;
  }
}

@media (max-width: 960px) {
  .movies-shell {
    &--with-sidebar,
    &--with-sidebar.movies-shell--wide {
      grid-template-columns: 1fr;
    }

    &__sidebar {
      position: static;
      max-height: none;
      overflow: visible;
    }
  }
}
</style>
