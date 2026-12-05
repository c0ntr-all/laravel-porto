<template>
  <q-menu
    :model-value="modelValue"
    no-parent-event
    :persistent="creating"
    :anchor="anchor"
    :self="self"
    @update:model-value="onUpdate"
  >
    <q-card flat bordered class="movie-watch-log-menu" @click.stop>
      <q-card-section class="q-pa-sm text-body2">
        Создать пост в LifeLog?
      </q-card-section>
      <q-card-actions align="right" class="q-px-sm q-pt-none q-pb-sm">
        <q-btn
          flat
          dense
          no-caps
          color="grey-8"
          label="Нет"
          :disable="creating"
          @click="emit('update:modelValue', false)"
        />
        <q-btn
          unelevated
          dense
          no-caps
          color="primary"
          label="Да"
          :loading="creating"
          @click="emit('yes')"
        />
      </q-card-actions>
    </q-card>
  </q-menu>
</template>

<script lang="ts" setup>
const props = withDefaults(defineProps<{
  modelValue: boolean
  creating?: boolean
  anchor?: 'top left' | 'top middle' | 'top right' | 'bottom left' | 'bottom middle' | 'bottom right'
  self?: 'top left' | 'top middle' | 'top right' | 'bottom left' | 'bottom middle' | 'bottom right'
}>(), {
  creating: false,
  anchor: 'bottom left',
  self: 'top left'
})

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  yes: []
}>()

function onUpdate(value: boolean): void {
  if (props.creating) {
    return
  }

  emit('update:modelValue', value)
}
</script>

<style lang="scss" scoped>
.movie-watch-log-menu {
  width: 240px;
}
</style>
