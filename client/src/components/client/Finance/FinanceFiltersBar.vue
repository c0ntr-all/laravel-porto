<template>
  <section class="finance-filters">
    <div class="finance-filters__head">
      <q-btn-toggle
        :model-value="direction"
        no-caps
        unelevated
        toggle-color="primary"
        color="white"
        text-color="primary"
        :options="directionOptions"
        @update:model-value="setDirection"
      />
      <q-space />
      <q-btn
        flat
        no-caps
        color="primary"
        icon="filter_alt_off"
        label="Сбросить все фильтры"
        :disable="!canReset"
        @click="reset"
      />
    </div>

    <div class="finance-filters__grid">
      <q-select
        :model-value="filters.correspondentIds"
        :options="correspondentOptions"
        option-value="id"
        option-label="name"
        emit-value
        map-options
        multiple
        use-chips
        use-input
        input-debounce="0"
        outlined
        dense
        clearable
        label="Корреспонденты"
        @filter="filterCorrespondents"
        @update:model-value="setCorrespondents"
      />
      <q-select
        :model-value="filters.operationTypeIds"
        :options="operationTypeOptions"
        option-value="id"
        option-label="name"
        emit-value
        map-options
        multiple
        use-chips
        use-input
        input-debounce="0"
        outlined
        dense
        clearable
        label="Типы операций"
        @filter="filterOperationTypes"
        @update:model-value="setOperationTypes"
      />
      <q-select
        :model-value="filters.spendingCategoryIds"
        :options="spendingCategoryOptions"
        option-value="id"
        option-label="name"
        emit-value
        map-options
        multiple
        use-chips
        use-input
        input-debounce="0"
        outlined
        dense
        clearable
        label="Виды трат"
        @filter="filterSpendingCategories"
        @update:model-value="setSpendingCategories"
      >
        <template #option="scope">
          <q-item v-bind="scope.itemProps">
            <q-item-section avatar>
              <q-icon :name="scope.opt.icon" color="primary" />
            </q-item-section>
            <q-item-section>{{ scope.opt.name }}</q-item-section>
          </q-item>
        </template>
      </q-select>
    </div>

    <div class="finance-filters__dates">
      <q-input
        :model-value="filters.dateFrom"
        type="date"
        outlined
        dense
        label="От"
        clearable
        @update:model-value="setDate('dateFrom', $event)"
      />
      <q-input
        :model-value="filters.dateTo"
        type="date"
        outlined
        dense
        label="До"
        clearable
        @update:model-value="setDate('dateTo', $event)"
      />
      <div class="finance-filters__presets">
        <q-btn
          v-for="preset in presets"
          :key="preset.value"
          no-caps
          unelevated
          :color="filters.preset === preset.value ? 'primary' : 'grey-2'"
          :text-color="filters.preset === preset.value ? 'white' : 'primary'"
          :label="preset.label"
          @click="togglePreset(preset.value)"
        />
      </div>
    </div>
  </section>
</template>

<script lang="ts" setup>
import { computed, ref, watch } from 'vue'
import { TransactionDirectionEnum } from 'src/enums/Finance/TransactionDirectionEnum'
import { IFinanceDirectoryItem, IFinanceSpendingCategory } from 'src/types'
import {
  detectPreset,
  emptyFinanceFilters,
  FINANCE_DATE_PRESETS,
  filtersActive,
  FinanceDatePreset,
  FinanceFilterState,
  presetRange
} from 'src/utils/Finance/filters'

const props = defineProps<{
  filters: FinanceFilterState
  correspondents: IFinanceDirectoryItem[]
  operationTypes: IFinanceDirectoryItem[]
  spendingCategories: IFinanceSpendingCategory[]
}>()

const emit = defineEmits<{
  update: [filters: FinanceFilterState]
}>()

const presets = FINANCE_DATE_PRESETS
const canReset = computed(() => filtersActive(props.filters))
const correspondentOptions = ref<IFinanceDirectoryItem[]>([])
const operationTypeOptions = ref<IFinanceDirectoryItem[]>([])
const spendingCategoryOptions = ref<IFinanceSpendingCategory[]>([])

watch(() => props.correspondents, (items) => {
  correspondentOptions.value = items
}, { immediate: true })

watch(() => props.operationTypes, (items) => {
  operationTypeOptions.value = items
}, { immediate: true })

watch(() => props.spendingCategories, (items) => {
  spendingCategoryOptions.value = items
}, { immediate: true })

function filterByName<T extends { name: string }> (
  value: string,
  items: T[],
  update: (callback: () => void) => void,
  target: { value: T[] }
): void {
  update(() => {
    const needle = value.trim().toLocaleLowerCase()
    target.value = needle
      ? items.filter(item => item.name.toLocaleLowerCase().includes(needle))
      : items
  })
}

function filterCorrespondents (value: string, update: (callback: () => void) => void): void {
  filterByName(value, props.correspondents, update, correspondentOptions)
}

function filterOperationTypes (value: string, update: (callback: () => void) => void): void {
  filterByName(value, props.operationTypes, update, operationTypeOptions)
}

function filterSpendingCategories (value: string, update: (callback: () => void) => void): void {
  filterByName(value, props.spendingCategories, update, spendingCategoryOptions)
}
const direction = computed(() => props.filters.direction ?? 'all')

const directionOptions = [
  { label: 'Все', value: 'all' },
  { label: 'Расходы', value: TransactionDirectionEnum.Expense },
  { label: 'Доходы', value: TransactionDirectionEnum.Income }
]

function setDirection (value: 'all' | TransactionDirectionEnum): void {
  emit('update', {
    ...props.filters,
    direction: value === 'all' ? null : value
  })
}

function setCorrespondents (value: string[] | null): void {
  emit('update', {
    ...props.filters,
    correspondentIds: value ?? []
  })
}

function setOperationTypes (value: string[] | null): void {
  emit('update', {
    ...props.filters,
    operationTypeIds: value ?? []
  })
}

function setSpendingCategories (value: string[] | null): void {
  emit('update', {
    ...props.filters,
    spendingCategoryIds: value ?? []
  })
}

function setDate (key: 'dateFrom' | 'dateTo', value: string | number | null): void {
  const next = {
    ...props.filters,
    [key]: typeof value === 'string' && value ? value : null
  }
  next.preset = detectPreset(next.dateFrom, next.dateTo)
  emit('update', next)
}

function togglePreset (preset: FinanceDatePreset): void {
  if (props.filters.preset === preset) {
    emit('update', {
      ...props.filters,
      dateFrom: null,
      dateTo: null,
      preset: null
    })
    return
  }

  const range = presetRange(preset)
  emit('update', {
    ...props.filters,
    dateFrom: range.from,
    dateTo: range.to,
    preset
  })
}

function reset (): void {
  emit('update', emptyFinanceFilters())
}
</script>

<style lang="scss" scoped>
.finance-filters {
  display: flex;
  flex-direction: column;
  gap: 12px;
  margin-bottom: 16px;
  padding: 16px;
  background: #fff;
  border-radius: 16px;

  &__head,
  &__dates,
  &__presets {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
  }

  &__grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
  }

  &__dates {
    align-items: flex-end;
  }

  &__dates :deep(.q-field) {
    width: 168px;
  }
}

@media (max-width: 980px) {
  .finance-filters__grid {
    grid-template-columns: 1fr;
  }
}
</style>
