import { IJsonApiResponse } from 'src/types'
import { IGame } from 'src/types/Game'
import { mapResponse } from 'src/utils/jsonApiMapper'
import { normalizeGame } from 'src/api/mappers/Game/game.mapper'

function asRecord(value: unknown): Record<string, unknown> | null {
  if (!value || typeof value !== 'object' || Array.isArray(value)) {
    return null
  }

  return value as Record<string, unknown>
}

export function mapOwnedGamesResponse(response: IJsonApiResponse): IGame[] {
  return mapResponse(response).flatMap((item) => {
    const game = asRecord(item.game)

    if (!game || game.id == null || game.id === '') {
      return []
    }

    return [{
      ...normalizeGame(game),
      achievements_unlocked: item.achievements_unlocked == null ? null : Number(item.achievements_unlocked),
      achievements_total: item.achievements_total == null ? null : Number(item.achievements_total),
      achievements_synced: Boolean(item.achievements_synced_at)
    }]
  })
}
