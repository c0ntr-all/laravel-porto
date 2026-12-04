<template>
  <q-icon
    v-if="text"
    class="fix-note-mark"
    :name="matWarningAmber"
    color="warning"
    size="sm"
  >
    <q-tooltip
      anchor="top middle"
      self="bottom middle"
      max-width="280px"
    >
      {{ text }}
    </q-tooltip>
  </q-icon>
</template>

<script lang="ts" setup>
import { computed } from 'vue'
import { matWarningAmber } from '@quasar/extras/material-icons'

const props = defineProps<{
  note?: string | null
}>()

const text = computed(() => props.note?.trim() ?? '')
</script>
