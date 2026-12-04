<template>
  <div class="csv-import">
    <p class="csv-import__lead">
      Каждая строка станет расходом. Если хотя бы одна строка с ошибкой, файл не сохранится целиком.
    </p>

    <div class="csv-import__format">
      <div class="csv-import__columns">
        <span
          v-for="column in FINANCE_CSV_COLUMNS"
          :key="column"
          class="csv-import__column"
        >
          {{ column }}
        </span>
      </div>
      <ul class="csv-import__rules">
        <li>Колонки в первой строке, разделитель — точка с запятой.</li>
        <li>Дата в формате дд.мм.гггг, сумма — положительное число, до двух знаков.</li>
        <li>Кодировка UTF-8 или Windows-1251, один файл до 5 МБ.</li>
      </ul>
      <pre class="csv-import__sample">{{ FINANCE_CSV_SAMPLE }}</pre>
      <q-btn
        flat
        dense
        no-caps
        color="primary"
        icon="download"
        label="Скачать пример"
        @click="downloadFinanceCsvSample"
      />
    </div>

    <div
      class="csv-import__drop"
      :class="{
        'csv-import__drop--active': isDragging,
        'csv-import__drop--filled': Boolean(file),
        'csv-import__drop--disabled': store.isImporting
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
        :name="file ? 'description' : 'upload_file'"
        size="32px"
        color="primary"
      />
      <div class="csv-import__drop-title">
        {{ file ? file.name : 'Перетащите CSV сюда' }}
      </div>
      <div class="csv-import__drop-caption">
        {{ file ? formatFinanceFileSize(file.size) : 'или нажмите, чтобы выбрать .csv / .txt' }}
      </div>
    </div>

    <input
      ref="fileInput"
      class="csv-import__input"
      type="file"
      accept=".csv,.txt,text/csv,text/plain"
      @change="onFileInput"
    >

    <div v-if="file" class="csv-import__file">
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

    <div v-if="localError" class="csv-import__alert">
      {{ localError }}
    </div>

    <div v-if="serverErrors.length" class="csv-import__alert">
      <div class="csv-import__alert-title">Файл не загружен. Исправьте его и выберите снова.</div>
      <ul class="csv-import__errors">
        <li v-for="(message, index) in serverErrors" :key="index">
          {{ message }}
        </li>
      </ul>
    </div>

    <div class="csv-import__actions">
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
  downloadFinanceCsvSample,
  FINANCE_CSV_COLUMNS,
  FINANCE_CSV_SAMPLE,
  financeImportErrors,
  formatFinanceFileSize,
  validateFinanceCsvFile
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

  const error = validateFinanceCsvFile(next)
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
    const ok = await store.importExpenses(file.value)
    if (ok) emit('imported')
  } catch (error) {
    serverErrors.value = financeImportErrors(error)
  }
}
</script>

<style lang="scss" scoped>
.csv-import {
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
