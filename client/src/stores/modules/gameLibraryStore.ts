import { defineStore } from 'pinia'
import { ref } from 'vue'
import { ownedGameApi } from 'src/api/requests/ownedGameApi'
import { mapOwnedGamesResponse } from 'src/api/mappers/Game/ownedGame.mapper'
import { IGame } from 'src/types/Game'
import { notifyGameApiError } from 'src/utils/game'

export const useGameLibraryStore = defineStore('gameLibrary', () => {
  const games = ref<IGame[]>([])
  const isLoading = ref(false)
  const isAdding = ref(false)
  const membership = ref<Record<string, boolean>>({})
  const membershipLoadingId = ref<string | null>(null)

  let listRequestId = 0
  let membershipRequestId = 0

  async function getLibrary(): Promise<void> {
    listRequestId += 1
    isLoading.value = true
    const requestId = listRequestId

    try {
      const response = await ownedGameApi.getOwnedGames()

      if (requestId !== listRequestId) {
        return
      }

      games.value = mapOwnedGamesResponse(response)
      const nextMembership = { ...membership.value }

      for (const game of games.value) {
        nextMembership[game.id] = true
      }

      membership.value = nextMembership
    } catch (error) {
      if (requestId !== listRequestId) {
        return
      }

      notifyGameApiError(error)
    } finally {
      if (requestId === listRequestId) {
        isLoading.value = false
      }
    }
  }

  async function loadMembership(gameId: string): Promise<void> {
    membershipRequestId += 1
    membershipLoadingId.value = gameId
    const requestId = membershipRequestId

    try {
      const response = await ownedGameApi.getOwnedGames({ gameId })

      if (requestId !== membershipRequestId) {
        return
      }

      const owned = mapOwnedGamesResponse(response)

      if (membership.value[gameId] === true) {
        return
      }

      membership.value = {
        ...membership.value,
        [gameId]: owned.some(game => game.id === gameId)
      }
    } catch (error) {
      if (requestId !== membershipRequestId) {
        return
      }

      notifyGameApiError(error)
    } finally {
      if (requestId === membershipRequestId) {
        membershipLoadingId.value = null
      }
    }
  }

  async function addToLibrary(gameId: string): Promise<boolean> {
    if (membership.value[gameId] || isAdding.value) {
      return membership.value[gameId] === true
    }

    isAdding.value = true

    try {
      await ownedGameApi.addOwnedGame(gameId)
      membership.value = {
        ...membership.value,
        [gameId]: true
      }

      return true
    } catch (error) {
      notifyGameApiError(error)
      return false
    } finally {
      isAdding.value = false
    }
  }

  return {
    games,
    isLoading,
    isAdding,
    membership,
    membershipLoadingId,
    getLibrary,
    loadMembership,
    addToLibrary
  }
})
