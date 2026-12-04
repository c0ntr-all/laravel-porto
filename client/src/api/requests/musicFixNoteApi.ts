import { api } from 'src/boot/axios'
import { IJsonApiResponse } from 'src/types'

export type MusicFixNoteKind = 'artists' | 'albums' | 'tracks'

export const musicFixNoteApi = {
  async save(kind: MusicFixNoteKind, id: string, note: string | null): Promise<IJsonApiResponse> {
    const response = await api.patch(`v1/music/${kind}/${id}/fix-note`, { note })

    return response.data
  }
}
