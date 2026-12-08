<template>
  <div class="spending-page">
    <form class="spending-form" @submit.prevent="submit">
      <q-input
        v-model="name"
        outlined
        dense
        label="Название"
        maxlength="255"
        :error="Boolean(nameError)"
        :error-message="nameError"
      />

      <div class="spending-form__icons" role="listbox" aria-label="Иконка">
        <q-btn
          v-for="icon in icons"
          :key="icon.value"
          round
          unelevated
          :icon="icon.value"
          :color="selectedIcon === icon.value ? 'primary' : 'grey-2'"
          :text-color="selectedIcon === icon.value ? 'white' : 'primary'"
          :aria-label="icon.label"
          :aria-pressed="selectedIcon === icon.value"
          type="button"
          @click="selectedIcon = icon.value"
        >
          <q-tooltip>{{ icon.label }}</q-tooltip>
        </q-btn>
      </div>

      <div class="spending-form__actions">
        <q-btn
          v-if="editingId"
          flat
          no-caps
          color="primary"
          label="Отмена"
          type="button"
          @click="resetForm"
        />
        <q-btn
          unelevated
          no-caps
          color="primary"
          type="submit"
          :icon="editingId ? 'save' : 'add'"
          :label="editingId ? 'Сохранить' : 'Создать вид трат'"
          :loading="store.isSaving"
        />
      </div>
    </form>

    <q-table
      class="spending-table"
      flat
      bordered
      row-key="id"
      :rows="store.spendingCategories"
      :columns="columns"
      :loading="loading"
      :pagination="{ rowsPerPage: 10 }"
      no-data-label="Пока нет видов трат"
    >
      <template #body-cell-icon="props">
        <q-td :props="props" auto-width>
          <q-icon :name="props.row.icon" color="primary" size="22px" />
        </q-td>
      </template>
      <template #body-cell-actions="props">
        <q-td :props="props" auto-width>
          <q-btn
            flat
            round
            dense
            icon="edit"
            color="primary"
            aria-label="Изменить"
            @click="edit(props.row)"
          />
          <q-btn
            flat
            round
            dense
            icon="delete"
            color="negative"
            aria-label="Удалить"
            @click="confirmRemove(props.row)"
          />
        </q-td>
      </template>
    </q-table>
  </div>
</template>

<script lang="ts" setup>
import { onMounted, ref } from 'vue'
import { Dialog, QTableProps } from 'quasar'
import { useFinanceStore } from 'src/stores/modules/financeStore'
import { IFinanceSpendingCategory } from 'src/types'
import { SPENDING_CATEGORY_ICONS } from 'src/utils/Finance/spendingCategory'

const store = useFinanceStore()
const icons = SPENDING_CATEGORY_ICONS
const name = ref('')
const selectedIcon = ref(icons[0].value)
const editingId = ref<string | null>(null)
const nameError = ref('')
const loading = ref(false)

const columns: QTableProps['columns'] = [
  { name: 'icon', label: '', field: 'icon', align: 'left' },
  { name: 'name', label: 'Название', field: 'name', align: 'left', sortable: true },
  { name: 'actions', label: '', field: 'id', align: 'right' }
]

function resetForm (): void {
  name.value = ''
  selectedIcon.value = icons[0].value
  editingId.value = null
  nameError.value = ''
}

function edit (category: IFinanceSpendingCategory): void {
  editingId.value = category.id
  name.value = category.name
  selectedIcon.value = category.icon
  nameError.value = ''
}

async function submit (): Promise<void> {
  const nextName = name.value.trim()
  if (!nextName) {
    nameError.value = 'Введите название'
    return
  }

  nameError.value = ''
  const ok = await store.saveSpendingCategory({
    id: editingId.value ?? undefined,
    name: nextName,
    icon: selectedIcon.value
  })

  if (ok) resetForm()
}

function confirmRemove (category: IFinanceSpendingCategory): void {
  Dialog.create({
    title: 'Удалить вид трат?',
    message: `«${category.name}» будет снят с корреспондентов и операций.`,
    cancel: { label: 'Отмена', flat: true },
    ok: { label: 'Удалить', color: 'negative', flat: true },
    persistent: true
  }).onOk(() => {
    void store.deleteSpendingCategory(category.id).then((ok) => {
      if (ok && editingId.value === category.id) resetForm()
    })
  })
}

onMounted(async () => {
  loading.value = store.spendingCategories.length === 0
  await store.loadDirectories()
  loading.value = false
})
</script>

<style lang="scss" scoped>
.spending-page {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.spending-form {
  display: flex;
  flex-direction: column;
  gap: 14px;
  padding: 16px;
  background: #fff;
  border-radius: 16px;

  &__icons {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
  }

  &__actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
  }
}

.spending-table {
  background: #fff;
  border-radius: 16px;
}
</style>
