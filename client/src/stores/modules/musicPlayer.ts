import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { api } from 'src/boot/axios'
import { getAccessToken } from 'src/services/auth-session'
import { handleApiError } from 'src/utils/jsonapi'
import { audioEngine, type AudioBufferedRange } from 'src/services/audio-engine'
import { formatPlaybackTime, parseDuration } from 'src/utils/playbackTime'
import { formatTrackArtist } from 'src/api/mappers/Music/track.mapper'
import {
  MUSIC_SCROBBLE_PERCENT_DEFAULT,
  MUSIC_SCROBBLE_PERCENT_MAX,
  MUSIC_SCROBBLE_PERCENT_MIN,
  useSettingsStore
} from 'src/stores/modules/settingsStore'
import { ITrack } from 'src/types'

export type RepeatMode = 'off' | 'all' | 'one'
export type PlaybackStatus = 'idle' | 'loading' | 'playing' | 'paused' | 'stopped'

interface PlayerPreferences {
  volume: number
  muted: boolean
  shuffle: boolean
  repeat: RepeatMode
}

const PREFERENCES_KEY = 'home-portal.music-player'
const QUEUE_KEY = 'home-portal.music-player.queue'
const DEFAULT_VOLUME = 0.7
const SEEK_STEP_SECONDS = 10
const PREVIOUS_RESTART_SECONDS = 3
const REPEAT_ORDER: RepeatMode[] = ['off', 'all', 'one']

interface PersistedQueue {
  tracks: ITrack[]
  currentTrackId: string | null
}

function getTrackAudioSrc(track: ITrack): string {
  const withLink = track as ITrack & { link?: string }
  if (withLink.link) {
    return withLink.link
  }

  const url = `${process.env.host}/v1/music/tracks/${track.id}/play`
  const token = getAccessToken()

  if (!token) {
    return url
  }

  return `${url}?access_token=${encodeURIComponent(token)}`
}

function enrichTrack(track: ITrack): ITrack {
  const artist = formatTrackArtist(track)
  const artists = Array.isArray(track.artists) ? [...track.artists] : track.artists

  return {
    ...track,
    artists,
    artist
  }
}

function cloneTracks(tracks: ITrack[]): ITrack[] {
  return tracks.map(track => enrichTrack(track))
}

function isSameTrackList(left: ITrack[], right: ITrack[]): boolean {
  if (left.length !== right.length) {
    return false
  }

  return left.every((track, index) => track.id === right[index].id)
}

function shuffleTracks(tracks: ITrack[], currentId?: string | null): ITrack[] {
  const pool = currentId ? tracks.filter(track => track.id !== currentId) : [...tracks]

  for (let index = pool.length - 1; index > 0; index--) {
    const randomIndex = Math.floor(Math.random() * (index + 1))
    const current = pool[index]
    pool[index] = pool[randomIndex]
    pool[randomIndex] = current
  }

  if (!currentId) {
    return pool
  }

  const currentTrack = tracks.find(track => track.id === currentId)
  return currentTrack ? [currentTrack, ...pool] : pool
}

function readPreferences(): PlayerPreferences {
  const defaults: PlayerPreferences = {
    volume: DEFAULT_VOLUME,
    muted: false,
    shuffle: false,
    repeat: 'off'
  }

  if (typeof window === 'undefined') {
    return defaults
  }

  try {
    const raw = localStorage.getItem(PREFERENCES_KEY)
    if (!raw) {
      return defaults
    }

    const parsed = JSON.parse(raw) as Partial<PlayerPreferences>
    const volume = typeof parsed.volume === 'number' ? parsed.volume : defaults.volume

    return {
      volume: Math.min(Math.max(volume, 0), 1),
      muted: Boolean(parsed.muted),
      shuffle: Boolean(parsed.shuffle),
      repeat: REPEAT_ORDER.includes(parsed.repeat as RepeatMode)
        ? parsed.repeat as RepeatMode
        : defaults.repeat
    }
  } catch {
    return defaults
  }
}

function writePreferences(preferences: PlayerPreferences): void {
  if (typeof window === 'undefined') {
    return
  }

  localStorage.setItem(PREFERENCES_KEY, JSON.stringify(preferences))
}

function readPersistedQueue(): PersistedQueue | null {
  if (typeof window === 'undefined') {
    return null
  }

  try {
    const raw = localStorage.getItem(QUEUE_KEY)
    if (!raw) {
      return null
    }

    const parsed = JSON.parse(raw) as Partial<PersistedQueue>
    if (!Array.isArray(parsed.tracks) || !parsed.tracks.length) {
      return null
    }

    const tracks = parsed.tracks
      .filter((track): track is ITrack => (
        Boolean(track) &&
        typeof track === 'object' &&
        typeof track.id === 'string' &&
        typeof track.name === 'string'
      ))
      .map(track => enrichTrack(track))

    if (!tracks.length) {
      return null
    }

    const currentTrackId = typeof parsed.currentTrackId === 'string'
      ? parsed.currentTrackId
      : null

    return {
      tracks,
      currentTrackId: currentTrackId && tracks.some(track => track.id === currentTrackId)
        ? currentTrackId
        : tracks[0]?.id ?? null
    }
  } catch {
    return null
  }
}

function writePersistedQueue(queueState: PersistedQueue | null): void {
  if (typeof window === 'undefined') {
    return
  }

  if (!queueState || !queueState.tracks.length) {
    localStorage.removeItem(QUEUE_KEY)
    return
  }

  localStorage.setItem(QUEUE_KEY, JSON.stringify({
    tracks: queueState.tracks.map(track => ({
      id: track.id,
      name: track.name,
      credits: track.credits ?? null,
      image: track.image,
      duration: track.duration,
      rate: track.rate ?? 0,
      artist: track.artist,
      number: track.number,
      cd: track.cd ?? null,
      artists: track.artists,
      album: track.album ?? null
    })),
    currentTrackId: queueState.currentTrackId
  }))
}

function readScrobblePercent(): number {
  try {
    const percent = useSettingsStore().settings.music.scrobblePercent
    if (!Number.isFinite(percent)) {
      return MUSIC_SCROBBLE_PERCENT_DEFAULT
    }

    return Math.min(
      MUSIC_SCROBBLE_PERCENT_MAX,
      Math.max(MUSIC_SCROBBLE_PERCENT_MIN, percent)
    )
  } catch {
    return MUSIC_SCROBBLE_PERCENT_DEFAULT
  }
}

function getScrobbleThreshold(duration: number): number {
  if (!Number.isFinite(duration) || duration <= 0) {
    return 30
  }

  return Math.max(duration * (readScrobblePercent() / 100), 0.1)
}

export const useMusicPlayer = defineStore('musicPlayer', () => {
  const preferences = readPreferences()

  const currentTrack = ref<ITrack | null>(null)
  const originalPlaylist = ref<ITrack[]>([])
  const queue = ref<ITrack[]>([])
  const currentIndex = ref(-1)
  const status = ref<PlaybackStatus>('idle')
  const currentTime = ref(0)
  const duration = ref(0)
  const volume = ref(preferences.volume)
  const muted = ref(preferences.muted)
  const shuffleEnabled = ref(preferences.shuffle)
  const repeatMode = ref<RepeatMode>(preferences.repeat)
  const isScrobbled = ref(false)
  const listenedSeconds = ref(0)
  const bufferedRanges = ref<AudioBufferedRange[]>([])

  let initialized = false
  let scrobbleInFlight = false
  let lastTimeUpdate = 0
  let persistQueueEnabled = true

  function persistQueue(): void {
    if (!persistQueueEnabled) {
      return
    }

    writePersistedQueue(
      originalPlaylist.value.length
        ? {
            tracks: originalPlaylist.value,
            currentTrackId: currentTrack.value?.id ?? null
          }
        : null
    )
  }

  function restorePersistedQueue(): void {
    const saved = readPersistedQueue()
    if (!saved) {
      return
    }

    persistQueueEnabled = false
    applyQueue(saved.tracks, saved.currentTrackId)

    const restored = saved.currentTrackId
      ? saved.tracks.find(track => track.id === saved.currentTrackId) ?? saved.tracks[0]
      : saved.tracks[0]

    if (restored) {
      currentTrack.value = enrichTrack(restored)
      resetProgress(restored)
      status.value = 'paused'
      updateMediaSession()
    }

    persistQueueEnabled = true
  }

  const playlist = computed(() => queue.value)
  const hasTrack = computed(() => currentTrack.value !== null)
  const isPlaying = computed(() => status.value === 'playing')
  const isPaused = computed(() => status.value === 'paused' || status.value === 'stopped')
  const progress = computed(() => (
    duration.value > 0 ? (currentTime.value / duration.value) * 100 : 0
  ))
  const timePassed = computed(() => formatPlaybackTime(currentTime.value))
  const timeTotal = computed(() => formatPlaybackTime(duration.value))
  const trackTitle = computed(() => {
    if (!currentTrack.value) {
      return 'No track selected'
    }

    const artist = formatTrackArtist(currentTrack.value) || 'Unknown artist'
    return `${artist} - ${currentTrack.value.name}`
  })
  const hasPrevious = computed(() => (
    queue.value.length > 0 && (currentIndex.value > 0 || repeatMode.value === 'all')
  ))
  const hasNext = computed(() => (
    queue.value.length > 0 && (
      currentIndex.value < queue.value.length - 1 ||
      repeatMode.value === 'all'
    )
  ))
  const volumePercent = computed(() => Math.round(volume.value * 100))
  const currentArtist = computed(() => (
    currentTrack.value ? (formatTrackArtist(currentTrack.value) || 'Unknown artist') : ''
  ))
  const bufferedPercents = computed(() => {
    if (duration.value <= 0) {
      return []
    }

    return bufferedRanges.value.map(range => ({
      start: (range.start / duration.value) * 100,
      end: (range.end / duration.value) * 100
    }))
  })
  const scrobbleProgress = computed(() => {
    if (isScrobbled.value) {
      return 100
    }

    if (!hasTrack.value || duration.value <= 0) {
      return 0
    }

    const threshold = getScrobbleThreshold(duration.value)
    if (threshold <= 0) {
      return 0
    }

    return Math.min(100, (listenedSeconds.value / threshold) * 100)
  })

  function isIgnorablePlaybackError(error: unknown): boolean {
    return error instanceof DOMException && (
      error.name === 'AbortError' ||
      error.name === 'NotAllowedError'
    )
  }

  function notifyPlaybackError(error: unknown): void {
    if (isIgnorablePlaybackError(error)) {
      return
    }

    handleApiError(error)
  }

  function persistPreferences(): void {
    writePreferences({
      volume: volume.value,
      muted: muted.value,
      shuffle: shuffleEnabled.value,
      repeat: repeatMode.value
    })
  }

  function syncIndex(trackId?: string | null): void {
    const id = trackId ?? currentTrack.value?.id
    if (!id) {
      currentIndex.value = queue.value.length ? 0 : -1
      return
    }

    const index = queue.value.findIndex(track => track.id === id)
    currentIndex.value = index
  }

  function resetProgress(track?: ITrack | null): void {
    currentTime.value = 0
    duration.value = track ? parseDuration(track.duration) : 0
  }

  function updateMediaSession(): void {
    if (typeof navigator === 'undefined' || !('mediaSession' in navigator)) {
      return
    }

    if (!currentTrack.value) {
      navigator.mediaSession.metadata = null
      navigator.mediaSession.playbackState = 'none'
      return
    }

    navigator.mediaSession.metadata = new MediaMetadata({
      title: currentTrack.value.name,
      artist: formatTrackArtist(currentTrack.value) || 'Unknown artist',
      artwork: currentTrack.value.image
        ? [{ src: currentTrack.value.image, sizes: '512x512', type: 'image/jpeg' }]
        : []
    })
    navigator.mediaSession.playbackState = isPlaying.value ? 'playing' : 'paused'
  }

  function bindMediaSessionHandlers(): void {
    if (typeof navigator === 'undefined' || !('mediaSession' in navigator)) {
      return
    }

    const bind = (
      action: 'play' | 'pause' | 'stop' | 'previoustrack' | 'nexttrack' | 'seekbackward' | 'seekforward' | 'seekto',
      handler: (details: { seekOffset?: number; seekTime?: number }) => void
    ) => {
      try {
        navigator.mediaSession.setActionHandler(action, handler)
      } catch {
        // Not every browser supports every media session action.
      }
    }

    bind('play', () => { play() })
    bind('pause', () => { pause() })
    bind('stop', () => { stop() })
    bind('previoustrack', () => { previous() })
    bind('nexttrack', () => { next() })
    bind('seekbackward', details => { seekBy(-(details.seekOffset ?? SEEK_STEP_SECONDS)) })
    bind('seekforward', details => { seekBy(details.seekOffset ?? SEEK_STEP_SECONDS) })
    bind('seekto', details => {
      if (typeof details.seekTime === 'number') {
        seek(details.seekTime)
      }
    })
  }

  function getListenedProgress(): number {
    if (duration.value <= 0) {
      return 0
    }

    const ratio = listenedSeconds.value / duration.value
    if (!Number.isFinite(ratio) || ratio <= 0) {
      return 0
    }

    return Math.min(100, Math.round(ratio * 10000) / 100)
  }

  async function scrobbleCurrentTrack(): Promise<void> {
    const track = currentTrack.value
    if (!track || isScrobbled.value || scrobbleInFlight) {
      return
    }

    scrobbleInFlight = true

    try {
      await api.post('v1/music/history', {
        track_id: Number(track.id),
        progress: getListenedProgress()
      })
      isScrobbled.value = true
    } catch (error) {
      handleApiError(error)
    } finally {
      scrobbleInFlight = false
    }
  }

  function resetScrobbleState(): void {
    isScrobbled.value = false
    scrobbleInFlight = false
    listenedSeconds.value = 0
    lastTimeUpdate = 0
  }

  function maybeScrobble(): void {
    if (isScrobbled.value || duration.value <= 0) {
      return
    }

    if (listenedSeconds.value >= getScrobbleThreshold(duration.value)) {
      void scrobbleCurrentTrack()
    }
  }

  function applyQueue(tracks: ITrack[], currentId?: string | null): void {
    originalPlaylist.value = cloneTracks(tracks)
    queue.value = shuffleEnabled.value
      ? shuffleTracks(originalPlaylist.value, currentId)
      : cloneTracks(tracks)
    syncIndex(currentId)
    persistQueue()
  }

  async function loadAndPlay(track: ITrack): Promise<void> {
    init()
    currentTrack.value = enrichTrack(track)
    resetScrobbleState()
    resetProgress(track)
    bufferedRanges.value = []
    status.value = 'loading'
    syncIndex(track.id)
    persistQueue()
    updateMediaSession()
    audioEngine.load(getTrackAudioSrc(track))

    try {
      await audioEngine.play()
      status.value = 'playing'
    } catch (error) {
      status.value = 'paused'
      notifyPlaybackError(error)
    }

    updateMediaSession()
  }

  async function playAt(index: number): Promise<void> {
    const track = queue.value[index]
    if (!track) {
      stop()
      return
    }

    currentIndex.value = index
    await loadAndPlay(track)
  }

  function init(): void {
    if (initialized || typeof window === 'undefined') {
      return
    }

    initialized = true

    audioEngine.on('timeupdate', payload => {
      const nextTime = Number.isFinite(payload.currentTime) ? payload.currentTime : 0

      if (status.value === 'playing' && lastTimeUpdate > 0) {
        const delta = nextTime - lastTimeUpdate
        if (delta > 0 && delta < 1.5) {
          listenedSeconds.value += delta
        }
      }

      lastTimeUpdate = nextTime
      currentTime.value = nextTime
      if (payload.duration > 0) {
        duration.value = payload.duration
      }
      maybeScrobble()
    })
    audioEngine.on('durationchange', payload => {
      if (payload.duration > 0) {
        duration.value = payload.duration
      }
    })
    audioEngine.on('progress', payload => {
      bufferedRanges.value = payload.buffered
      if (payload.duration > 0) {
        duration.value = payload.duration
      }
    })
    audioEngine.on('waiting', () => {
      if (status.value === 'playing') {
        status.value = 'loading'
      }
    })
    audioEngine.on('playing', () => {
      status.value = 'playing'
      updateMediaSession()
    })
    audioEngine.on('play', () => {
      status.value = 'playing'
      updateMediaSession()
    })
    audioEngine.on('pause', () => {
      if (status.value !== 'stopped') {
        status.value = 'paused'
      }
      updateMediaSession()
    })
    audioEngine.on('ended', () => {
      void handleEnded()
    })
    audioEngine.on('error', payload => {
      status.value = 'paused'
      handleApiError(new Error(payload.message))
    })
    audioEngine.on('volumechange', payload => {
      volume.value = payload.volume
      muted.value = payload.muted
      persistPreferences()
    })

    audioEngine.setVolume(volume.value)
    audioEngine.setMuted(muted.value)
    bindMediaSessionHandlers()
  }

  async function play(): Promise<void> {
    init()

    if (!currentTrack.value) {
      const firstTrack = queue.value[0]
      if (!firstTrack) {
        return
      }
      await loadAndPlay(firstTrack)
      return
    }

    if (!audioEngine.src) {
      await loadAndPlay(currentTrack.value)
      return
    }

    try {
      await audioEngine.play()
      status.value = 'playing'
    } catch (error) {
      status.value = 'paused'
      notifyPlaybackError(error)
    }

    updateMediaSession()
  }

  function pause(): void {
    if (status.value === 'stopped') {
      return
    }

    audioEngine.pause()
    status.value = 'paused'
    updateMediaSession()
  }

  async function toggle(): Promise<void> {
    if (isPlaying.value) {
      pause()
      return
    }

    await play()
  }

  function stop(): void {
    status.value = currentTrack.value ? 'stopped' : 'idle'
    audioEngine.stop()
    currentTime.value = 0
    updateMediaSession()
  }

  function clearSession(): void {
    audioEngine.stop()
    currentTrack.value = null
    originalPlaylist.value = []
    queue.value = []
    currentIndex.value = -1
    status.value = 'idle'
    resetProgress()
    resetScrobbleState()
    bufferedRanges.value = []

    if (typeof window !== 'undefined') {
      localStorage.removeItem(QUEUE_KEY)
    }

    updateMediaSession()
  }

  function seek(time: number): void {
    audioEngine.seek(time)
    currentTime.value = audioEngine.currentTime
  }

  function seekBy(delta: number): void {
    seek(currentTime.value + delta)
  }

  function seekBackward(): void {
    seekBy(-SEEK_STEP_SECONDS)
  }

  function seekForward(): void {
    seekBy(SEEK_STEP_SECONDS)
  }

  function seekToProgress(percent: number): void {
    if (duration.value <= 0) {
      return
    }

    seek((percent / 100) * duration.value)
  }

  function setVolume(nextVolume: number): void {
    init()
    volume.value = Math.min(Math.max(nextVolume, 0), 1)
    audioEngine.setVolume(volume.value)
    persistPreferences()
  }

  function setVolumePercent(percent: number): void {
    setVolume(percent / 100)
  }

  function toggleMute(): void {
    init()
    muted.value = !muted.value
    audioEngine.setMuted(muted.value)
    persistPreferences()
  }

  function setPlaylist(tracks: ITrack[], currentId?: string | null): void {
    applyQueue(tracks, currentId ?? currentTrack.value?.id)
  }

  function addToPlaylist(tracks: ITrack[]): void {
    const existingIds = new Set(originalPlaylist.value.map(track => track.id))
    const uniqueTracks = tracks.filter(track => !existingIds.has(track.id))

    if (!uniqueTracks.length) {
      return
    }

    applyQueue([...originalPlaylist.value, ...uniqueTracks], currentTrack.value?.id)
  }

  function clearPlaylist(): void {
    originalPlaylist.value = []
    queue.value = []
    currentIndex.value = -1
    persistQueue()
  }

  async function playTrack(track: ITrack, sourcePlaylist?: ITrack[]): Promise<void> {
    if (sourcePlaylist) {
      setPlaylist(sourcePlaylist, track.id)
    } else if (!queue.value.some(item => item.id === track.id)) {
      applyQueue([track], track.id)
    } else {
      syncIndex(track.id)
    }

    await loadAndPlay(track)
  }

  async function toggleTrack(track: ITrack, sourcePlaylist?: ITrack[]): Promise<void> {
    const isCurrent = currentTrack.value?.id === track.id

    if (sourcePlaylist && !isSameTrackList(originalPlaylist.value, sourcePlaylist)) {
      setPlaylist(sourcePlaylist, track.id)
    } else if (sourcePlaylist && !originalPlaylist.value.some(item => item.id === track.id)) {
      setPlaylist(sourcePlaylist, track.id)
    }

    if (isCurrent) {
      await toggle()
      return
    }

    await playTrack(track)
  }

  async function previous(): Promise<void> {
    if (!queue.value.length) {
      seek(0)
      return
    }

    if (currentTime.value > PREVIOUS_RESTART_SECONDS) {
      seek(0)
      if (status.value === 'stopped') {
        await play()
      }
      return
    }

    if (currentIndex.value > 0) {
      await playAt(currentIndex.value - 1)
      return
    }

    if (repeatMode.value === 'all') {
      await playAt(queue.value.length - 1)
      return
    }

    seek(0)
  }

  async function next(): Promise<void> {
    if (!queue.value.length) {
      stop()
      return
    }

    if (currentIndex.value < queue.value.length - 1) {
      await playAt(currentIndex.value + 1)
      return
    }

    if (repeatMode.value === 'all') {
      await playAt(0)
      return
    }

    stop()
  }

  async function handleEnded(): Promise<void> {
    if (repeatMode.value === 'one') {
      seek(0)
      await play()
      return
    }

    if (currentIndex.value < queue.value.length - 1) {
      await next()
      return
    }

    if (repeatMode.value === 'all' && queue.value.length) {
      await playAt(0)
      return
    }

    stop()
  }

  function toggleShuffle(): void {
    shuffleEnabled.value = !shuffleEnabled.value
    applyQueue(originalPlaylist.value, currentTrack.value?.id)
    persistPreferences()
  }

  function setRepeat(mode: RepeatMode): void {
    repeatMode.value = mode
    persistPreferences()
  }

  function cycleRepeat(): void {
    const index = REPEAT_ORDER.indexOf(repeatMode.value)
    setRepeat(REPEAT_ORDER[(index + 1) % REPEAT_ORDER.length])
  }

  function isCurrentTrack(trackId: string): boolean {
    return currentTrack.value?.id === trackId
  }

  function getTrackRate(trackId: string): number | null {
    if (currentTrack.value?.id === trackId) {
      return currentTrack.value.rate ?? 0
    }

    const queued = queue.value.find(track => track.id === trackId)
    if (queued) {
      return queued.rate ?? 0
    }

    const original = originalPlaylist.value.find(track => track.id === trackId)
    if (original) {
      return original.rate ?? 0
    }

    return null
  }

  function setTrackRate(trackId: string, rate: number): void {
    let changed = false

    const apply = (track: ITrack | null | undefined): void => {
      if (!track || track.id !== trackId || track.rate === rate) {
        return
      }

      track.rate = rate
      changed = true
    }

    apply(currentTrack.value)
    queue.value.forEach(track => apply(track))
    originalPlaylist.value.forEach(track => apply(track))

    if (changed) {
      persistQueue()
    }
  }

  if (typeof window !== 'undefined') {
    init()
    restorePersistedQueue()
  }

  return {
    currentTrack,
    originalPlaylist,
    playlist,
    currentIndex,
    status,
    currentTime,
    duration,
    volume,
    muted,
    shuffleEnabled,
    repeatMode,
    hasTrack,
    isPlaying,
    isPaused,
    progress,
    timePassed,
    timeTotal,
    trackTitle,
    currentArtist,
    bufferedPercents,
    scrobbleProgress,
    isScrobbled,
    hasPrevious,
    hasNext,
    volumePercent,
    init,
    play,
    pause,
    toggle,
    stop,
    clearSession,
    seek,
    seekBy,
    seekBackward,
    seekForward,
    seekToProgress,
    setVolume,
    setVolumePercent,
    toggleMute,
    setPlaylist,
    addToPlaylist,
    clearPlaylist,
    playTrack,
    toggleTrack,
    previous,
    next,
    toggleShuffle,
    setRepeat,
    cycleRepeat,
    isCurrentTrack,
    getTrackRate,
    setTrackRate
  }
})
