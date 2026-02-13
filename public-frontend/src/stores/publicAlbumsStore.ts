import { defineStore } from 'pinia'
import apiPublic from '../api/axiosPublic'

export type PublicAlbum = {
  id: number
  name: string
  parent_id: number | null

  created_at?: string | null
  photo_count?: number | null
  cover_url?: string | null
}

function normalizeAlbum(raw: any): PublicAlbum {
  return {
    id: Number(raw.id),
    name: String(raw.name ?? raw.nombre ?? ''),
    parent_id: raw.parent_id ?? raw.parentId ?? raw.parent ?? null,
    created_at: raw.created_at ?? raw.fecha_creacion ?? raw.createdAt ?? null,
    photo_count: raw.photo_count ?? raw.photos_count ?? raw.fotos_count ?? raw.photosCount ?? null,
    cover_url: raw.cover_url ?? raw.cover ?? raw.coverPhotoUrl ?? raw.cover_photo_url ?? null,
  }
}

export const usePublicAlbumsStore = defineStore('publicAlbums', {
  state: () => ({
    loading: false,

    // listado (home)
    items: [] as PublicAlbum[],
    total: 0,
    page: 1,
    perPage: 20,

    // detalle (album)
    current: null as PublicAlbum | null,
    children: [] as PublicAlbum[],
  }),

  actions: {
    async fetchRoots(page = 1, perPage = 20, q?: string, from?: string, to?: string) {
      this.loading = true
      this.page = page
      this.perPage = perPage

      try {
        const res = await apiPublic.get('/public/albums', {
          params: {
            page,
            per_page: perPage,
            q: q || undefined,
            from: from || undefined,
            to: to || undefined,
          },
        })

        const payload = res.data?.data ?? res.data

        // Caso A: Paginado Laravel: { data: [...], total, current_page, per_page }
        if (payload && Array.isArray(payload.data) && (payload.total !== undefined || payload.current_page !== undefined)) {
          this.items = payload.data.map(normalizeAlbum)
          this.total = Number(payload.total ?? this.items.length)
          this.page = Number(payload.current_page ?? page)
          this.perPage = Number(payload.per_page ?? perPage)
          return
        }

        // Caso B: { data: [...] }
        const list = payload?.data ?? payload
        this.items = Array.isArray(list) ? list.map(normalizeAlbum) : []
        this.total = this.items.length
      } finally {
        this.loading = false
      }
    },

    async fetchAlbum(id: number) {
      this.loading = true
      try {
        const res = await apiPublic.get(`/public/albums/${id}`)
        const payload = res.data?.data ?? res.data

        const albumRaw = payload?.album ?? payload?.data?.album ?? payload?.album ?? null
        const childrenRaw = payload?.children ?? payload?.data?.children ?? payload?.children ?? []

        this.current = albumRaw ? normalizeAlbum(albumRaw) : null
        this.children = Array.isArray(childrenRaw) ? childrenRaw.map(normalizeAlbum) : []
      } finally {
        this.loading = false
      }
    },
  },
})
