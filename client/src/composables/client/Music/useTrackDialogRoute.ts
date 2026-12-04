import { computed, ref, watch } from 'vue'
import { LocationQuery, LocationQueryRaw, useRoute, useRouter } from 'vue-router'

export const TRACK_DIALOG_QUERY_KEY = 'track'

function readQueryValue(value: LocationQuery[string]): string | null {
  if (Array.isArray(value)) {
    return value[0] || null
  }

  return value || null
}

function withoutTrackQuery(query: LocationQuery): LocationQueryRaw {
  const next: LocationQueryRaw = { ...query }
  delete next[TRACK_DIALOG_QUERY_KEY]
  return next
}

export function useTrackDialogRoute() {
  const route = useRoute()
  const router = useRouter()
  const closing = ref(false)

  const selectedTrackId = computed(() => {
    if (route.name === 'music-track') {
      return null
    }

    return readQueryValue(route.query[TRACK_DIALOG_QUERY_KEY])
  })

  const isDialogOpen = computed({
    get: () => !closing.value && selectedTrackId.value !== null,
    set: (open: boolean) => {
      if (!open) {
        closeTrack()
      }
    }
  })

  watch(selectedTrackId, (id) => {
    if (!id) {
      closing.value = false
    }
  })

  function closeTrack(): void {
    if (closing.value || !selectedTrackId.value) {
      return
    }

    closing.value = true

    const previous = window.history.state?.back
    const previousUrl = typeof previous === 'string' ? previous : null
    const previousHadTrack = Boolean(
      previousUrl && new URL(previousUrl, window.location.origin).searchParams.has(TRACK_DIALOG_QUERY_KEY)
    )

    if (previousUrl && previousUrl.startsWith('/') && !previousHadTrack) {
      router.back()
      return
    }

    void router.replace({
      name: route.name ?? undefined,
      params: route.params,
      query: withoutTrackQuery(route.query)
    })
  }

  return {
    selectedTrackId,
    isDialogOpen,
    closeTrack
  }
}
