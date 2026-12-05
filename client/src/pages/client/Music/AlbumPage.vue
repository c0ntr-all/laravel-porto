<template>
  <AlbumPageSkeleton v-if="loading"/>
  <template v-else>
    <div class="album">
      <div class="album-head q-mb-lg">
        <div class="album-head__left">
          <div class="album-head__image q-mb-md">
            <a :href="album?.image" @click.prevent="showImage = true">
              <img :src="album?.image" alt="">
            </a>
            <MusicCoverLightbox v-model="showImage" :src="album?.image" :alt="album?.name" />
          </div>
          <div class="album-head__actions">
            <q-btn @click="addToPlaylist" icon="playlist_add" dense>
              <q-tooltip anchor="top middle" self="bottom middle" :offset="[5, 5]">
                <span style="font-size: .75rem">Add to playlist</span>
              </q-tooltip>
            </q-btn>
          </div>
        </div>
        <div class="album-head__right">
          <div class="album-head__title" v-if="album">
            <h2 class="album-head__name">{{ album.name }}</h2>
            <MusicFixNoteButton
              kind="albums"
              :entity-id="album.id"
              :note="album.fix_note"
              @saved="album.fix_note = $event"
            />
          </div>
          <div class="album-head__description">
            <p class="album-head__description-item">
              <template
                v-for="(artist, index) in album?.relationships.artists.data"
                :key="artist.id"
              >
                <router-link :to="`/music/artists/${artist.id}`">{{ artist.name }}</router-link>
                <span v-if="album && index < album?.relationships?.artists?.data?.length - 1"> • </span>
              </template>
            </p>
            <p class="album-head__description-item">{{ albumYear(album?.date) }}</p>
            <MusicAlbumMetaChips
              v-if="album"
              class="q-mb-sm"
              :album-type="album.album_type"
              :edition="album.edition"
            />
            <div class="album-head__description-item">
              {{ album?.description }}
            </div>
          </div>
          <div class="album-head__tags">
            <div class="tags-list q-gutter-sm">
              <q-chip
                v-for="tag in album?.relationships.tags.data"
                :key="tag.id"
                color="primary"
                text-color="white"
              >{{ tag.name }}
              </q-chip>
            </div>
          </div>
        </div>
      </div>
      <div class="album-body q-mb-lg bg-white">
        <MusicAlbumTracksList
          v-if="album"
          :key="album.id"
          :tracks="album.relationships.tracks"
          :discs="album.discs"
        />
      </div>
    </div>
    <MusicAlbumVersionsList
      v-if="album"
      :key="album.id"
      :versions="album.relationships.versions"
    />
  </template>
</template>

<script lang="ts" setup>
import { ref, watch } from 'vue'
import { api } from 'src/boot/axios'
import { getIncluded, handleApiError } from 'src/utils/jsonapi'
import { useMusicPlayer } from 'src/stores/modules/musicPlayer'
import AlbumPageSkeleton from 'src/pages/client/Music/AlbumPageSkeleton.vue'
import MusicAlbumVersionsList from 'src/components/client/Music/MusicAlbumVersionsList.vue'
import MusicAlbumTracksList from 'src/components/client/Music/MusicAlbumTracksList.vue'
import { ITrack } from 'src/components/client/Music/types'
import { albumYear } from 'src/utils/albumDate'
import MusicAlbumMetaChips from 'src/components/client/Music/MusicAlbumMetaChips.vue'
import MusicFixNoteButton from 'src/components/client/Music/MusicFixNoteButton.vue'
import MusicCoverLightbox from 'src/components/client/Music/MusicCoverLightbox.vue'
import { IAlbumType } from 'src/types'
import { formatTrackArtist, listTrackArtists } from 'src/api/mappers/Music/track.mapper'
import { normalizeMusicTags } from 'src/api/mappers/Music/tag.mapper'

interface Artist {
  id: string
  name: string
}

interface AlbumVersion {
  id: string
  name: string
  content: string | null
  date: string
  image: string
  edition?: string | null
  album_type?: IAlbumType | null
}

interface Tag {
  id: string
  name: string
  is_base: boolean
}

interface AlbumDisc {
  number: number
  name: string
}

interface Album {
  id: string
  name: string
  image: string
  description: string | null
  fix_note?: string | null
  date: string
  edition?: string | null
  album_type?: IAlbumType | null
  discs: AlbumDisc[]
  relationships: {
    artists: {
      data: Artist[]
    }
    tags: {
      data: Tag[]
    }
    tracks: {
      data: ITrack[]
    }
    versions: {
      data: AlbumVersion[],
      meta: {
        count: number
      }
    }
  }
}

interface RelationshipData {
  type: string
  id: string
}

interface Relationships {
  [key: string]: {
    data: RelationshipData[]
  }
}

interface IncludeItem {
  type: string
  id: string
  attributes: object
}

interface GetAlbumApiResponse {
  data: {
    type: string
    id: string
    attributes: {
      name: string
      image: string
      description: string | null
      fix_note?: string | null
      date: string
      edition?: string | null
      album_type?: IAlbumType | null
    }
    relationships: {
      artists: {
        data: Relationships[]
      }
      tags: {
        data: Relationships[]
      }
      tracks: {
        data: Relationships[]
      }
      versions: {
        data: Relationships[]
        meta: {
          count: number
        }
      }
    }
  },
  included: IncludeItem[]
}

const musicPlayer = useMusicPlayer()

const props = defineProps<{
  id: string
}>()
const loading = ref(true)
const showImage = ref(false)
const album = ref<Album | null>(null)
let albumRequestId = 0

const getAlbum = async (id: string): Promise<void> => {
  if (!id) {
    return
  }

  albumRequestId += 1
  const requestId = albumRequestId
  loading.value = true
  album.value = null

  try {
    const response = await api.get<GetAlbumApiResponse>(`v1/music/albums/${id}`, {
      params: { include: 'artists,tracks,tracks.artists,tracks.tags,tags,versions,parent,discs' }
    })

    if (requestId !== albumRequestId) {
      return
    }

    const responseAlbum = response.data.data
    const artists = getIncluded<Artist>('artists', responseAlbum.relationships, response.data.included) as { data: Artist[] }
    const tracks = getIncluded<ITrack>('tracks.artists', responseAlbum.relationships, response.data.included) as { data: ITrack[] }
    const discs = getIncluded<AlbumDisc>('discs', responseAlbum.relationships, response.data.included) as { data: AlbumDisc[] }
    const albumArtist = artists.data.map(artist => artist.name).filter(Boolean).join(' • ')

    album.value = {
      id: responseAlbum.id,
      discs: discs.data ?? [],
      ...responseAlbum.attributes,
      relationships: {
        artists,
        tags: getIncluded<Tag>('tags', responseAlbum.relationships, response.data.included) as { data: Tag[] },
        tracks: {
          ...tracks,
          data: tracks.data.map(track => {
            const trackArtists = listTrackArtists(track)
            const trackRecord = track as ITrack & {
              relationships?: Record<string, unknown>
            }
            const trackTags = getIncluded<Tag>(
              'tags',
              trackRecord.relationships ?? {},
              response.data.included
            ) as { data: Tag[] }

            return {
              ...track,
              artists: trackArtists,
              tags: normalizeMusicTags(trackTags.data),
              artist: formatTrackArtist({ ...track, artists: trackArtists }, trackArtists.length ? '' : albumArtist)
            }
          })
        },
        versions: {
          ...getIncluded<AlbumVersion>('versions', responseAlbum.relationships, response.data.included) as { data: AlbumVersion[] },
          meta: {
            count: responseAlbum.relationships.versions.meta.count
          }
        }
      }
    }
  } catch (error) {
    if (requestId !== albumRequestId) {
      return
    }
    handleApiError(error)
  } finally {
    if (requestId === albumRequestId) {
      loading.value = false
    }
  }
}

const addToPlaylist = () => {
  if (album.value?.relationships.tracks) {
    musicPlayer.addToPlaylist(album.value.relationships.tracks.data)
  }
}

watch(() => props.id, (id) => {
  void getAlbum(id)
}, { immediate: true })
</script>

<style lang="scss" scoped>
.album-head {
  display: flex;
  column-gap: 1rem;
  padding: 1rem 0 0 0;

  &__image {
    img {
      width: 200px;
      height: 200px;
    }
  }

  &__title {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1rem;
  }

  &__name {
    margin: 0 0 1rem 0;
    font-size: 45px;
    line-height: 45px;
    font-weight: 700;
  }

  &__description {
    margin: 0 0 1rem 0;

    &-item {
      margin-bottom: 1rem;
    }
  }
}

.album-tracks {
  &__header {
    display: flex;
    align-items: center;
    position: relative;
    height: auto;
    min-height: 45px;
    border-bottom: 1px solid #d7d7d7;

    &-number {
      flex: 0 0 40px;
      text-align: center;
    }

    &-name {
      flex: 1 1 100%;
    }

    &-favorite {
      display: flex;
      flex: 1 0 45px;
      justify-content: center;
      margin-right: 15px;
    }
  }
}

.album-year {
  color: #777;
}
</style>
