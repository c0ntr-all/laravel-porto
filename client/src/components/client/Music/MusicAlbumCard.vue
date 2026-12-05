<template>
  <q-card class="album-card" flat>
    <router-link
      :to="albumPath"
      class="album-card__cover-link"
    >
      <div class="album-card__image">
        <img :src="album.image" :alt="album.name">
        <span v-if="typeLabel" class="album-card__type">{{ typeLabel }}</span>
      </div>
    </router-link>
    <q-card-section class="album-card__info">
      <div class="text-h6">
        <router-link :to="albumPath" class="album-card__link">
          <p class="album-card__title" :title="album.name">{{ album.name }}</p>
        </router-link>
      </div>
      <p class="album-card__year">{{ albumYear(album.date) }}</p>
      <MusicAlbumMetaChips :edition="album.edition" />
      <div v-if="visibleTags.length" class="album-card__tags q-gutter-xs q-mt-xs">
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
    </q-card-section>
  </q-card>
</template>

<script lang="ts" setup>
import { computed } from 'vue'
import { albumYear } from 'src/utils/albumDate'
import { formatAlbumTypeLabel } from 'src/utils/albumMeta'
import MusicAlbumMetaChips from 'src/components/client/Music/MusicAlbumMetaChips.vue'
import { IAlbum } from 'src/types'

const props = defineProps<{
  album: IAlbum
}>()

const albumPath = computed(() => `/music/albums/${props.album.id}`)
const typeLabel = computed(() => {
  const type = props.album.album_type
  if (!type) {
    return ''
  }

  return type.label || formatAlbumTypeLabel(type.name)
})
const visibleTags = computed(() => (props.album.tags ?? []).slice(0, 3))
const hiddenTagsCount = computed(() => Math.max((props.album.tags ?? []).length - 3, 0))
</script>

<style lang="scss" scoped>
.album-card {
  width: 100%;
  max-width: 200px;

  &__cover-link {
    display: block;
    color: inherit;
    text-decoration: none;
  }

  &__image {
    position: relative;
    margin-bottom: 5px;

    img, svg {
      display: block;
      width: 200px;
      height: 200px;
      object-fit: cover;
    }
  }

  &__type {
    position: absolute;
    left: 8px;
    bottom: 8px;
    max-width: calc(100% - 16px);
    padding: 5px 9px;
    border-radius: 6px;
    background: rgba(12, 10, 24, 0.78);
    color: #fff;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 0.04em;
    line-height: 1.15;
    text-transform: uppercase;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  &__info {
    padding: 0 8px;
  }

  &__link {
    color: #222;
    text-decoration: none;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;

    &:hover {
      color: $primary;
    }
  }

  &__title {
    margin-bottom: 5px;
    font-size: 14px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  &__year {
    margin-bottom: 5px;
    font-size: 14px;
    color: #777;
  }

  &__tags {
    display: flex;
    flex-wrap: wrap;
  }
}
</style>
