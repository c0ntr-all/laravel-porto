<template>
  <section class="steam-profile">
    <h1 class="steam-profile__title">Профиль</h1>

    <div v-if="store.isLoading && !store.loaded" class="steam-profile__loading">
      <q-skeleton type="text" width="240px" />
      <q-skeleton type="rect" height="40px" width="320px" />
    </div>

    <template v-else>
      <div class="steam-profile__field">
        <div class="steam-profile__label">Steam Id</div>

        <div v-if="editing" class="steam-profile__edit">
          <q-input
            v-model="draft"
            outlined
            dense
            hide-bottom-space
            placeholder="7656119..."
            :disable="store.isSaving"
            @keyup.enter="save"
          />
          <q-btn
            unelevated
            no-caps
            color="primary"
            label="Save"
            :loading="store.isSaving"
            @click="save"
          />
        </div>

        <div v-else class="steam-profile__saved">
          <span>{{ store.profile?.steamId }}</span>
          <q-btn
            flat
            round
            dense
            icon="edit"
            aria-label="Редактировать Steam ID"
            @click="startEdit"
          />
        </div>
      </div>

      <q-btn
        v-if="store.hasSteamId && !editing"
        class="steam-profile__load"
        unelevated
        no-caps
        color="primary"
        label="Подгрузить данные профиля"
        :loading="store.isImporting"
        @click="store.importProfile()"
      />

      <div v-if="store.profileLoaded && store.profile" class="steam-profile__card">
        <img
          v-if="store.profile.avatarFull"
          class="steam-profile__avatar"
          :src="store.profile.avatarFull"
          :alt="store.profile.personaName"
        >
        <div>
          <div class="steam-profile__name">{{ store.profile.personaName || 'Без имени' }}</div>
          <div class="steam-profile__meta">Дата создания: {{ createdAt }}</div>
          <div class="steam-profile__meta">Количество игр: {{ gameCount }}</div>
        </div>
      </div>
    </template>
  </section>
</template>

<script lang="ts" setup>
import { computed, onMounted, ref } from 'vue'
import { Notify } from 'quasar'
import { useSteamProfileStore } from 'src/stores/modules/steamProfileStore'
import { isSteamId64 } from 'src/utils/game'

const store = useSteamProfileStore()
const editing = ref(true)
const draft = ref('')

const createdAt = computed(() => {
  const value = store.profile?.timeCreated

  if (!value) {
    return 'не указана'
  }

  const parsed = new Date(value.replace(' ', 'T'))

  if (Number.isNaN(parsed.getTime())) {
    return value
  }

  return new Intl.DateTimeFormat('ru-RU', {
    day: 'numeric',
    month: 'long',
    year: 'numeric'
  }).format(parsed)
})

const gameCount = computed(() => (
  store.profile?.gameCount == null ? '—' : String(store.profile.gameCount)
))

function startEdit(): void {
  draft.value = store.profile?.steamId ?? ''
  editing.value = true
}

async function save(): Promise<void> {
  const steamId = draft.value.trim()

  if (!isSteamId64(steamId)) {
    Notify.create({
      type: 'negative',
      message: 'Steam ID должен состоять из 17 цифр и начинаться с 7656119.'
    })
    return
  }

  const saved = await store.save(steamId)

  if (saved) {
    editing.value = false
  }
}

onMounted(async () => {
  if (!store.loaded) {
    await store.load()
  }

  draft.value = store.profile?.steamId ?? ''
  editing.value = !store.hasSteamId
})
</script>

<style lang="scss" scoped>
.steam-profile {
  &__title {
    margin: 0 0 1.25rem;
    font-size: 2rem;
    line-height: 1.2;
    font-weight: 700;
    color: #282f53;
  }

  &__loading {
    display: grid;
    gap: 12px;
    max-width: 420px;
  }

  &__label {
    margin-bottom: 8px;
    color: #777a8f;
    font-size: 14px;
  }

  &__edit {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    max-width: 460px;

    .q-input {
      flex: 1 1 220px;
    }
  }

  &__saved {
    display: flex;
    align-items: center;
    gap: 4px;
    color: #282f53;
    font-size: 16px;
    font-weight: 600;
  }

  &__load {
    margin-top: 16px;
  }

  &__card {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-top: 1.5rem;
  }

  &__avatar {
    width: 96px;
    height: 96px;
    border-radius: 8px;
    object-fit: cover;
    background: #ececf4;
  }

  &__name {
    font-size: 1.25rem;
    font-weight: 700;
    color: #282f53;
  }

  &__meta {
    margin-top: 4px;
    color: #777a8f;
  }
}
</style>
