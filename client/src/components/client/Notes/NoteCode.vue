<template>
  <pre
    v-if="block"
    class="note-code"
  ><code :class="languageClass"><span
    v-for="(line, lineIndex) in lines"
    :key="lineIndex"
    class="note-code__line"
  ><span
    v-for="(token, tokenIndex) in line"
    :key="tokenIndex"
    :style="token.color ? { color: token.color } : undefined"
  >{{ token.content }}</span></span></code></pre>
  <code
    v-else
    class="note-code"
    :class="languageClass"
  ><span
    v-for="(token, tokenIndex) in inlineTokens"
    :key="tokenIndex"
    :style="token.color ? { color: token.color } : undefined"
  >{{ token.content }}</span></code>
</template>

<script lang="ts" setup>
import { computed, ref, watch } from 'vue'
import {
  highlightNoteCode,
  plainCodeLines,
  type NoteCodeToken
} from 'src/utils/Notes/noteCodeHighlight'

const props = defineProps<{
  code: string
  language: string | null
  block: boolean
}>()

const lines = ref<NoteCodeToken[][]>(plainCodeLines(props.code))
let request = 0

const languageClass = computed(() => (
  props.language ? `language-${props.language}` : undefined
))

const inlineTokens = computed(() => lines.value.flat())

watch(() => [props.code, props.language] as const, async () => {
  const current = ++request
  const next = await highlightNoteCode(props.code, props.language)
  if (current === request) lines.value = next
}, { immediate: true })
</script>
