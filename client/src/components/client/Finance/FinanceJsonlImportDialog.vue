<template>
  <div class="jsonl-import">
    <p class="jsonl-import__lead">
      Файл операций банка: одна JSON-строка на операцию. Повторный uohId пропускается и не создаёт дубликат. Ошибка в любой строке отменяет весь файл.
    </p>

    <div class="jsonl-import__format">
      <div class="jsonl-import__columns">
        <span
          v-for="field in FINANCE_JSONL_FIELDS"
          :key="field"
          class="jsonl-import__column"
        >
          {{ field }}
        </span>
      </div>
      <ul class="jsonl-import__rules">
        <li>Это JSONL, не массив: каждый объект с новой строки.</li>
        <li>Дата — дд.мм.ггггTчч:мм:сс. Сумма в operationAmount.amount, валюта RUB. Минус означает расход.</li>
        <li>state.category: executed, cancel или waiting. Один файл .jsonl, .json или .txt до 10 МБ.</li>
      </ul>
      <pre class="jsonl-import__sample">{{ FINANCE_JSONL_SAMPLE }}</pre>
      <q-btn
        flat
        dense
        no-caps
        color="primary"
        icon="download"
        label="Скачать пример"
        @click="downloadFinanceJsonlSample"
      />
    </div>

    <div
      class="jsonl-import__drop"
      :class="{
        'jsonl-import__drop--active': isDragging,
        'jsonl-import__drop--filled': Boolean(file),
        'jsonl-import__drop--disabled': store.isImporting
      }"
      role="button"
      tabindex="0"
      @click="openPicker"
      @keydown.enter.prevent="openPicker"
      @keydown.space.prevent="openPicker"
      @dragenter.prevent="onDragOver"
      @dragover.prevent="onDragOver"
      @dragleave.prevent="onDragLeave"
      @drop.prevent="onDrop"
    >
      <q-icon
        :name="file ? 'data_object' : 'upload_file'"
        size="32px"
        color="primary"
      />
      <div class="jsonl-import__drop-title">
        {{ file ? file.name : 'Перетащите JSONL сюда' }}
      </div>
      <div class="jsonl-import__drop-caption">
        {{ file ? formatFinanceFileSize(file.size) : 'или нажмите, чтобы выбрать .jsonl / .json / .txt' }}
      </div>
    </div>

    <input
      ref="fileInput"
      class="jsonl-import__input"
      type="file"
      accept=".jsonl,.json,.txt,application/x-ndjson,application/json,text/plain"
      @change="onFileInput"
    >

    <div v-if="file" class="jsonl-import__file">
      <q-btn
        flat
        dense
        no-caps
        color="primary"
        label="Заменить"
        :disable="store.isImporting"
        @click="openPicker"
      />
      <q-btn
        flat
        dense
        no-caps
        color="negative"
        label="Убрать"
        :disable="store.isImporting"
        @click="clearFile"
      />
    </div>

    <div v-if="localError" class="jsonl-import__alert">
      {{ localError }}
    </div>

    <div v-if="serverErrors.length" class="jsonl-import__alert">
      <div class="jsonl-import__alert-title">Файл не загружен. Исправьте его и выберите снова.</div>
      <ul class="jsonl-import__errors">
        <li v-for="(message, index) in serverErrors" :key="index">
          {{ message }}
        </li>
      </ul>
    </div>

    <div class="jsonl-import__actions">
      <q-btn
        flat
        no-caps
        label="Отмена"
        :disable="store.isImporting"
        @click="emit('cancel')"
      />
      <q-btn
        unelevated
        no-caps
        color="primary"
        icon="upload"
        label="Загрузить"
        :disable="!file || Boolean(localError)"
        :loading="store.isImporting"
        @click="submit"
      />
    </div>
  </div>
</template>

<script lang="ts" setup>
import { ref } from 'vue'
import { useFinanceStore } from 'src/stores/modules/financeStore'
import {
  downloadFinanceJsonlSample,
  FINANCE_JSONL_FIELDS,
  FINANCE_JSONL_SAMPLE,
  financeImportErrors,
  formatFinanceFileSize,
  validateFinanceJsonlFile
} from 'src/utils/Finance/import'

const emit = defineEmits<{
  cancel: []
  imported: []
}>()

const store = useFinanceStore()
const fileInput = ref<HTMLInputElement | null>(null)
const file = ref<File | null>(null)
const localError = ref('')
const serverErrors = ref<string[]>([])
const isDragging = ref(false)

function openPicker (): void {
  if (store.isImporting) return
  fileInput.value?.click()
}

function takeFile (next: File | null, extraCount = 0): void {
  serverErrors.value = []

  if (extraCount > 0) {
    file.value = null
    localError.value = 'Можно загрузить только один файл'
    return
  }

  if (!next) {
    file.value = null
    localError.value = ''
    return
  }

  const error = validateFinanceJsonlFile(next)
  file.value = error ? null : next
  localError.value = error ?? ''
}

function onFileInput (event: Event): void {
  const input = event.target as HTMLInputElement
  const list = input.files
  takeFile(list?.[0] ?? null, list && list.length > 1 ? list.length - 1 : 0)
  input.value = ''
}

function onDragOver (): void {
  if (store.isImporting) return
  isDragging.value = true
}

function onDragLeave (event: DragEvent): void {
  const next = event.relatedTarget
  const current = event.currentTarget

  if (next instanceof Node && current instanceof Node && current.contains(next)) {
    return
  }

  isDragging.value = false
}

function onDrop (event: DragEvent): void {
  isDragging.value = false
  if (store.isImporting) return

  const list = event.dataTransfer?.files
  takeFile(list?.[0] ?? null, list && list.length > 1 ? list.length - 1 : 0)
}

function clearFile (): void {
  file.value = null
  localError.value = ''
  serverErrors.value = []
}

async function submit (): Promise<void> {
  if (!file.value || localError.value || store.isImporting) return

  serverErrors.value = []

  try {
    const ok = await store.importJsonl(file.value)
    if (ok) emit('imported')
  } catch (error) {
    serverErrors.value = financeImportErrors(error)
  }
}
</script>

<style lang="scss" scoped>
.jsonl-import {
  display: flex;
  flex-direction: column;
  gap: 14px;

  &__lead {
    margin: 0;
    color: #4b5563;
    font-size: 14px;
    line-height: 1.45;
  }

  &__format {
    padding: 12px 14px;
    border-radius: 12px;
    background: #f7f7fb;
  }

  &__columns {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
  }

  &__column {
    padding: 2px 8px;
    border-radius: 999px;
    background: #fff;
    color: #374151;
    font-size: 12px;
    font-weight: 600;
  }

  &__rules {
    margin: 10px 0 0;
    padding-left: 18px;
    color: #6b7280;
    font-size: 13px;
    line-height: 1.45;
  }

  &__sample {
    margin: 10px 0;
    padding: 10px 12px;
    overflow-x: auto;
    border-radius: 8px;
    background: #fff;
    color: #111827;
    font-size: 12px;
    line-height: 1.5;
    white-space: pre;
  }

  &__drop {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 4px;
    min-height: 132px;
    padding: 20px;
    border: 1.5px dashed rgba(108, 95, 252, 0.35);
    border-radius: 14px;
    background: rgba(108, 95, 252, 0.04);
    text-align: center;
    cursor: pointer;
    transition: border-color 0.15s ease, background 0.15s ease;

    &:focus-visible {
      outline: 2px solid var(--q-primary);
      outline-offset: 2px;
    }

    &--active,
    &--filled {
      border-style: solid;
      border-color: var(--q-primary);
    }

    &--active {
      background: rgba(108, 95, 252, 0.1);
    }

    &--disabled {
      cursor: default;
      opacity: 0.7;
    }
  }

  &__drop-title {
    max-width: 100%;
    overflow: hidden;
    font-weight: 600;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  &__drop-caption {
    color: #6b7280;
    font-size: 13px;
  }

  &__input {
    display: none;
  }

  &__file {
    display: flex;
    justify-content: flex-end;
    gap: 4px;
    margin-top: -8px;
  }

  &__alert {
    padding: 10px 12px;
    border-radius: 10px;
    background: #fdecea;
    color: #b71c1c;
    font-size: 13px;
    line-height: 1.4;
  }

  &__alert-title {
    margin-bottom: 4px;
    font-weight: 600;
  }

  &__errors {
    max-height: 160px;
    margin: 0;
    padding-left: 18px;
    overflow: auto;
  }

  &__actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
  }
}
</style>
