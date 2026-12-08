<template>
  <q-layout view="lHh Lpr lFf">
    <q-header class="header q-py-sm flex items-center">
      <q-toolbar>
        <q-btn
          @click="toggleLeftDrawer"
          icon="menu"
          aria-label="Menu"
          color="primary"
          flat
          dense
          round
        />

        <AppMusicPlayer />

        <q-space />

        <q-btn class="q-ml-md" icon="dark_mode" color="primary" flat dense />

        <AppNotificationsBell />

        <AppUserMenu />
      </q-toolbar>
    </q-header>

    <q-drawer v-model="leftDrawerOpen" :width="250" :breakpoint="600" show-if-above>
      <q-scroll-area style="height: calc(100% - 75px); margin-top: 75px; border-right: 1px solid #ddd">
        <AppSidebarNav />
      </q-scroll-area>

      <div class="logo-wrap q-px-md absolute-top">
        <q-img class="logo" src="/logo/logo-1.svg" fit="contain" />
      </div>
    </q-drawer>

    <q-page-container>
      <q-page class="q-pa-lg">
        <div v-if="pageTitle" class="text-h4 q-mb-lg">{{ pageTitle }}</div>
        <router-view />
      </q-page>
    </q-page-container>

    <MusicTrackDialog />
  </q-layout>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { useUserStore } from 'src/stores/modules/userStore'
import { useNotificationsRealtime } from 'src/composables/useNotificationsRealtime'
import { useRouteAccess } from 'src/composables/useRouteAccess'
import AppSidebarNav from 'src/components/default/AppSidebarNav.vue'
import AppMusicPlayer from 'src/components/default/AppMusicPlayer.vue'
import AppUserMenu from 'src/components/default/AppUserMenu.vue'
import AppNotificationsBell from 'src/components/default/AppNotificationsBell.vue'
import MusicTrackDialog from 'src/components/client/Music/MusicTrackDialog.vue'

defineOptions({
  name: 'MainLayout'
})

const $route = useRoute()
const userStore = useUserStore()
const leftDrawerOpen = ref<boolean>(false)

useNotificationsRealtime()
useRouteAccess()

const defaultTitleText = 'No title for route'
const pageTitle = computed(() => {
  if ($route.meta?.hidePageTitle) {
    return ''
  }

  return $route.meta?.title || defaultTitleText
})
const toggleLeftDrawer = (): void => {
  leftDrawerOpen.value = !leftDrawerOpen.value
}

onMounted(() => {
  if (userStore.isLoggedIn) {
    void userStore.fetchCurrentUser().catch(() => undefined)
  }
})
</script>
<style lang="scss" scoped>
.q-page {
  background-color: #f0f0f5;
}
.header {
  height: 75px;
  background-color: #ffffff;
  border-block-end: 1px solid #e9edf4;

  &-image {
    height: 100%;
    z-index: -1;
    opacity: .2;
    filter: grayscale(100%);
  }
}
.logo-wrap {
  height: 75px;
  border-block-end: 1px solid #e9edf4;
  border-inline-end: 1px solid #e9edf4;
}
.logo {
  height: 75px;
}
</style>
