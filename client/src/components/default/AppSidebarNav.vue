<template>
  <q-list padding class="sidebar-nav">
    <template v-for="item in menuItems" :key="sidebarGroupKey(item)">
      <div v-if="item.children.length" class="sidebar-nav__group">
        <q-item
          :to="sidebarLink(item)"
          class="sidebar-nav__item sidebar-nav__item--root"
          :exact="item.meta?.exact !== false"
          clickable
          v-ripple
        >
          <q-item-section avatar>
            <q-icon :name="item.meta?.icon ?? defaultIcon" color="primary" />
          </q-item-section>
          <q-item-section>{{ item.meta?.title || defaultTitleText }}</q-item-section>
          <q-item-section side>
            <q-icon
              name="expand_more"
              class="sidebar-nav__chevron"
              :class="{ 'sidebar-nav__chevron--open': isExpanded(item) }"
              @click.stop.prevent="toggleExpanded(item)"
            />
          </q-item-section>
        </q-item>

        <div
          class="sidebar-nav__panel"
          :class="{ 'sidebar-nav__panel--open': isExpanded(item) }"
        >
          <div class="sidebar-nav__panel-inner">
            <div class="sidebar-nav__children">
              <q-item
                v-for="child in item.children"
                :key="String(child.name ?? child.path)"
                :to="sidebarLink(child)"
                class="sidebar-nav__item sidebar-nav__item--child"
                :exact="child.meta?.exact !== false"
                clickable
                v-ripple
                dense
              >
                <q-item-section avatar>
                  <q-icon
                    :name="child.meta?.icon ?? 'subdirectory_arrow_right'"
                    size="18px"
                  />
                </q-item-section>
                <q-item-section>{{ child.meta?.title || defaultTitleText }}</q-item-section>
              </q-item>
            </div>
          </div>
        </div>
      </div>

      <q-item
        v-else
        :to="sidebarLink(item)"
        class="sidebar-nav__item sidebar-nav__item--root"
        :exact="item.meta?.exact !== false"
        clickable
        v-ripple
      >
        <q-item-section avatar>
          <q-icon :name="item.meta?.icon ?? defaultIcon" color="primary" />
        </q-item-section>
        <q-item-section>{{ item.meta?.title || defaultTitleText }}</q-item-section>
      </q-item>
    </template>

    <q-separator v-if="adminItems.length" class="sidebar-nav__admin-sep" />

    <div v-if="adminItems.length" class="sidebar-nav__section-label">
      Администрирование
    </div>

    <q-item
      v-for="item in adminItems"
      :key="item.path"
      :to="sidebarLink(item)"
      class="sidebar-nav__item sidebar-nav__item--root sidebar-nav__item--admin"
      exact
      clickable
      v-ripple
    >
      <q-item-section avatar>
        <q-icon :name="item.meta?.icon ?? 'label'" color="primary" />
      </q-item-section>
      <q-item-section>{{ item.meta?.title || defaultTitleText }}</q-item-section>
    </q-item>
  </q-list>
</template>

<script lang="ts" setup>
import { computed } from 'vue'
import { useSidebarMenu, type SidebarMenuItem } from 'src/composables/useSidebarMenu'
import { useSidebarExpanded } from 'src/composables/useSidebarExpanded'
import { sidebarGroupKey } from 'src/utils/sidebarNav'

defineOptions({
  name: 'AppSidebarNav'
})

const { menuItems, adminItems } = useSidebarMenu()
const menuItemsSnapshot = computed(() => menuItems.value)
const { isExpanded, setExpanded } = useSidebarExpanded(
  () => menuItemsSnapshot.value
)

const defaultTitleText = 'No title for route'
const defaultIcon = 'label'

const sidebarLink = (item: SidebarMenuItem) => (
  item.name ? { name: item.name } : item.path
)

const toggleExpanded = (item: SidebarMenuItem) => {
  setExpanded(item, !isExpanded(item))
}
</script>

<style lang="scss" scoped>
.sidebar-nav {
  padding-top: 4px;

  :deep(.q-item) {
    color: #282f53;
  }

  :deep(.q-router-link--active) {
    color: $secondary;
  }

  &__group {
    margin-bottom: 4px;
  }

  &__chevron {
    font-size: 20px;
    color: #8b93a7;
    border-radius: 50%;
    transform: rotate(-90deg);
    transition: transform 0.22s cubic-bezier(0.4, 0, 0.2, 1);
    cursor: pointer;

    &--open {
      transform: rotate(0deg);
    }
  }

  &__panel {
    display: grid;
    grid-template-rows: 0fr;
    min-height: 0;
    overflow: hidden;
    transition: grid-template-rows 0.22s cubic-bezier(0.4, 0, 0.2, 1);

    &--open {
      grid-template-rows: 1fr;
    }
  }

  &__panel-inner {
    min-height: 0;
    overflow: hidden;
  }

  &__children {
    padding: 2px 8px 4px 28px;
  }

  &__item {
    border-radius: 8px;

    &--root {
      min-height: 44px;
      margin-bottom: 2px;
      font-size: 15px;
      font-weight: 500;
    }

    &--child {
      min-height: 36px;
      font-size: 13px;
      font-weight: 400;
      color: #5c6370;

      :deep(.q-item__section--avatar) {
        min-width: 30px;
        padding-right: 8px;
      }

      :deep(.q-icon) {
        color: #8b93a7;
      }

      &.q-router-link--active {
        background: rgba($secondary, 0.12);
        color: $secondary;
        font-weight: 500;

        :deep(.q-icon) {
          color: $secondary;
        }
      }

      &:hover:not(.q-router-link--active) {
        background: rgba(174, 183, 194, 0.12);
      }
    }

    &--admin {
      margin-top: 2px;
    }
  }

  &__section-label {
    padding: 14px 16px 6px;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: #9aa3b2;
  }

  &__admin-sep {
    margin: 12px 8px;
  }
}
</style>
