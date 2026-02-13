import { defineStore } from 'pinia'
import apiClient from '../api/axiosPublic' // tu axios baseURL apunta a /api

export type Photo = {
  id: number
  album_id: number
  title: string
  description?: string | null
  url?: string | null
  user_name?: string | null
  uploaded_at?: string | null
}

function normalizePhoto(p: any): Photo {
  return {
    id: Number(p.id),
    album_id: Number(p.album_id ?? 0),
    title: String(p.title ?? p.titulo ?? ''),
    description: (p.description ?? p.descripcion ?? null) as any,
    url: p.url ?? null,
    user_name: p.user_name ?? p.user?.name ?? null,
    uploaded_at: (p.uploaded_at ?? p.created_at ?? null) as any,
  }
}

/**
 * Tu API devuelve:
 * {
 *   data: { current_page, per_page, total, last_page, data: [ ...photos ] },
 *   meta?: { album: ... }
 * }
 */
export const usePublicPhotosStore = defineStore('publicPhotos', {
  state: () => ({
    loading: false as boolean,
    items: [] as Photo[],
    total: 0 as number,
    page: 1 as number,
    perPage: 24 as number,
    lastPage: 1 as number, // ✅ para paginación robusta
  }),

  actions: {
    /**
     * ✅ Todas las fotos (sin álbum)
     * GET /api/public/photos?page=1&per_page=24
     * Mantiene la misma estructura que fetchByAlbum
     */
    async fetchAll(page = 1, perPage = 24) {
      this.loading = true
      try {
        const res = await apiClient.get(`/public/photos`, {
          params: { page, per_page: perPage },
        })

        const paginator = res.data?.data
        const list = Array.isArray(paginator?.data) ? paginator.data : []
        const normalized = list.map(normalizePhoto)

        // aquí NO acumulamos por default (porque es vista paginada)
        this.items = normalized

        this.total = Number(paginator?.total ?? this.items.length)
        this.page = Number(paginator?.current_page ?? page)
        this.perPage = Number(paginator?.per_page ?? perPage)
        this.lastPage = Number(paginator?.last_page ?? 1)
      } finally {
        this.loading = false
      }
    },

    async fetchByAlbum(albumId: number, page = 1, perPage = 24) {
      this.loading = true
      try {
        const res = await apiClient.get(`/public/albums/${albumId}/photos`, {
          params: { page, per_page: perPage },
        })

        // tu payload real:
        const paginator = res.data?.data
        const list = Array.isArray(paginator?.data) ? paginator.data : []
        const normalized = list.map(normalizePhoto)

        if (page === 1) this.items = normalized
        else this.items = [...this.items, ...normalized]

        this.total = Number(paginator?.total ?? this.items.length)
        this.page = Number(paginator?.current_page ?? page)
        this.perPage = Number(paginator?.per_page ?? perPage)
        this.lastPage = Number(paginator?.last_page ?? 1)
      } finally {
        this.loading = false
      }
    },
  },
})
