<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { usePublicAlbumsStore } from '../stores/publicAlbumsStore'

const router = useRouter()
const albumsStore: any = usePublicAlbumsStore()

const q = ref('')
const from = ref<string>('') // yyyy-mm-dd
const to = ref<string>('')   // yyyy-mm-dd

function openAlbum(id: number) {
  router.push({ name: 'Album', params: { id } })
}

function clearFilters() {
  q.value = ''
  from.value = ''
  to.value = ''
}

function parseDate(s?: string | null) {
  if (!s) return null
  const d = new Date(String(s))
  return isNaN(d.getTime()) ? null : d
}

function fmtDate(s?: string | null) {
  return s ? String(s).slice(0, 10) : ''
}

function fmtCount(n?: number | null) {
  if (n === null || n === undefined) return ''
  return `${n} fotos`
}

// Soporta store viejo (roots) o store nuevo (items)
const rawList = computed<any[]>(() => {
  if (Array.isArray(albumsStore.items)) return albumsStore.items
  if (Array.isArray(albumsStore.roots)) return albumsStore.roots
  return []
})

const filteredAlbums = computed(() => {
  const list = rawList.value

  const qq = q.value.trim().toLowerCase()
  const dFrom = from.value ? parseDate(from.value) : null
  const dTo = to.value ? parseDate(to.value) : null

  return list.filter((a: any) => {
    const name = String(a.name ?? a.nombre ?? '').toLowerCase()
    if (qq && !name.includes(qq)) return false

    const created = parseDate(a.created_at ?? a.fecha_creacion ?? a.createdAt)
    if (dFrom && created && created < dFrom) return false
    if (dTo && created && created > dTo) return false

    return true
  })
})

const totalAlbums = computed(() => {
  const t = Number(albumsStore.total ?? 0)
  return t > 0 ? t : filteredAlbums.value.length
})

const perPage = computed(() => Number(albumsStore.perPage ?? albumsStore.per_page ?? 20))
const page = computed(() => Number(albumsStore.page ?? albumsStore.current_page ?? 1))

const totalPages = computed(() => {
  const t = Number(albumsStore.total ?? 0)
  if (t > 0) return Math.max(1, Math.ceil(t / perPage.value))
  return Math.max(1, Math.ceil(filteredAlbums.value.length / perPage.value))
})

const pagedAlbums = computed(() => {
  const hasFilters = !!q.value.trim() || !!from.value || !!to.value
  if (!hasFilters && Array.isArray(albumsStore.items)) return albumsStore.items

  const start = (page.value - 1) * perPage.value
  return filteredAlbums.value.slice(start, start + perPage.value)
})

const pagesToShow = computed(() => {
  const total = totalPages.value
  const cur = page.value
  const out: number[] = []
  const start = Math.max(1, cur - 3)
  const end = Math.min(total, cur + 3)
  for (let i = start; i <= end; i++) out.push(i)
  return out
})

async function fetchPage(p: number) {
  if (p < 1 || p > totalPages.value) return

  if (typeof albumsStore.fetchRoots === 'function') {
    try {
      await albumsStore.fetchRoots(
        p,
        perPage.value,
        q.value || undefined,
        from.value || undefined,
        to.value || undefined
      )
      return
    } catch {
      await albumsStore.fetchRoots()
    }
  }
}

function onSearch() {
  fetchPage(1)
}

onMounted(async () => {
  if (typeof albumsStore.fetchRoots === 'function') {
    try {
      await albumsStore.fetchRoots(1, perPage.value)
    } catch {
      await albumsStore.fetchRoots()
    }
  }
})
</script>

<template>
  <div>
    <!-- HERO -->
    <section class="hero">
      <img class="heroImg" src="/assets/MINC.jpg" alt="hero" />
      <div class="heroOverlay"></div>

      <div class="heroInner">
        <div class="heroTitle">La cultura se transforma</div>
      </div>
    </section>

    <!-- FILTER BAR -->
    <section class="filtersWrap">
      <div class="container">
        <div class="filters">
          <div class="field search">
            <span class="icon">🔎</span>
            <input v-model="q" class="input" placeholder="Buscar álbumes..." @keyup.enter="onSearch" />
          </div>

          <div class="field">
            <span class="icon">📅</span>
            <input v-model="from" class="input" type="date" placeholder="Desde" />
          </div>

          <div class="field">
            <span class="icon">📅</span>
            <input v-model="to" class="input" type="date" placeholder="Hasta" />
          </div>

          <button class="btnPrimary" type="button" @click="onSearch">Buscar</button>
          <button class="btnGhost" type="button" @click="clearFilters">✕</button>
        </div>

        <div class="metaRow">
          <div class="meta">
            Total álbumes: <b>{{ totalAlbums }}</b>
          </div>
        </div>
      </div>
    </section>

    <!-- GRID -->
    <section class="container">
      <div v-if="albumsStore.loading" class="loading">Cargando…</div>

      <div v-else-if="!pagedAlbums.length" class="empty">
        No hay álbumes para mostrar.
      </div>

      <div v-else class="grid">
        <button
          v-for="a in pagedAlbums"
          :key="a.id"
          class="card"
          type="button"
          @click="openAlbum(a.id)"
        >
          <div class="cardThumb">
            <img v-if="a.cover_url" class="thumbImg" :src="a.cover_url" :alt="a.name ?? a.nombre" />
            <div v-else class="thumbFallback"></div>

            <div class="thumbOverlay"></div>

            <div class="cardTitle">{{ a.name ?? a.nombre }}</div>

            <div class="cardBottom">
              <div class="cardDate">{{ fmtDate(a.created_at ?? a.fecha_creacion) }}</div>
              <div class="cardCount">{{ fmtCount(a.photo_count ?? a.photos_count ?? a.fotos_count) }}</div>
            </div>

            <div class="corner">
              <span class="cornerIcon">↘</span>
            </div>
          </div>
        </button>
      </div>

      <!-- PAGINACIÓN -->
      <div class="pager" v-if="totalPages > 1">
        <button class="pbtn" :disabled="page <= 1" @click="fetchPage(page - 1)">‹</button>

        <button v-if="(pagesToShow?.[0] ?? 1) > 1" class="pnum" @click="fetchPage(1)">1</button>
        <span v-if="(pagesToShow?.[0] ?? 1) > 2" class="dots">…</span>

        <button
          v-for="p in pagesToShow"
          :key="p"
          class="pnum"
          :class="{ active: p === page }"
          @click="fetchPage(p)"
        >
          {{ p }}
        </button>

        <span v-if="(pagesToShow?.[pagesToShow.length - 1] ?? 1) < totalPages - 1" class="dots">…</span>
        <button
          v-if="(pagesToShow?.[pagesToShow.length - 1] ?? 1) < totalPages"
          class="pnum"
          @click="fetchPage(totalPages)"
        >
          {{ totalPages }}
        </button>

        <button class="pbtn" :disabled="page >= totalPages" @click="fetchPage(page + 1)">›</button>
      </div>
    </section>
  </div>
</template>

<style scoped>
.container {
  max-width: 1180px;
  margin: 0 auto;
  padding: 0 18px;
}

/* HERO */
.hero {
  position: relative;
  width: 100%;
  height: 520px;
  overflow: hidden;
  background: #0b2f55;
}
.heroImg {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.heroOverlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(180deg, rgba(0, 40, 85, 0.15) 0%, rgba(0, 40, 85, 0.78) 85%);
}
.heroInner {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: flex-end;
  padding: 36px 18px;
}
.heroTitle {
  color: #fff;
  font-size: 44px;
  font-weight: 900;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  text-shadow: 0 10px 30px rgba(0,0,0,.35);
  width: 100%;
  text-align: center;
}

/* FILTERS */
.filtersWrap {
  background: #fff;
  border-bottom: 1px solid #eef2f6;
  width: 100%;
}
.filtersWrap .container {
  padding-top: 18px;
  padding-bottom: 10px;
  max-width: 100%;
}
.filters {
  display: grid;
  grid-template-columns: 1.8fr 0.8fr 0.8fr auto auto;
  gap: 12px;
  align-items: center;
}
.field {
  display: flex;
  align-items: center;
  gap: 10px;
  background: #f7f9fc;
  border: 1px solid #e6edf5;
  border-radius: 10px;
  padding: 10px 12px;
}
.icon { opacity: .8; }
.input {
  width: 100%;
  border: none;
  outline: none;
  background: transparent;
  font-size: 14px;
  color: #0b1a2b;
}
.btnPrimary {
  height: 44px;
  border: none;
  border-radius: 10px;
  background: #0b2f55;
  color: #fff;
  font-weight: 800;
  padding: 0 18px;
  cursor: pointer;
}
.btnGhost {
  height: 44px;
  width: 54px;
  border: 1px solid #e6edf5;
  border-radius: 10px;
  background: #f2f2f2;
  color: #333;
  font-weight: 900;
  cursor: pointer;
}
.metaRow { margin-top: 10px; padding-bottom: 8px; }
.meta { color: #2a4b73; font-size: 13px; }

/* GRID */
.loading { padding: 28px 0; color: #2a4b73; }
.empty{
  padding: 20px;
  border: 1px solid #eef2f6;
  border-radius: 12px;
  color: #2a4b73;
  background: #fff;
}
.grid {
  display: grid;
  grid-template-columns: repeat(5, minmax(0,1fr));
  gap: 12px;
  padding: 18px 0;
}
.card {
  border: none;
  background: transparent;
  padding: 0;
  cursor: pointer;
}

.cardThumb {
  position: relative;
  height: 180px;
  overflow: hidden;
  background: #e9eef6;
}
.thumbImg{
  position:absolute; inset:0;
  width:100%; height:100%;
  object-fit: cover;
}
.thumbFallback{
  position:absolute; inset:0;
  background: linear-gradient(135deg, #0b2f55 0%, #3d6ea5 100%);
}
.thumbOverlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(180deg, rgba(0,0,0,0) 40%, rgba(3,34,71,.86) 100%);
}
.cardTitle {
  position: absolute;
  left: 12px;
  right: 42px;
  bottom: 40px;
  color: #fff;
  font-weight: 900;
  letter-spacing: .02em;
  font-size: 13px;
  text-transform: uppercase;
  line-height: 1.2;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.cardBottom{
  position:absolute;
  left: 12px;
  bottom: 12px;
  color:#fff;
  font-size: 12px;
  opacity:.95;
  display:flex;
  flex-direction: column;
  gap: 2px;
}
.corner{
  position:absolute;
  right: 10px;
  bottom: 10px;
  width: 26px;
  height: 26px;
  display:flex;
  align-items:center;
  justify-content:center;
  background: rgba(255,255,255,.12);
  border: 1px solid rgba(255,255,255,.18);
}
.cornerIcon{
  color:#fff;
  font-weight: 800;
  font-size: 14px;
}

/* pager */
.pager{
  display:flex;
  gap: 6px;
  justify-content:center;
  align-items:center;
  margin: 18px 0 8px;
}
.pbtn, .pnum{
  border: 1px solid #e6edf5;
  background: #fff;
  height: 34px;
  min-width: 34px;
  padding: 0 10px;
  cursor:pointer;
  font-weight: 700;
  color:#1c3554;
}
.pbtn:disabled{ opacity:.45; cursor:not-allowed; }
.pnum.active{
  background: #e76b6b;
  border-color: #e76b6b;
  color:#fff;
}
.dots{ color:#6c7f98; padding: 0 4px; }

@media (max-width: 1180px) { .grid { grid-template-columns: repeat(4, minmax(0,1fr)); } }
@media (max-width: 920px)  { .grid { grid-template-columns: repeat(3, minmax(0,1fr)); } }
@media (max-width: 860px)  {
  .hero { height: 420px; }
  .heroTitle { font-size: 34px; }
  .filters { grid-template-columns: 1fr 1fr; }
  .btnPrimary, .btnGhost { width: 100%; }
}
@media (max-width: 640px)  { .grid { grid-template-columns: repeat(2, minmax(0,1fr)); } }
@media (max-width: 420px)  { .grid { grid-template-columns: 1fr; } }
</style>
