<template>
  <HistoryRankRow :count="artist.plays_count ?? 0" :max="max">
    <router-link :to="`/music/artists/${artist.id}/albums`" class="history-artist">
      <img
        v-if="artist.image"
        class="history-artist__image"
        :src="artist.image"
        :alt="artist.name"
      >
      <div v-else class="history-artist__image history-artist__image--empty">
        <q-icon name="person" color="grey-6" size="20px" />
      </div>
      <span class="history-artist__name ellipsis">{{ artist.name }}</span>
    </router-link>
  </HistoryRankRow>
</template>

<script lang="ts" setup>
import HistoryRankRow from 'src/components/client/Music/HistoryRankRow.vue'
import { IArtist } from 'src/types'

defineProps<{
  artist: IArtist
  max: number
}>()
</script>

<style lang="scss" scoped>
.history-artist {
  display: flex;
  align-items: center;
  gap: 12px;
  color: inherit;
  text-decoration: none;
}

.history-artist__image {
  width: 48px;
  height: 48px;
  flex: 0 0 48px;
  object-fit: cover;
  border-radius: 8px;
  background: #f3f3f3;
}

.history-artist__image--empty {
  display: flex;
  align-items: center;
  justify-content: center;
}

.history-artist__name {
  font-size: 0.95rem;
  font-weight: 600;
  text-decoration: none;

  &:hover {
    text-decoration: underline;
  }
}
</style>
