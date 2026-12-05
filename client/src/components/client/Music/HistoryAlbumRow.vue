<template>
  <HistoryRankRow :count="album.plays_count ?? 0" :max="max">
    <div class="history-album">
      <router-link :to="albumPath" class="history-album__cover-link">
        <img
          v-if="album.image"
          class="history-album__image"
          :src="album.image"
          :alt="album.name"
        >
        <div v-else class="history-album__image history-album__image--empty">
          <q-icon name="album" color="grey-6" size="20px" />
        </div>
      </router-link>
      <div class="history-album__text">
        <router-link :to="albumPath" class="history-album__name ellipsis">{{ album.name }}</router-link>
        <div v-if="album.artists.length" class="history-album__artists ellipsis">
          <template v-for="(artist, index) in album.artists" :key="artist.id">
            <router-link
              class="history-album__artist"
              :to="`/music/artists/${artist.id}/albums`"
            >{{ artist.name }}</router-link>
            <span v-if="index < album.artists.length - 1">, </span>
          </template>
        </div>
      </div>
    </div>
  </HistoryRankRow>
</template>

<script lang="ts" setup>
import { computed } from 'vue'
import HistoryRankRow from 'src/components/client/Music/HistoryRankRow.vue'
import { IAlbum } from 'src/types'

const props = defineProps<{
  album: IAlbum
  max: number
}>()

const albumPath = computed(() => `/music/albums/${props.album.id}`)
</script>

<style lang="scss" scoped>
.history-album {
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
}

.history-album__cover-link {
  flex: 0 0 auto;
}

.history-album__image {
  display: block;
  width: 48px;
  height: 48px;
  object-fit: cover;
  border-radius: 8px;
  background: #f3f3f3;
}

.history-album__image--empty {
  display: flex;
  align-items: center;
  justify-content: center;
}

.history-album__text {
  min-width: 0;
}

.history-album__name {
  display: block;
  color: inherit;
  font-size: 0.95rem;
  font-weight: 700;
  line-height: 1.3;
  text-decoration: none;

  &:hover {
    text-decoration: underline;
  }
}

.history-album__artists {
  margin-top: 2px;
  color: #616161;
  font-size: 0.85rem;
  font-weight: 400;
  line-height: 1.3;
}

.history-album__artist {
  color: inherit;
  text-decoration: none;

  &:hover {
    text-decoration: underline;
  }
}
</style>
