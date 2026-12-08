import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { AxiosError } from 'axios'
import { mapResponse } from 'src/utils/jsonApiMapper'
import { steamProfileApi } from 'src/api/requests/steamProfileApi'
import { isSteamId64, notifyGameApiError } from 'src/utils/game'

export interface ISteamProfile {
  steamId: string
  personaName: string
  avatarFull: string | null
  timeCreated: string | null
  gameCount: number | null
}

function mapProfile(response: Parameters<typeof mapResponse>[0]): ISteamProfile | null {
  const [raw] = mapResponse(response)

  if (!raw) {
    return null
  }

  return {
    steamId: String(raw.steam_id ?? ''),
    personaName: String(raw.persona_name ?? ''),
    avatarFull: raw.avatar_full ? String(raw.avatar_full) : null,
    timeCreated: raw.time_created ? String(raw.time_created) : null,
    gameCount: raw.game_count == null || raw.game_count === '' ? null : Number(raw.game_count)
  }
}

export const useSteamProfileStore = defineStore('steamProfile', () => {
  const profile = ref<ISteamProfile | null>(null)
  const loaded = ref(false)
  const isLoading = ref(false)
  const isSaving = ref(false)
  const isImporting = ref(false)

  const hasSteamId = computed(() => isSteamId64(profile.value?.steamId ?? ''))
  const profileLoaded = computed(() => {
    const current = profile.value

    if (!current) {
      return false
    }

    return current.personaName !== '' || current.avatarFull !== null || current.gameCount !== null
  })

  async function load(): Promise<void> {
    isLoading.value = true

    try {
      profile.value = mapProfile(await steamProfileApi.getProfile())
    } catch (error) {
      if (error instanceof AxiosError && error.response?.status === 404) {
        profile.value = null
      } else {
        notifyGameApiError(error)
      }
    } finally {
      loaded.value = true
      isLoading.value = false
    }
  }

  async function save(steamId: string): Promise<boolean> {
    isSaving.value = true

    try {
      profile.value = mapProfile(await steamProfileApi.saveSteamId(steamId.trim()))
      return true
    } catch (error) {
      notifyGameApiError(error)
      return false
    } finally {
      isSaving.value = false
    }
  }

  async function importProfile(): Promise<boolean> {
    const steamId = profile.value?.steamId ?? ''

    if (!isSteamId64(steamId)) {
      return false
    }

    isImporting.value = true

    try {
      profile.value = mapProfile(await steamProfileApi.importProfile(steamId))
      return true
    } catch (error) {
      notifyGameApiError(error)
      return false
    } finally {
      isImporting.value = false
    }
  }

  return {
    profile,
    loaded,
    isLoading,
    isSaving,
    isImporting,
    hasSteamId,
    profileLoaded,
    load,
    save,
    importProfile
  }
})
