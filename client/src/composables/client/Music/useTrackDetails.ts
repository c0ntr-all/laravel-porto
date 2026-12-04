import { computed, ref, watch, type Ref } from 'vue'
import { trackApi } from 'src/api/requests/trackApi'
import { mapTrackResponse } from 'src/api/mappers/Music/track.mapper'
import { handleApiError, handleApiSuccess } from 'src/utils/jsonapi'
import { api } from 'src/boot/axios'
import { useMusicPlayer } from 'src/stores/modules/musicPlayer'
import type { ITrack } from 'src/types'

export function formatTrackPlays(count: number): string {
  const abs = Math.abs(count) % 100
  const last = abs % 10
  if (abs > 10 && abs < 20) {
    return `${count} прослушиваний`
  }
  if (last === 1) {
    return `${count} прослушивание`
  }
  if (last >= 2 && last <= 4) {
    return `${count} прослушивания`
  }
  return `${count} прослушиваний`
}

export function useTrackDetails(trackId: Readonly<Ref<string | null>>) {
  const musicPlayer = useMusicPlayer()
  const track = ref<ITrack | null>(null)
  const loading = ref(false)
  const loadError = ref(false)
  let requestId = 0

  const artists = computed(() => track.value?.artists ?? [])
  const cover = computed(() => track.value?.image || track.value?.album?.image || '')
  const isPlaying = computed(() => (
    Boolean(track.value && musicPlayer.isCurrentTrack(track.value.id) && musicPlayer.isPlaying)
  ))
  const playsLabel = computed(() => formatTrackPlays(track.value?.plays_count ?? 0))

  const load = async (id: string): Promise<void> => {
    requestId += 1
    const current = requestId
    loading.value = true
    loadError.value = false

    try {
      const response = await trackApi.getTrack(id)
      if (current !== requestId) {
        return
      }
      track.value = mapTrackResponse(response)
      const savedRate = musicPlayer.getTrackRate(track.value.id)
      if (savedRate !== null) {
        track.value.rate = savedRate
      }
    } catch (error) {
      if (current !== requestId) {
        return
      }
      track.value = null
      loadError.value = true
      handleApiError(error)
    } finally {
      if (current === requestId) {
        loading.value = false
      }
    }
  }

  const listen = (): void => {
    if (!track.value) {
      return
    }
    void musicPlayer.toggleTrack(track.value, [track.value])
  }

  const rateTrack = async (value: number): Promise<void> => {
    if (!track.value) {
      return
    }

    const previous = track.value.rate ?? 0
    track.value.rate = value

    try {
      const response = await api.post(`v1/music/tracks/${track.value.id}/rate`, { rate: value })
      musicPlayer.setTrackRate(track.value.id, value)
      handleApiSuccess(response.data)
    } catch (error) {
      track.value.rate = previous
      musicPlayer.setTrackRate(track.value.id, previous)
      handleApiError(error)
    }
  }

  watch(trackId, (id) => {
    if (!id) {
      requestId += 1
      track.value = null
      loading.value = false
      loadError.value = false
      return
    }
    void load(id)
  }, { immediate: true })

  return {
    track,
    loading,
    loadError,
    artists,
    cover,
    isPlaying,
    playsLabel,
    listen,
    rateTrack
  }
}
