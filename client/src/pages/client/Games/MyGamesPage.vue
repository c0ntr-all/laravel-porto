<template>
  <q-card class="q-mb-md" flat>
    <q-tabs
      align="left"
      no-caps
      outside-arrows
      mobile-arrows
    >
      <q-route-tab
        exact
        :to="{ name: 'games-profile' }"
        label="Профиль"
      />
      <q-route-tab
        exact
        :to="{ name: 'games-library' }"
        label="Библиотека"
      />
    </q-tabs>
  </q-card>

  <router-view />
</template>

<script lang="ts" setup>
</script>
