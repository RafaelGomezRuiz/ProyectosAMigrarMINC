import { defineStore } from 'pinia'
import apiClient from '../api/axios'

type Album = {
  id: number
  name: string
  parent_id: number | null
  photos_count?: number
  children_count?: number
}

type Photo = {
  id: number
  album_id: number
  title: string
  description?: string | null
  url?: string
  uploaded_at?: string
  created_at?: string
}

export const useDashboardStore = defineStore('dashboard', {
  state: () => ({
    loading: false,

    // KPIs
    totalAlbums: 0,
    totalRootAlbums: 0,
    totalSubAlbums: 0,
    totalPhotos: 0,
    photosToday: 0,

    // Lists
    latestPhotos: [] as Photo[],
    topAlbums: [] as { id: number; name: string; photos: number; isRoot: boolean }[],
  }),

  actions: {
    async refresh() {
      this.loading = true
      try {
        // Traemos “mucho” para dashboard rápido (si crece mucho, pasamos a un endpoint backend agregado)
        const [albumsRes, photosRes] = await Promise.all([
          apiClient.get('/admin/albums', { params: { per_page: 5000 } }),
          apiClient.get('/admin/photos', { params: { per_page: 200 } }),
        ])

        const albums: Album[] = albumsRes.data?.data?.data || []
        const photos: Photo[] = photosRes.data?.data?.data || []

        // KPI albums
        this.totalAlbums = albums.length
        this.totalRootAlbums = albums.filter(a => a.parent_id == null).length
        this.totalSubAlbums = this.totalAlbums - this.totalRootAlbums

        // KPI photos
        this.totalPhotos = photosRes.data?.data?.total ?? photos.length

        // photosToday
        const today = new Date()
        const isSameDay = (d: Date, t: Date) =>
          d.getFullYear() === t.getFullYear() &&
          d.getMonth() === t.getMonth() &&
          d.getDate() === t.getDate()

        this.photosToday = photos.filter(p => {
          const dtRaw = p.uploaded_at || p.created_at
          if (!dtRaw) return false
          const dt = new Date(dtRaw)
          return isSameDay(dt, today)
        }).length

        // Latest photos
        this.latestPhotos = photos
          .sort((a, b) => {
            const da = new Date(a.uploaded_at || a.created_at || 0).getTime()
            const db = new Date(b.uploaded_at || b.created_at || 0).getTime()
            return db - da
          })
          .slice(0, 12)

        // Top albums (si tu endpoint de albums trae photos_count, perfecto; si no, hacemos estimación por fotos)
        const photosByAlbum = new Map<number, number>()
        for (const p of photos) {
          photosByAlbum.set(p.album_id, (photosByAlbum.get(p.album_id) || 0) + 1)
        }

        this.topAlbums = albums
          .map(a => ({
            id: a.id,
            name: a.name,
            photos: (a.photos_count ?? photosByAlbum.get(a.id) ?? 0),
            isRoot: a.parent_id == null,
          }))
          .sort((x, y) => y.photos - x.photos)
          .slice(0, 8)

      } finally {
        this.loading = false
      }
    },
  },
})
