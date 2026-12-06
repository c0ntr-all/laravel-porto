import { IJsonApiResponse } from 'src/types'
import { IGameAchievement } from 'src/types/Game'
import { mapResponse } from 'src/utils/jsonApiMapper'

function toNullableString(value: unknown): string | null {
  if (value === null || value === undefined || value === '') {
    return null
  }

  return String(value)
}

function toBoolean(value: unknown): boolean {
  return value === true || value === 1 || value === '1'
}

export function normalizeGameAchievement(raw: Record<string, unknown>): IGameAchievement {
  return {
    id: String(raw.id),
    game_id: String(raw.game_id ?? ''),
    steam_internal_name: String(raw.steam_internal_name ?? ''),
    steam_localized_name: String(raw.steam_localized_name ?? ''),
    steam_localized_desc: toNullableString(raw.steam_localized_desc),
    steam_icon: toNullableString(raw.steam_icon),
    steam_icon_gray: toNullableString(raw.steam_icon_gray),
    steam_hidden: toBoolean(raw.steam_hidden),
    steam_player_percent_unlocked: toNullableString(raw.steam_player_percent_unlocked)
  }
}

export function mapGameAchievementsResponse(response: IJsonApiResponse): IGameAchievement[] {
  return mapResponse(response).map(normalizeGameAchievement)
}
