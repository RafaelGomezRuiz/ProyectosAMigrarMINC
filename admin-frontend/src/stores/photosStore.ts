import { defineStore } from 'pinia'
import apiClient from '../api/axios'

export type Photo = {
  id: number
  album_id: number
  title: string
  description?: string | null
  path: string
  url?: string
  uploaded_at?: string
  created_at?: string
}

export type Paginated<T> = {
  current_page: number
  data: T[]
  from: number | null
  last_page: number
  per_page: number
  to: number | null
  total: number
}

export const usePhotosStore = defineStore('photos', {
  state: () => ({
    loading: false,
    items: [] as Photo[],
    page: 1,
    perPage: 24,
    total: 0,
    lastPage: 1,
    currentAlbumId: null as number | null,
  }),

  actions: {
    async fetchByAlbum(albumId: number, page = 1, perPage = 24) {
      this.loading = true
      this.currentAlbumId = albumId
      this.page = page
      this.perPage = perPage

      try {
        const res = await apiClient.get(`/admin/albums/${albumId}/photos`, {
          params: { page, per_page: perPage },
        })

        const p: Paginated<Photo> = res.data?.data
        this.items = p?.data || []
        this.total = p?.total || 0
        this.lastPage = p?.last_page || 1
        return p
      } finally {
        this.loading = false
      }
    },

    async uploadPhoto(payload: { album_id: number; title: string; description?: string; file: File }) {
      const form = new FormData()
      form.append('album_id', String(payload.album_id))
      form.append('title', payload.title)
      if (payload.description) form.append('description', payload.description)
      form.append('file', payload.file)

      const res = await apiClient.post('/admin/photos', form, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })

      if (this.currentAlbumId === payload.album_id) {
        await this.fetchByAlbum(payload.album_id, 1, this.perPage)
      }

      return res.data?.data as Photo
    },

    async uploadMany(payload: {
      album_id: number
      files: File[]
      defaultTitle?: string
      defaultDescription?: string
    }) {
      // Subida en paralelo (si quieres limitar concurrencia, te lo ajusto)
      const tasks = payload.files.map(async (file) => {
        const form = new FormData()
        form.append('album_id', String(payload.album_id))

        const title = payload.defaultTitle?.trim()
          ? payload.defaultTitle.trim()
          : file.name.replace(/\.[^/.]+$/, '')

        form.append('title', title)
        if (payload.defaultDescription) form.append('description', payload.defaultDescription)
        form.append('file', file)

        return apiClient.post('/admin/photos', form, {
          headers: { 'Content-Type': 'multipart/form-data' },
        })
      })

      await Promise.all(tasks)

      if (this.currentAlbumId === payload.album_id) {
        await this.fetchByAlbum(payload.album_id, 1, this.perPage)
      }
    },

    async updatePhoto(
      photoId: number,
      payload: { album_id?: number; title?: string; description?: string | null; file?: File | null }
    ) {
      // Update con multipart POST (para soportar file)
      const form = new FormData()
      if (payload.album_id !== undefined) form.append('album_id', String(payload.album_id))
      if (payload.title !== undefined) form.append('title', payload.title)
      if (payload.description !== undefined) form.append('description', payload.description ?? '')
      if (payload.file) form.append('file', payload.file)

      const res = await apiClient.post(`/admin/photos/${photoId}`, form, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })

      if (this.currentAlbumId) {
        await this.fetchByAlbum(this.currentAlbumId, this.page, this.perPage)
      }

      return res.data?.data as Photo
    },

    async deletePhoto(photoId: number) {
      await apiClient.delete(`/admin/photos/${photoId}`)
      if (this.currentAlbumId) {
        await this.fetchByAlbum(this.currentAlbumId, this.page, this.perPage)
      }
    },
  },
})
