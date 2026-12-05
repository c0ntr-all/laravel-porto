<template>
  <button type="button" class="history-range" :title="appliedLabel">
    <q-icon name="event" size="18px" />
    <span class="history-range__label">{{ appliedLabel }}</span>
    <q-menu
      v-model="open"
      anchor="bottom right"
      self="top right"
      class="history-range-menu"
      @before-show="syncDraft"
    >
      <div class="history-range-menu__body">
        <q-list dense>
          <q-item
            v-for="preset in presets"
            :key="preset.id"
            clickable
            dense
            @click="selectPreset(preset.id)"
          >
            <q-item-section avatar>
              <q-radio
                :model-value="draftPreset"
                :val="preset.id"
                color="primary"
                @update:model-value="selectPreset"
              />
            </q-item-section>
            <q-item-section>{{ preset.label }}</q-item-section>
          </q-item>
        </q-list>

        <div class="history-range-menu__dates">
          <q-input
            :model-value="draftFrom"
            label="From"
            dense
            outlined
            readonly
            @click="focusDate('from')"
          />
          <q-input
            :model-value="draftTo"
            label="To"
            dense
            outlined
            readonly
            @click="focusDate('to')"
          />
        </div>

        <p v-if="rangeError" class="history-range-menu__error">{{ rangeError }}</p>

        <q-date
          v-if="picking"
          class="history-range-menu__calendar"
          :model-value="picking === 'from' ? draftFrom : draftTo"
          mask="YYYY-MM-DD"
          minimal
          color="primary"
          @update:model-value="onPickDate"
        />

        <div class="history-range-menu__actions">
          <q-btn flat no-caps label="Cancel" @click="cancel" />
          <q-btn
            unelevated
            no-caps
            color="primary"
            label="Apply"
            :disable="!canApply"
            @click="apply"
          />
        </div>
      </div>
    </q-menu>
  </button>
</template>

<script lang="ts" setup>
import { computed, ref } from 'vue'
import {
  HISTORY_RANGE_PRESETS,
  HistoryChartRange,
  HistoryRangePreset,
  formatHistoryRange,
  presetDates
} from 'src/components/client/Music/historyChartRange'

type DateField = 'from' | 'to'

const props = defineProps<{
  range: HistoryChartRange
}>()

const emit = defineEmits<{
  apply: [range: HistoryChartRange]
}>()

const presets = HISTORY_RANGE_PRESETS

const open = ref(false)
const picking = ref<DateField | null>(null)
const draftPreset = ref<HistoryRangePreset>('all')
const draftFrom = ref('')
const draftTo = ref('')

const appliedLabel = computed(() => {
  if (props.range.preset === 'all') {
    return 'All time'
  }
  if (props.range.preset !== 'custom') {
    return presets.find(preset => preset.id === props.range.preset)?.label ?? 'All time'
  }

  return formatHistoryRange(props.range.from, props.range.to)
})

const rangeError = computed(() => (
  draftFrom.value && draftTo.value && draftFrom.value > draftTo.value
    ? 'The start date is later than the end date.'
    : ''
))

const canApply = computed(() => {
  if (draftPreset.value === 'all') {
    return true
  }

  return Boolean(draftFrom.value && draftTo.value && draftFrom.value <= draftTo.value)
})

function selectPreset (id: HistoryRangePreset): void {
  if (id === 'custom') {
    return
  }

  draftPreset.value = id
  picking.value = null
  const preset = presets.find(item => item.id === id)
  if (!preset || preset.days === null) {
    draftFrom.value = ''
    draftTo.value = ''
    return
  }

  const range = presetDates(preset.days)
  draftFrom.value = range.from
  draftTo.value = range.to
}

function focusDate (field: DateField): void {
  picking.value = picking.value === field ? null : field
}

function onPickDate (value: string | string[] | null): void {
  const next = Array.isArray(value) ? value[0] : value
  if (!next || picking.value === null) {
    return
  }

  if (picking.value === 'from') {
    draftFrom.value = next
  } else {
    draftTo.value = next
  }
  draftPreset.value = 'custom'
  picking.value = null
}

function syncDraft (): void {
  draftPreset.value = props.range.preset
  draftFrom.value = props.range.from
  draftTo.value = props.range.to
  picking.value = null
}

function cancel (): void {
  open.value = false
}

function apply (): void {
  if (!canApply.value) {
    return
  }

  emit('apply', {
    preset: draftPreset.value,
    from: draftPreset.value === 'all' ? '' : draftFrom.value,
    to: draftPreset.value === 'all' ? '' : draftTo.value
  })

  open.value = false
}
</script>

<style lang="scss" scoped>
.history-range {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  max-width: 180px;
  height: 32px;
  padding: 0 4px;
  border: 0;
  background: transparent;
  color: #5f6368;
  cursor: pointer;

  &:hover {
    color: var(--q-primary);
  }
}

.history-range__label {
  overflow: hidden;
  font-size: 0.8rem;
  font-weight: 600;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.history-range-menu__body {
  width: 280px;
  padding: 8px 8px 12px;
}

.history-range-menu__dates {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px;
  margin: 8px 8px 0;
}

.history-range-menu__error {
  margin: 8px 8px 0;
  color: #c10015;
  font-size: 0.75rem;
}

.history-range-menu__calendar {
  margin-top: 8px;
}

.history-range-menu__actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin-top: 12px;
}
</style>
