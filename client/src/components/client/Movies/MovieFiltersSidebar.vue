<template>
  <aside class="movie-filters-sidebar">
    <div class="movie-filters-sidebar__title">Фильтры</div>

    <div class="movie-filters-sidebar__fields">
      <q-input
        :model-value="search"
        outlined
        dense
        debounce="400"
        clearable
        hide-bottom-space
        placeholder="Поиск по названию"
        aria-label="Поиск по названию"
        @update:model-value="onSearch"
      >
        <template #prepend>
          <q-icon name="search" />
        </template>
      </q-input>

      <div class="movie-filters-sidebar__group">
        <div class="movie-filters-sidebar__label">Тип</div>
        <div class="movie-filters-sidebar__types" role="group" aria-label="Тип">
          <q-btn
            v-for="option in typeOptions"
            :key="String(option.value)"
            class="movie-filters-sidebar__type"
            unelevated
            no-caps
            dense
            type="button"
            :label="option.label"
            :color="type === option.value ? 'primary' : 'grey-2'"
            :text-color="type === option.value ? 'white' : 'primary'"
            :aria-pressed="type === option.value"
            @click="setType(option.value)"
          />
        </div>
      </div>

      <q-select
        :model-value="genres"
        label="Жанры"
        outlined
        dense
        multiple
        use-chips
        use-input
        input-debounce="0"
        emit-value
        map-options
        clearable
        options-dense
        hide-bottom-space
        :options="filteredGenreOptions"
        :loading="genresLoading"
        @filter="filterGenres"
        @update:model-value="onGenres"
      >
        <template #prepend>
          <q-icon name="category" />
        </template>
      </q-select>

      <q-select
        :model-value="years"
        label="Годы"
        outlined
        dense
        multiple
        use-chips
        use-input
        input-debounce="0"
        emit-value
        map-options
        clearable
        options-dense
        hide-bottom-space
        :options="filteredYearOptions"
        @filter="filterYears"
        @update:model-value="onYears"
      >
        <template #prepend>
          <q-icon name="calendar_month" />
        </template>
      </q-select>

      <q-select
        :model-value="sort"
        label="Сортировка"
        outlined
        dense
        emit-value
        map-options
        options-dense
        hide-bottom-space
        :options="sortOptions"
        @update:model-value="onSort"
      >
        <template #prepend>
          <q-icon name="sort" />
        </template>
      </q-select>

      <q-btn
        v-if="hasActiveFilters"
        class="movie-filters-sidebar__clear"
        flat
        no-caps
        color="primary"
        icon="filter_alt_off"
        label="Сбросить"
        type="button"
        @click="emit('clear')"
      />
    </div>
  </aside>
</template>

<script lang="ts" setup>
import { ref, watch } from 'vue'
import { MovieTypeEnum } from 'src/enums/Movie/MovieTypeEnum'

type FilterOption = {
  label: string
  value: string | number
}

type TypeOption = {
  label: string
  value: MovieTypeEnum | 'all'
}

const props = defineProps<{
  search: string
  type: MovieTypeEnum | 'all'
  genres: string[]
  years: number[]
  sort: string
  typeOptions: TypeOption[]
  genreOptions: FilterOption[]
  yearOptions: FilterOption[]
  sortOptions: FilterOption[]
  genresLoading: boolean
  hasActiveFilters: boolean
}>()

const emit = defineEmits<{
  'update:search': [value: string]
  'update:type': [value: MovieTypeEnum | 'all']
  'update:genres': [value: string[]]
  'update:years': [value: number[]]
  'update:sort': [value: string]
  apply: []
  clear: []
}>()

const filteredGenreOptions = ref<FilterOption[]>([])
const filteredYearOptions = ref<FilterOption[]>([])

watch(() => props.genreOptions, (options) => {
  filteredGenreOptions.value = options
}, { immediate: true })

watch(() => props.yearOptions, (options) => {
  filteredYearOptions.value = options
}, { immediate: true })

function onSearch(value: string | number | null): void {
  emit('update:search', value == null ? '' : String(value))
  emit('apply')
}

function setType(value: MovieTypeEnum | 'all'): void {
  if (value === props.type) {
    return
  }

  emit('update:type', value)
  emit('apply')
}

function onGenres(value: string[] | string | null): void {
  emit('update:genres', Array.isArray(value) ? value : [])
  emit('apply')
}

function onYears(value: number[] | number | null): void {
  emit('update:years', Array.isArray(value) ? value.map(Number) : [])
  emit('apply')
}

function onSort(value: string | number | null): void {
  emit('update:sort', value == null || value === '' ? props.sort : String(value))
  emit('apply')
}

function filterSelectOptions(
  needle: string,
  options: FilterOption[],
  update: (callback: () => void) => void,
  target: { value: FilterOption[] }
): void {
  update(() => {
    const query = needle.trim().toLowerCase()

    target.value = query
      ? options.filter(option => option.label.toLowerCase().includes(query))
      : options
  })
}

function filterGenres(val: string, update: (callback: () => void) => void): void {
  filterSelectOptions(val, props.genreOptions, update, filteredGenreOptions)
}

function filterYears(val: string, update: (callback: () => void) => void): void {
  filterSelectOptions(val, props.yearOptions, update, filteredYearOptions)
}
</script>

<style lang="scss" scoped>
.movie-filters-sidebar {
  padding: 16px;
  border-radius: 16px;
  background: #fff;
  border: 1px solid rgba(40, 47, 83, 0.08);
  box-shadow: 0 6px 16px rgba(40, 47, 83, 0.06);

  &__title {
    margin-bottom: 14px;
    font-size: 15px;
    font-weight: 700;
    color: #282f53;
  }

  &__fields {
    display: flex;
    flex-direction: column;
    gap: 14px;
  }

  &__group {
    display: flex;
    flex-direction: column;
    gap: 6px;
  }

  &__label {
    font-size: 12px;
    font-weight: 600;
    color: #777a8f;
  }

  &__types {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 6px;
  }

  &__type {
    width: 100%;
    min-height: 34px;
    border-radius: 10px;
  }

  &__clear {
    align-self: flex-start;
    margin-top: -4px;
  }
}
</style>
