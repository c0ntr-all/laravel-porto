export interface IGameAchievement {
  id: string
  game_id: string
  steam_internal_name: string
  steam_localized_name: string
  steam_localized_desc: string | null
  steam_icon: string | null
  steam_icon_gray: string | null
  steam_hidden: boolean
  steam_player_percent_unlocked: string | null
}
