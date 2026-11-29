<template>
  <div class="album-row">
    <router-link
      :to="albumPath"
      class="album-row__cover"
    >
      <q-img
        v-if="album.image"
        :src="album.image"
        :alt="album.name"
        ratio="1"
        class="album-row__image"
      />
      <div v-else class="album-row__placeholder">
        <q-icon name="album" size="20px" color="grey-5" />
      </div>
    </router-link>

    <div class="album-row__body">
      <router-link
        :to="albumPath"
        class="album-row__name"
        :title="album.name"
      >
        {{ album.name }}
      </router-link>

      <div class="album-row__meta">
        <span v-if="year" class="album-row__year">{{ year }}</span>
        <MusicAlbumMetaChips
          :album-type="album.album_type"
          :edition="album.edition"
        />
      </div>

      <div v-if="visibleTags.length" class="album-row__tags q-gutter-xs">
        <q-chip
          v-for="tag in visibleTags"
          :key="tag.id"
          size="sm"
          color="primary"
          text-color="primary"
          outline
          dense
        >
          {{ tag.name }}
        </q-chip>
        <q-chip
          v-if="hiddenTagsCount"
          size="sm"
          color="grey-4"
          text-color="grey-8"
          dense
        >
          +{{ hiddenTagsCount }}
        </q-chip>
      </div>
    </div>
  </div>
</template>

<script lang="ts" setup>
import { computed } from 'vue'
import { albumYear } from 'src/utils/albumDate'
import MusicAlbumMetaChips from 'src/components/client/Music/MusicAlbumMetaChips.vue'
import { IAlbum } from 'src/types'

const props = defineProps<{
  album: IAlbum
}>()

const albumPath = computed(() => `/music/albums/${props.album.id}`)
const year = computed(() => albumYear(props.album.date))
const visibleTags = computed(() => (props.album.tags ?? []).slice(0, 4))
const hiddenTagsCount = computed(() => Math.max((props.album.tags ?? []).length - 4, 0))
</script>

<style lang="scss" scoped>
.album-row {
  display: grid;
  grid-template-columns: 64px minmax(0, 1fr);
  align-items: start;
  gap: 12px;
  min-height: 64px;
  padding: 10px 4px;
  border-bottom: 1px solid rgba(0, 0, 0, 0.08);

  &:last-child {
    border-bottom: none;
  }

  &__cover {
    display: block;
    width: 64px;
    height: 64px;
    overflow: hidden;
    border-radius: 4px;
    background: #f0f2f5;
    text-decoration: none;
  }

  &__image {
    width: 100%;
    height: 100%;
  }

  &__placeholder {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
  }

  &__body {
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 4px;
  }

  &__name {
    min-width: 0;
    color: #222;
    font-size: 0.95rem;
    font-weight: 500;
    line-height: 1.3;
    text-decoration: none;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;

    &:hover {
      color: $primary;
    }
  }

  &__meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px 8px;
  }

  &__year {
    color: #777;
    font-size: 0.85rem;
  }

  &__tags {
    display: flex;
    flex-wrap: wrap;
  }
}
</style>
