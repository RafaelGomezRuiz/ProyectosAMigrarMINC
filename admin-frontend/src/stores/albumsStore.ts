import { defineStore } from 'pinia'
import apiClient from '../api/axios'

export type Album = {
  id: number
  name: string
  parent_id: number | null
  created_at?: string
  children_count?: number
  photos_count?: number
}

export type AlbumContents = {
  album: Album
  children: Album[]
  photos: any // lo maneja photosStore con su tipo
}

function toTree(albums: Album[]) {
  // albums viene como lista (children del endpoint). Para árbol completo,
  // armamos roots por parent_id y enlazamos.
  const byId = new Map<number, any>()
  const nodes = albums.map((a) => {
    const node = { key: String(a.id), label: a.name, data: a, children: [] as any[] }
    byId.set(a.id, node)
    return node
  })
  const roots: any[] = []
  for (const node of nodes) {
    const parentId = node.data.parent_id
    if (parentId && byId.has(parentId)) byId.get(parentId).children.push(node)
    else roots.push(node)
  }
  // ordenar alfabético
  const sortRec = (arr: any[]) => {
    arr.sort((x, y) => (x.label || '').localeCompare(y.label || ''))
    arr.forEach((n) => sortRec(n.children))
  }
  sortRec(roots)
  return roots
}

export const useAlbumsStore = defineStore('albums', {
  state: () => ({
    loading: false,
    roots: [] as Album[],
    treeNodes: [] as any[],
    selectedAlbumId: null as number | null,

    // cache de contents por albumId (para no pedir siempre)
    contentsByAlbum: {} as Record<number, AlbumContents | undefined>,
  }),

  getters: {
    selectedAlbum(state): Album | null {
      if (!state.selectedAlbumId) return null
      // buscar en cache rápido
      const c = state.contentsByAlbum[state.selectedAlbumId]
      return c?.album || null
    },
  },

  actions: {
    async fetchRoots() {
      this.loading = true
      try {
        const res = await apiClient.get('/admin/albums', {
          params: { only_roots: true, per_page: 500 },
        })
        // el endpoint paginado devuelve {data: {data: [...]}}
        const items: Album[] = res.data?.data?.data || []
        this.roots = items
      } finally {
        this.loading = false
      }
    },

    async fetchTree() {
      // para armar árbol, traemos todos (si esperas miles, cambiamos a lazy-load por parent)
      this.loading = true
      try {
        const res = await apiClient.get('/admin/albums', { params: { per_page: 5000 } })
        const items: Album[] = res.data?.data?.data || []
        this.treeNodes = toTree(items)
      } finally {
        this.loading = false
      }
    },

    async fetchContents(albumId: number, perPage = 24) {
      this.loading = true
      try {
        const res = await apiClient.get(`/admin/albums/${albumId}/contents`, {
          params: { per_page: perPage },
        })
        const payload = res.data?.data
        this.contentsByAlbum[albumId] = payload
        return payload as AlbumContents
      } finally {
        this.loading = false
      }
    },

    async createAlbum(payload: { name: string; parent_id?: number | null }) {
      const res = await apiClient.post('/admin/albums', payload)
      // refrescar árbol y si aplica contents del padre
      await this.fetchTree()
      if (payload.parent_id) await this.fetchContents(payload.parent_id, 24).catch(() => {})
      return res.data?.data as Album
    },

    async updateAlbum(albumId: number, payload: { name?: string; parent_id?: number | null }) {
      const res = await apiClient.put(`/admin/albums/${albumId}`, payload)
      await this.fetchTree()
      // refrescar caches relevantes
      const c = this.contentsByAlbum[albumId]
      if (c) await this.fetchContents(albumId, 24).catch(() => {})
      return res.data?.data as Album
    },

    async deleteAlbum(albumId: number) {
      await apiClient.delete(`/admin/albums/${albumId}`)
      // limpiar cache
      delete this.contentsByAlbum[albumId]
      if (this.selectedAlbumId === albumId) this.selectedAlbumId = null
      await this.fetchTree()
    },
  },
})
