<template>
  <AppModal
    v-model="open"
    :width="dialogWidth"
    max-width="92vw"
  >
    <template #header>
      {{ dialogTitle }}
    </template>
    <template #body>
      <component
        :is="form"
        v-if="form"
        :key="session"
        :model-value="draft"
        @update:model-value="onDraft"
      />
    </template>
    <template #footer>
      <q-btn
        flat
        no-caps
        color="grey-8"
        label="Отмена"
        @click="open = false"
      />
      <q-btn
        unelevated
        no-caps
        color="primary"
        label="Применить"
        :disable="!canApply"
        @click="apply"
      />
    </template>
  </AppModal>
</template>

<script lang="ts" setup>
import { computed, onBeforeUnmount, ref, shallowRef, watch } from 'vue'
import AppModal from 'src/components/default/AppModal.vue'
import { IEditorElementDefinition } from 'src/types'

const props = defineProps<{
  content: HTMLElement | null
  definitions: IEditorElementDefinition[]
}>()

const emit = defineEmits<{
  applied: []
}>()

const open = ref(false)
const session = ref(0)
const draft = ref<unknown>(null)
const active = shallowRef<IEditorElementDefinition | null>(null)

let target: HTMLElement | null = null

const form = computed(() => active.value?.component ?? null)
const dialogTitle = computed(() => active.value?.title ?? '')
const dialogWidth = computed(() => active.value?.width ?? '420px')
const canApply = computed(() => active.value?.valid(draft.value) ?? false)

watch(() => props.content, (element, previous) => {
  previous?.removeEventListener('dblclick', onDoubleClick, true)
  if (element !== previous) open.value = false
  element?.addEventListener('dblclick', onDoubleClick, true)
}, { immediate: true })

onBeforeUnmount(() => {
  props.content?.removeEventListener('dblclick', onDoubleClick, true)
})

function onDoubleClick (event: MouseEvent): void {
  const node = event.target
  const content = props.content
  if (!(node instanceof Element) || !content) return

  for (const definition of props.definitions) {
    const element = definition.match(node, content)
    if (!element) continue

    event.preventDefault()
    event.stopPropagation()
    active.value = definition
    target = element
    draft.value = definition.read(element)
    session.value += 1
    open.value = true
    return
  }
}

function onDraft (value: unknown): void {
  draft.value = value
}

function apply (): void {
  const definition = active.value
  const element = target
  const content = props.content
  if (!definition || !element || !content?.contains(element) || !definition.valid(draft.value)) return

  definition.apply(element, draft.value)
  open.value = false
  emit('applied')
}
</script>
