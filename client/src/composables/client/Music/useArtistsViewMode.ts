import { ArtistsViewModeEnum } from 'src/enums/Music/ArtistsViewModeEnum'
import { usePersistedEnum } from 'src/composables/usePersistedEnum'

const STORAGE_KEY = 'music.artists.viewMode'

export function useArtistsViewMode () {
  const { value: viewMode } = usePersistedEnum<ArtistsViewModeEnum>(
    STORAGE_KEY,
    [ArtistsViewModeEnum.CARD, ArtistsViewModeEnum.ROW],
    ArtistsViewModeEnum.CARD
  )

  return { viewMode }
}
