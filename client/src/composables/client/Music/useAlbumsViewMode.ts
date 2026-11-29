import { AlbumsViewModeEnum } from 'src/enums/Music/AlbumsViewModeEnum'
import { usePersistedEnum } from 'src/composables/usePersistedEnum'

const STORAGE_KEY = 'music.albums.viewMode'

export function useAlbumsViewMode () {
  const { value: viewMode } = usePersistedEnum<AlbumsViewModeEnum>(
    STORAGE_KEY,
    [AlbumsViewModeEnum.LIST, AlbumsViewModeEnum.BLOCKS],
    AlbumsViewModeEnum.BLOCKS
  )

  return { viewMode }
}
