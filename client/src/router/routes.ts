import { RouteRecordRaw } from 'vue-router'
import { SidebarSectionEnum } from 'src/enums/Navigation/SidebarSectionEnum'
import { UserRoleEnum } from 'src/enums/User/UserRoleEnum'

const routes: RouteRecordRaw[] = [{
  path: '/',
  redirect: '/dashboard',
  name: 'main',
  component: () => import('layouts/MainLayout.vue'),
  children: [{
    path: '/dashboard',
    component: () => import('pages/client/DashboardPage.vue'),
    meta: {
      title: 'Dashboard',
      icon: 'home',
      menu: true
    },
    name: 'dashboard',
    alias: '/dashboard'
  }, {
    path: '/lifelog',
    component: () => import('pages/client/LifeLogPage.vue'),
    meta: {
      title: 'Life log',
      icon: 'history_edu',
      menu: true
    },
    name: 'lifelog',
    alias: '/lifelog'
  }, {
    path: '/finance',
    component: () => import('layouts/PageLayout.vue'),
    meta: {
      title: 'Финансы',
      icon: 'account_balance_wallet',
      menu: true,
      exact: false
    },
    children: [{
      path: '',
      name: 'finance',
      component: () => import('pages/client/Finance/FinancePage.vue')
    }, {
      path: 'correspondents',
      name: 'finance-correspondents',
      component: () => import('pages/client/Finance/FinanceCorrespondentsPage.vue'),
      meta: {
        title: 'Correspondents',
        icon: 'groups',
        menu: true
      }
    }, {
      path: 'spending-categories',
      name: 'finance-spending-categories',
      component: () => import('pages/client/Finance/FinanceSpendingCategoriesPage.vue'),
      meta: {
        title: 'Виды трат',
        icon: 'sell',
        menu: true
      }
    }]
  }, {
    path: '/notes',
    component: () => import('layouts/PageLayout.vue'),
    meta: {
      title: 'Заметки',
      icon: 'sticky_note_2',
      menu: true,
      exact: false
    },
    children: [{
      path: '',
      name: 'notes',
      component: () => import('pages/client/Notes/NotesPage.vue')
    }, {
      path: ':id',
      name: 'note',
      component: () => import('pages/client/Notes/NotesPage.vue')
    }]
  }, {
    path: '/task-manager',
    component: () => import('pages/client/TaskManager/TaskManagerPage.vue'),
    meta: {
      title: 'Task Manager',
      icon: 'list',
      menu: true,
      exact: false
    },
    name: 'task-manager',
    redirect: { name: 'task-manager-tasks' },
    children: [{
      path: 'tasks',
      name: 'task-manager-tasks',
      component: () => import('components/client/TaskManager/TMTasksTab.vue')
    }, {
      // Legacy deep-link: /task-manager/tasks/:taskId → /task-manager/tasks?open-task=:taskId
      path: 'tasks/:taskId',
      redirect: (to) => ({
        name: 'task-manager-tasks',
        query: {
          ...to.query,
          'open-task': String(Array.isArray(to.params.taskId) ? to.params.taskId[0] : to.params.taskId)
        }
      })
    }, {
      path: 'calendar',
      name: 'task-manager-calendar',
      component: () => import('components/client/TaskManager/TMCalendarTab.vue')
    }, {
      path: 'templates',
      name: 'task-manager-templates',
      component: () => import('components/client/TaskManager/TMTaskTemplatesTab.vue')
    }]
  }, {
    path: '/music',
    component: () => import('layouts/PageLayout.vue'),
    meta: {
      title: 'Music',
      icon: 'music_note',
      menu: true,
      exact: false
    },
    children: [{
      path: '',
      component: () => import('pages/client/Music/MusicPage.vue'),
      name: 'music',
      redirect: { name: 'music-artists' },
      meta: {
        hidePageTitle: true
      },
      children: [{
        path: 'tracks',
        name: 'music-tracks',
        component: () => import('components/client/Music/MusicTabTracks.vue')
      }, {
        path: 'artists',
        name: 'music-artists',
        component: () => import('components/client/Music/MusicTabArtists.vue')
      }, {
        path: 'tags',
        name: 'music-tags',
        component: () => import('components/client/Music/MusicTabTags.vue')
      }]
    }, {
      path: 'playlists',
      name: 'music-playlists',
      component: () => import('components/client/Music/MusicTabPlaylists.vue'),
      meta: {
        title: 'My Playlists',
        icon: 'queue_music',
        menu: true,
        exact: false
      }
    }, {
      path: 'history/:section(artists|albums|tracks)?',
      name: 'music-history',
      component: () => import('components/client/Music/MusicTabHistory.vue'),
      meta: {
        title: 'History',
        icon: 'history',
        menu: true,
        exact: false
      }
    }, {
      path: '/music/tags/:slug',
      component: () => import('pages/client/Music/TagPage.vue'),
      name: 'tag',
      props: true
    }, {
      path: '/music/artists/:id',
      component: () => import('pages/client/Music/ArtistPage.vue'),
      name: 'artist',
      redirect: (to) => {
        const { id } = to.params
        return `/music/artists/${id}/albums`
      },
      props: true,
      meta: {
        title: 'Музыка'
      },
      children: [{
        path: '/music/artists/:id/tracks',
        component: () => import('pages/client/Music/ArtistPage.vue'),
        name: 'artist-tracks',
        props: true
      }, {
        path: '/music/artists/:id/albums',
        component: () => import('pages/client/Music/ArtistPage.vue'),
        name: 'artist-albums',
        props: true
      }, {
        path: '/music/artists/:id/similar',
        component: () => import('pages/client/Music/ArtistPage.vue'),
        name: 'artist-similar',
        props: true
      }]
    }, {
      path: 'tracks/:id',
      name: 'music-track',
      component: () => import('pages/client/Music/TrackPage.vue'),
      props: true,
      meta: {
        hidePageTitle: true
      }
    }, {
      path: '/music/albums/:id',
      component: () => import('pages/client/Music/AlbumPage.vue'),
      name: 'album',
      props: true
    }, {
      path: '/music/playlists/:id',
      component: () => import('pages/client/Music/PlaylistPage.vue'),
      name: 'playlist',
      props: true,
      meta: {
        title: 'Playlists'
      }
    }]
  }, {
    path: '/gallery',
    component: () => import('layouts/PageLayout.vue'),
    meta: {
      title: 'Gallery',
      icon: 'collections',
      menu: true
    },
    children: [{
      path: '/gallery',
      component: () => import('pages/client/Gallery/GalleryPage.vue'),
      name: 'gallery',
      props: true
    }, {
      path: '/gallery/computer',
      component: () => import('pages/client/Gallery/ComputerLibraryPage.vue'),
      name: 'gallery-computer'
    }, {
      path: '/gallery/albums/:id',
      component: () => import('pages/client/Gallery/AlbumPage.vue'),
      name: 'gallery-album',
      props: true
    }]
  }, {
    path: '/movies',
    component: () => import('layouts/PageLayout.vue'),
    meta: {
      title: 'Фильмы',
      icon: 'movie',
      menu: true
    },
    children: [{
      path: '/movies',
      component: () => import('pages/client/Movies/MoviesPage.vue'),
      name: 'movies',
      props: true
    }, {
      path: '/movies/mine',
      component: () => import('pages/client/Movies/MyMoviesPage.vue'),
      name: 'movies-mine',
      meta: {
        title: 'Мои фильмы',
        icon: 'bookmarks',
        menu: true,
        exact: false
      },
      children: [{
        path: 'folders/:id',
        component: () => import('pages/client/Movies/MovieFolderPage.vue'),
        name: 'movie-folder',
        props: true
      }]
    }, {
      path: '/movies/folders/:id',
      redirect: to => ({
        name: 'movie-folder',
        params: { id: to.params.id }
      })
    }, {
      path: '/movies/persons/:id',
      component: () => import('pages/client/Movies/MoviePersonPage.vue'),
      name: 'movie-person',
      props: true
    }, {
      path: '/movies/franchises',
      component: () => import('pages/client/Movies/MovieFranchisesPage.vue'),
      name: 'movies-franchises'
    }, {
      path: '/movies/franchises/:id',
      component: () => import('pages/client/Movies/MovieFranchisePage.vue'),
      name: 'movie-franchise',
      props: true
    }, {
      path: '/movies/:id',
      component: () => import('pages/client/Movies/MoviePage.vue'),
      name: 'movie',
      props: true
    }, {
      path: '/movies/:id/persons',
      component: () => import('pages/client/Movies/MoviePersonsPage.vue'),
      name: 'movie-persons',
      props: true
    }]
  }, {
    path: '/games',
    component: () => import('layouts/PageLayout.vue'),
    meta: {
      title: 'Игры',
      icon: 'sports_esports',
      menu: true
    },
    children: [{
      path: '/games',
      component: () => import('pages/client/Games/GamesPage.vue'),
      name: 'games',
      props: true
    }, {
      path: '/games/my',
      component: () => import('pages/client/Games/MyGamesPage.vue'),
      name: 'games-my',
      meta: {
        title: 'Мои игры',
        icon: 'bookmarks',
        menu: true,
        exact: false
      },
      redirect: { name: 'games-library' },
      children: [{
        path: '/games/my/profile',
        name: 'games-profile',
        component: () => import('pages/client/Games/GamesProfilePage.vue')
      }, {
        path: '/games/my/library',
        name: 'games-library',
        component: () => import('pages/client/Games/GamesLibraryPage.vue')
      }]
    }, {
      path: '/games/:id',
      component: () => import('pages/client/Games/GamePage.vue'),
      name: 'game',
      props: true
    }]
  }, {
    path: '/admin/music',
    component: () => import('pages/admin/Music/AdminMusicPage.vue'),
    meta: {
      title: 'Music Manager',
      icon: 'settings',
      sidebar: SidebarSectionEnum.Admin,
      roles: [UserRoleEnum.Admin]
    },
    name: 'musicmanage',
    alias: '/admin/music'
  }, {
    path: '/admin/movies',
    component: () => import('pages/admin/Movies/AdminMoviesPage.vue'),
    meta: {
      title: 'Movie Manager',
      icon: 'movie_filter',
      sidebar: SidebarSectionEnum.Admin,
      roles: [UserRoleEnum.Admin]
    },
    name: 'moviemanage',
    alias: '/admin/movies'
  }, {
    path: '/admin/games',
    component: () => import('pages/admin/Games/AdminGamesPage.vue'),
    meta: {
      title: 'Games Manager',
      icon: 'sports_esports',
      sidebar: SidebarSectionEnum.Admin,
      roles: [UserRoleEnum.Admin]
    },
    name: 'gamesmanage',
    alias: '/admin/games'
  }, {
    path: '/data-grid',
    component: () => import('pages/client/DataGridPlaygroundPage.vue'),
    meta: {
      title: 'Data Grid',
      icon: 'table_chart'
    },
    name: 'data-grid'
  }, {
    path: '/profile',
    component: () => import('pages/client/ProfilePage.vue'),
    meta: {
      title: 'Профиль'
    },
    name: 'profile'
  }, {
    path: '/notifications',
    component: () => import('pages/client/NotificationsPage.vue'),
    meta: {
      title: 'Оповещения'
    },
    name: 'notifications'
  }, {
    path: '/settings',
    component: () => import('pages/client/SettingsPage.vue'),
    meta: {
      title: 'Настройки'
    },
    name: 'settings',
    redirect: { name: 'settings-dashboard' },
    children: [{
      path: 'dashboard',
      name: 'settings-dashboard',
      component: () => import('components/client/Settings/SettingsDashboardPanel.vue')
    }, {
      path: 'lifelog',
      name: 'settings-lifelog',
      component: () => import('components/client/Settings/SettingsLifelogPanel.vue')
    }, {
      path: 'task-manager',
      name: 'settings-task-manager',
      component: () => import('components/client/Settings/SettingsTaskManagerPanel.vue')
    }, {
      path: 'music',
      name: 'settings-music',
      component: () => import('components/client/Settings/SettingsMusicPanel.vue')
    }, {
      path: 'gallery',
      name: 'settings-gallery',
      component: () => import('components/client/Settings/SettingsGalleryPanel.vue')
    }]
  }]
}, {
  path: '/login',
  component: () => import('layouts/LoginLayout.vue'),
  meta: {
    title: 'Authorization',
    menu: false
  },
  name: 'login',
  alias: '/login'
},
// Always leave this as last one,
// but you can also remove it
{
  path: '/:catchAll(.*)*',
  component: () => import('pages/ErrorNotFound.vue')
}]

export default routes
