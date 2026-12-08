<template>
  <div class="correspondents">
    <div class="correspondents__toolbar">
      <q-input
        v-model="query"
        class="correspondents__search"
        outlined
        dense
        clearable
        debounce="200"
        placeholder="Поиск по имени"
      >
        <template #prepend>
          <q-icon name="search" />
        </template>
      </q-input>
      <div class="correspondents__count">{{ countLabel }}</div>
    </div>

    <div v-if="loading" class="correspondents__state">
      <q-spinner color="primary" size="36px" />
    </div>

    <div v-else-if="filtered.length" class="correspondents__list">
      <article v-for="item in filtered" :key="item.id" class="correspondent">
        <div class="correspondent__avatar" aria-hidden="true">{{ initial(item.name) }}</div>
        <div class="correspondent__body">
          <div class="correspondent__name">{{ item.name }}</div>
          <div v-if="item.spending_category" class="correspondent__category">
            <q-icon :name="item.spending_category.icon" size="14px" />
            {{ item.spending_category.name }}
          </div>
          <div v-else-if="item.key" class="correspondent__key">{{ item.key }}</div>
        </div>
        <FinanceSpendingMenu
          :categories="store.spendingCategories"
          :selected-id="item.spending_category?.id ?? null"
          :loading="assigningId === item.id"
          @select="assign(item, $event)"
        />
      </article>
    </div>

    <AppNoResultsPlug
      v-else
      title="Нет корреспондентов"
      body="Они появятся после импорта или создания операций"
    />
  </div>
</template>

<script lang="ts" setup>
import { computed, onMounted, ref } from 'vue'
import { useFinanceStore } from 'src/stores/modules/financeStore'
import FinanceSpendingMenu from 'src/components/client/Finance/FinanceSpendingMenu.vue'
import AppNoResultsPlug from 'src/components/default/AppNoResultsPlug.vue'
import { IFinanceDirectoryItem } from 'src/types'

const store = useFinanceStore()
const query = ref('')
const loading = ref(false)
const assigningId = ref<string | null>(null)

const filtered = computed(() => {
  const needle = query.value.trim().toLocaleLowerCase()
  if (!needle) return store.correspondents

  return store.correspondents.filter((item) => {
    return item.name.toLocaleLowerCase().includes(needle) ||
      item.key.toLocaleLowerCase().includes(needle)
  })
})

const countLabel = computed(() => {
  const count = filtered.value.length
  const mod10 = count % 10
  const mod100 = count % 100
  if (mod10 === 1 && mod100 !== 11) return `${count} корреспондент`
  if (mod10 >= 2 && mod10 <= 4 && (mod100 < 12 || mod100 > 14)) return `${count} корреспондента`
  return `${count} корреспондентов`
})

async function assign (item: IFinanceDirectoryItem, categoryId: string | null): Promise<void> {
  assigningId.value = item.id
  await store.assignSpendingCategory({
    spendingCategoryId: categoryId,
    spendableType: 'finance_correspondents',
    spendableId: item.id
  })
  assigningId.value = null
}

function initial (name: string): string {
  return (name.trim().charAt(0) || '?').toLocaleUpperCase()
}

onMounted(async () => {
  loading.value = store.correspondents.length === 0
  await store.loadDirectories()
  loading.value = false
})
</script>

<style lang="scss" scoped>
.correspondents {
  &__toolbar {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 16px;
  }

  &__search {
    flex: 1;
    max-width: 420px;
    background: #fff;
    border-radius: 8px;
  }

  &__count {
    color: #6b7280;
    font-size: 13px;
  }

  &__state {
    display: flex;
    justify-content: center;
    padding: 28px 0;
  }

  &__list {
    display: flex;
    flex-direction: column;
    gap: 8px;
  }
}

.correspondent {
  display: flex;
  align-items: center;
  gap: 14px;
  min-height: 68px;
  padding: 12px 16px;
  background: #fff;
  border-radius: 12px;

  &__avatar {
    display: flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 40px;
    width: 40px;
    height: 40px;
    border-radius: 12px;
    background: #eef2ff;
    color: #3d4db8;
    font-weight: 650;
  }

  &__body {
    flex: 1;
    min-width: 0;
  }

  &__name {
    overflow: hidden;
    font-size: 16px;
    font-weight: 600;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  &__key,
  &__category {
    display: flex;
    align-items: center;
    gap: 4px;
    margin-top: 2px;
    overflow: hidden;
    color: #6b7280;
    font-size: 12px;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
}
</style>
