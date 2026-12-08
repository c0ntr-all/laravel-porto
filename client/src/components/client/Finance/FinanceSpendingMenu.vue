<template>
  <q-btn
    flat
    round
    dense
    icon="sell"
    color="primary"
    aria-label="Вид трат"
    :loading="loading"
    @click.stop
  >
    <q-tooltip>Вид трат</q-tooltip>
    <q-menu anchor="bottom right" self="top right">
      <q-list class="spending-menu">
        <q-item v-if="inheritedLabel" dense>
          <q-item-section class="text-grey-7">{{ inheritedLabel }}</q-item-section>
        </q-item>
        <q-item
          v-for="category in categories"
          :key="category.id"
          v-close-popup
          clickable
          @click="emit('select', category.id)"
        >
          <q-item-section avatar>
            <q-icon :name="category.icon" color="primary" />
          </q-item-section>
          <q-item-section>{{ category.name }}</q-item-section>
          <q-item-section v-if="category.id === selectedId" side>
            <q-icon name="check" color="primary" />
          </q-item-section>
        </q-item>
        <q-item
          v-if="!categories.length"
          dense
        >
          <q-item-section class="text-grey-7">Пока нет видов трат</q-item-section>
        </q-item>
        <q-item
          v-if="selectedId"
          v-close-popup
          clickable
          @click="emit('select', null)"
        >
          <q-item-section avatar>
            <q-icon name="close" />
          </q-item-section>
          <q-item-section>Сбросить</q-item-section>
        </q-item>
        <q-separator />
        <q-item
          v-close-popup
          clickable
          :to="{ name: 'finance-spending-categories' }"
        >
          <q-item-section avatar>
            <q-icon name="add" color="primary" />
          </q-item-section>
          <q-item-section>Управлять видами</q-item-section>
        </q-item>
      </q-list>
    </q-menu>
  </q-btn>
</template>

<script lang="ts" setup>
import { IFinanceSpendingCategory } from 'src/types'

defineProps<{
  categories: IFinanceSpendingCategory[]
  selectedId?: string | null
  inheritedLabel?: string | null
  loading?: boolean
}>()

const emit = defineEmits<{
  select: [categoryId: string | null]
}>()
</script>

<style lang="scss" scoped>
.spending-menu {
  min-width: 240px;
  padding: 4px 0;
}
</style>
