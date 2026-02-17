<script setup lang="ts">
import { computed, onMounted, onBeforeUnmount, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { usePublicAlbumsStore } from '../stores/publicAlbumsStore'
import { usePublicPhotosStore, type Photo } from '../stores/publicPhotosStore'

const route = useRoute()
const router = useRouter()

const albums: any = usePublicAlbumsStore()
const photosStore = usePublicPhotosStore()

const albumId = computed(() => Number(route.params.id))

// --- lightbox state
const showModal = ref(false)
const selectedIndex = ref<number>(0)
const imageLoaded = ref(false)

// --- breadcrumb / navigation history
// Each entry: { id: number, name: string }
const navStack = ref<{ id: number; name: string }[]>([])

function goHome() {
  navStack.value = []
  router.push({ name: 'Home' })
}

function goToStackEntry(index: number) {
  // Go to a specific breadcrumb entry (not the last one)
  const entry = navStack.value[index]
  if (!entry) return
  navStack.value = navStack.value.slice(0, index)
  router.push({ name: 'Album', params: { id: entry.id } })
}

function goBack() {
  if (navStack.value.length > 0) {
    const prev = navStack.value[navStack.value.length - 1]
    if (!prev) return
    navStack.value = navStack.value.slice(0, -1)
    router.push({ name: 'Album', params: { id: prev.id } })
  } else {
    router.push({ name: 'Home' })
  }
}

function openSubAlbum(id: number) {
  // Push current album to stack before navigating
  navStack.value.push({
    id: albumId.value,
    name: albums.current?.name || 'Álbum'
  })
  router.push({ name: 'Album', params: { id } })
}

const allPhotos = computed<Photo[]>(() => photosStore.items || [])

const selectedPhoto = computed<Photo | null>(() => {
  const arr = allPhotos.value
  if (!arr.length) return null
  const i = Math.min(Math.max(selectedIndex.value, 0), arr.length - 1)
  return arr[i] ?? null
})

function openPhotoAt(index: number) {
  imageLoaded.value = false
  selectedIndex.value = index
  showModal.value = true
}

function closeModal() {
  showModal.value = false
}

function nextPhoto() {
  if (!allPhotos.value.length) return
  imageLoaded.value = false
  selectedIndex.value = (selectedIndex.value + 1) % allPhotos.value.length
}

function prevPhoto() {
  if (!allPhotos.value.length) return
  imageLoaded.value = false
  selectedIndex.value = (selectedIndex.value - 1 + allPhotos.value.length) % allPhotos.value.length
}

function formatDate(d: any) {
  if (!d) return '—'
  const dt = new Date(String(d))
  if (isNaN(dt.getTime())) return String(d).slice(0, 10)
  const opts: Intl.DateTimeFormatOptions = { day: '2-digit', month: 'long', year: 'numeric' }
  return dt.toLocaleDateString('es-DO', opts)
}

function onKeyDown(e: KeyboardEvent) {
  if (!showModal.value) return
  if (e.key === 'Escape') closeModal()
  if (e.key === 'ArrowRight') nextPhoto()
  if (e.key === 'ArrowLeft') prevPhoto()
}

async function loadAllPhotosForAlbum(id: number) {
  await albums.fetchAlbum(id)

  const PER = 120
  const MAX_PAGES = 60

  photosStore.items = []
  photosStore.total = 0
  photosStore.page = 1
  photosStore.perPage = PER

  await photosStore.fetchByAlbum(id, 1, PER)

  let lastCount = photosStore.items.length
  let page = 2

  while (page <= MAX_PAGES) {
    const total = Number(photosStore.total || 0)
    const have = photosStore.items.length
    if (total > 0 && have >= total) break

    await photosStore.fetchByAlbum(id, page, PER)

    const nowCount = photosStore.items.length
    if (nowCount === lastCount) break
    lastCount = nowCount
    page++
  }
}

// Computed breadcrumb: stack entries + current
const breadcrumb = computed(() => {
  return [
    { id: null, name: 'Inicio' },
    ...navStack.value,
    { id: albumId.value, name: albums.current?.name || 'Álbum' }
  ]
})

// Cover image for subalbums: try to use the first photo from the album children
// We just use a placeholder gradient by index if no cover is available
function subAlbumCoverBg(index: number) {
  const gradients = [
    'linear-gradient(135deg, #1a3a5c 0%, #2e6da4 100%)',
    'linear-gradient(135deg, #1e3a2f 0%, #2d7a52 100%)',
    'linear-gradient(135deg, #3a1a1a 0%, #9a3030 100%)',
    'linear-gradient(135deg, #2a1a3a 0%, #6a30a0 100%)',
    'linear-gradient(135deg, #1a2a3a 0%, #305580 100%)',
    'linear-gradient(135deg, #3a2a1a 0%, #a07030 100%)',
  ]
  return gradients[index % gradients.length]
}

const heroPhoto = computed<Photo | null>(() => allPhotos.value[0] ?? null)
const thumbs = computed<Photo[]>(() => (allPhotos.value.length > 1 ? allPhotos.value.slice(1) : []))

// Masonry: distribute photos into 3 columns
const masonryColumns = computed<Photo[][]>(() => {
  const cols: Photo[][] = [[], [], []]
  thumbs.value.forEach((p, i) => {
    const col = cols[i % 3]
    if (col) col.push(p)
  })
  return cols
})

// For 2-col at medium
const masonryColumns2 = computed<Photo[][]>(() => {
  const cols: Photo[][] = [[], []]
  thumbs.value.forEach((p, i) => {
    const col = cols[i % 2]
    if (col) col.push(p)
  })
  return cols
})

onMounted(async () => {
  window.addEventListener('keydown', onKeyDown)
  await loadAllPhotosForAlbum(albumId.value)
})

watch(albumId, async (id) => {
  closeModal()
  selectedIndex.value = 0
  await loadAllPhotosForAlbum(id)
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', onKeyDown)
})
</script>

<template>
  <div class="page">
    <div class="container">

      <!-- ✅ BREADCRUMB + BACK NAV -->
      <nav class="nav-bar">
        <button class="back-btn" type="button" @click="goBack">
          <span class="back-arrow">←</span>
          <span class="back-label">{{ navStack.length > 0 ? navStack[navStack.length - 1]?.name : 'Inicio' }}</span>
        </button>

        <ol class="breadcrumb" aria-label="Navegación">
          <li
            v-for="(crumb, i) in breadcrumb"
            :key="i"
            class="crumb"
            :class="{ 'crumb--active': i === breadcrumb.length - 1 }"
          >
            <span
              v-if="i < breadcrumb.length - 1"
              class="crumb-link"
              role="button"
              tabindex="0"
              @click="i === 0 ? goHome() : goToStackEntry(i - 1)"
              @keydown.enter="i === 0 ? goHome() : goToStackEntry(i - 1)"
            >{{ crumb.name }}</span>
            <span v-else class="crumb-current">{{ crumb.name }}</span>
            <span v-if="i < breadcrumb.length - 1" class="crumb-sep" aria-hidden="true">›</span>
          </li>
        </ol>
      </nav>

      <!-- TITLE with hierarchy hint -->
      <div class="title-block">
        <h2 class="title">{{ albums.current?.name || 'Álbum' }}</h2>
        <span v-if="navStack.length > 0" class="title-parent">
          en <em>{{ navStack[navStack.length - 1]?.name }}</em>
        </span>
      </div>

      <div v-if="albums.loading || photosStore.loading" class="loading">
        <span class="spinner"></span> Cargando…
      </div>

      <template v-else>

        <!-- SUBÁLBUMES con cover -->
        <div v-if="albums.children?.length" class="subalbums">
          <h3 class="h3">Subálbumes</h3>
          <div class="gridAlbums">
            <button
              v-for="(c, idx) in albums.children"
              :key="c.id"
              class="albumCard"
              type="button"
              @click="openSubAlbum(c.id)"
            >
              <!-- Cover image o gradient placeholder -->
              <div class="albumCover">
                <img
                  v-if="c.cover_url || c.thumbnail_url || c.cover?.url"
                  class="albumCoverImg"
                  :src="c.cover_url || c.thumbnail_url || c.cover?.url"
                  :alt="c.name"
                />
                <div
                  v-else
                  class="albumCoverGrad"
                  :style="{ background: subAlbumCoverBg(Number(idx)) }"
                >
                  <span class="albumCoverIcon">📁</span>
                </div>
                <div class="albumCoverOverlay"></div>
                <div class="albumCoverMeta">
                  <div class="albumCoverName">{{ c.name }}</div>
                  <div class="albumCoverCount" v-if="c.photo_count ?? c.photos_count">
                    {{ c.photo_count ?? c.photos_count }} fotos
                  </div>
                </div>
              </div>
            </button>
          </div>
        </div>

        <!-- HERO -->
        <div v-if="heroPhoto?.url" class="heroWrap" @click="openPhotoAt(0)">
          <img class="heroImg" :src="heroPhoto.url" :alt="heroPhoto.title || 'Foto'" />
          <div class="heroOverlay"></div>
          <div class="heroText">
            <div class="heroTitle">{{ albums.current?.name }}</div>
            <div class="heroHint">
              <span class="heroHintIcon">⊞</span>
              Click para ver galería · {{ allPhotos.length }} fotos
            </div>
          </div>
        </div>

        <div v-else-if="!albums.children?.length" class="empty">No hay fotos en este álbum.</div>

        <!-- MASONRY GRID -->
        <div v-if="thumbs.length" class="masonryWrap">
          <!-- 3 columns desktop -->
          <div class="masonry masonry--3">
            <div v-for="(col, ci) in masonryColumns" :key="ci" class="masonryCol">
              <button
                v-for="(p, pi) in col"
                :key="p.id"
                class="masonryItem"
                type="button"
                @click="openPhotoAt(pi * 3 + ci + 1)"
              >
                <img v-if="p.url" class="masonryImg" :src="p.url" :alt="p.title || 'Foto'" loading="lazy" />
                <div v-else class="masonryNo">Sin preview</div>
                <div class="masonryHover">
                  <span class="masonryHoverIcon">⊕</span>
                </div>
              </button>
            </div>
          </div>

          <!-- 2 columns tablet (hidden on desktop/mobile via CSS) -->
          <div class="masonry masonry--2">
            <div v-for="(col, ci) in masonryColumns2" :key="ci" class="masonryCol">
              <button
                v-for="(p, pi) in col"
                :key="p.id"
                class="masonryItem"
                type="button"
                @click="openPhotoAt(pi * 2 + ci + 1)"
              >
                <img v-if="p.url" class="masonryImg" :src="p.url" :alt="p.title || 'Foto'" loading="lazy" />
                <div v-else class="masonryNo">Sin preview</div>
                <div class="masonryHover">
                  <span class="masonryHoverIcon">⊕</span>
                </div>
              </button>
            </div>
          </div>

          <!-- 1 column mobile -->
          <div class="masonry masonry--1">
            <div class="masonryCol">
              <button
                v-for="(p, i) in thumbs"
                :key="p.id"
                class="masonryItem"
                type="button"
                @click="openPhotoAt(i + 1)"
              >
                <img v-if="p.url" class="masonryImg" :src="p.url" :alt="p.title || 'Foto'" loading="lazy" />
                <div v-else class="masonryNo">Sin preview</div>
                <div class="masonryHover">
                  <span class="masonryHoverIcon">⊕</span>
                </div>
              </button>
            </div>
          </div>
        </div>
      </template>
    </div>

    <!-- ✅ LIGHTBOX MEJORADO -->
    <Transition name="backdrop">
      <div v-if="showModal" class="modalBackdrop" @click.self="closeModal">
        <Transition name="modal">
          <div class="modal" @click.stop>

            <!-- TOP BAR -->
            <div class="modalTop">
              <!-- Breadcrumb dentro del lightbox -->
              <div class="modalBreadcrumb">
                <span
                  v-for="(crumb, i) in breadcrumb"
                  :key="i"
                  class="modalCrumb"
                  :class="{ 'modalCrumb--active': i === breadcrumb.length - 1 }"
                >
                  {{ crumb.name }}
                  <span v-if="i < breadcrumb.length - 1" class="modalCrumbSep">›</span>
                </span>
              </div>

              <div class="modalTopRight">
                <span class="modalCounter">{{ selectedIndex + 1 }} / {{ allPhotos.length }}</span>
                <button class="xbtn" type="button" @click="closeModal" aria-label="Cerrar">✕</button>
              </div>
            </div>

            <!-- BODY -->
            <div class="modalBody">
              <button class="navBtn left" type="button" @click="prevPhoto" aria-label="Anterior">‹</button>

              <!-- Spinner mientras carga imagen -->
              <div v-if="!imageLoaded" class="imgSpinner">
                <span class="spinner spinner--light"></span>
              </div>

              <img
                v-if="selectedPhoto?.url"
                class="modalImg"
                :class="{ 'modalImg--loaded': imageLoaded }"
                :src="selectedPhoto.url"
                :alt="selectedPhoto.title || 'Foto'"
                @load="imageLoaded = true"
              />

              <!-- Overlay de info -->
              <div class="infoOverlay" :class="{ 'infoOverlay--visible': imageLoaded }">
                <div class="infoLeft">
                  <div class="infoTitle">{{ selectedPhoto?.title || '' }}</div>
                  <div v-if="selectedPhoto?.description" class="infoDesc">{{ selectedPhoto.description }}</div>
                </div>
                <div class="infoRight">
                  <div class="infoChip">
                    <span class="infoLabel">📅</span>
                    <span class="infoValue">{{ formatDate((selectedPhoto as any)?.uploaded_at ?? (selectedPhoto as any)?.created_at) }}</span>
                  </div>
                  <div class="infoChip" v-if="(selectedPhoto as any)?.user_name || (selectedPhoto as any)?.user?.name">
                    <span class="infoLabel">👤</span>
                    <span class="infoValue">{{ (selectedPhoto as any)?.user_name || (selectedPhoto as any)?.user?.name }}</span>
                  </div>
                </div>
              </div>

              <button class="navBtn right" type="button" @click="nextPhoto" aria-label="Siguiente">›</button>
            </div>

            <!-- FOOTER: thumbnails strip -->
            <div class="modalStrip" v-if="allPhotos.length > 1">
              <button
                v-for="(p, i) in allPhotos"
                :key="p.id"
                class="stripThumb"
                :class="{ 'stripThumb--active': i === selectedIndex }"
                type="button"
                @click="() => { imageLoaded = false; selectedIndex = i; }"
              >
                <img v-if="p.url" :src="p.url" :alt="p.title || ''" loading="lazy" />
              </button>
            </div>

          </div>
        </Transition>
      </div>
    </Transition>
  </div>
</template>

<style scoped>
/* ── BASE ─────────────────────────────── */
.page { background: #f7f9fb; min-height: 100vh; font-family: 'Segoe UI', system-ui, sans-serif; }
.container { max-width: 1040px; margin: 0 auto; padding: 20px 18px 48px; }

/* ── NAV BAR (back + breadcrumb) ──────── */
.nav-bar {
  display: flex;
  align-items: center;
  gap: 16px;
  margin-bottom: 16px;
  flex-wrap: wrap;
}

.back-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  border: 1.5px solid #d5e3f0;
  background: #fff;
  border-radius: 10px;
  padding: 7px 14px 7px 10px;
  cursor: pointer;
  font-weight: 700;
  font-size: 13px;
  color: #1c4b7a;
  transition: background .14s, border-color .14s, transform .1s;
  white-space: nowrap;
}
.back-btn:hover {
  background: #edf4fb;
  border-color: #a8c8e8;
  transform: translateX(-1px);
}
.back-arrow { font-size: 15px; }

.breadcrumb {
  display: flex;
  align-items: center;
  gap: 0;
  list-style: none;
  margin: 0;
  padding: 0;
  flex-wrap: wrap;
}
.crumb {
  display: inline-flex;
  align-items: center;
  font-size: 13px;
}
.crumb-link {
  color: #2a6eb5;
  cursor: pointer;
  font-weight: 600;
  padding: 2px 4px;
  border-radius: 5px;
  transition: background .12s;
}
.crumb-link:hover { background: #e5f0fa; }
.crumb-sep {
  color: #aac0d5;
  margin: 0 4px;
  font-size: 14px;
}
.crumb-current {
  color: #12263a;
  font-weight: 800;
  padding: 2px 4px;
}

/* ── TITLE ────────────────────────────── */
.title-block {
  display: flex;
  align-items: baseline;
  gap: 10px;
  margin-bottom: 20px;
  flex-wrap: wrap;
}
.title {
  margin: 0;
  font-size: 24px;
  font-weight: 900;
  color: #0d1e30;
  letter-spacing: -.02em;
}
.title-parent {
  font-size: 13px;
  color: #7a93ab;
  font-style: normal;
}
.title-parent em { font-style: italic; color: #4a7ba8; }

/* ── LOADING ──────────────────────────── */
.loading {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 32px 0;
  color: #2a4b73;
  font-weight: 600;
}
.spinner {
  display: inline-block;
  width: 18px; height: 18px;
  border: 2.5px solid #c8ddf0;
  border-top-color: #1c6ab5;
  border-radius: 50%;
  animation: spin .7s linear infinite;
}
.spinner--light {
  border-color: rgba(255,255,255,.3);
  border-top-color: #fff;
  width: 28px; height: 28px;
  border-width: 3px;
}
@keyframes spin { to { transform: rotate(360deg); } }

/* ── SUBÁLBUMES con cover ─────────────── */
.subalbums { margin-bottom: 26px; }
.h3 {
  margin: 0 0 12px;
  font-size: 11px;
  font-weight: 800;
  color: #5a7a9a;
  text-transform: uppercase;
  letter-spacing: .1em;
}

.gridAlbums {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
}

.albumCard {
  border: none;
  padding: 0;
  cursor: pointer;
  border-radius: 14px;
  overflow: hidden;
  background: transparent;
  transition: transform .16s ease, box-shadow .16s ease;
}
.albumCard:hover {
  transform: translateY(-3px);
  box-shadow: 0 16px 36px rgba(10,30,60,.14);
}

.albumCover {
  position: relative;
  height: 140px;
  overflow: hidden;
}
.albumCoverImg {
  width: 100%; height: 100%;
  object-fit: cover;
  display: block;
  transition: transform .3s ease;
}
.albumCard:hover .albumCoverImg { transform: scale(1.05); }

.albumCoverGrad {
  width: 100%; height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
}
.albumCoverIcon { font-size: 36px; filter: drop-shadow(0 2px 6px rgba(0,0,0,.3)); }

.albumCoverOverlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(180deg, rgba(0,0,0,0) 30%, rgba(0,0,0,.72) 100%);
}

.albumCoverMeta {
  position: absolute;
  bottom: 0;
  left: 0; right: 0;
  padding: 10px 12px;
  color: #fff;
}
.albumCoverName {
  font-weight: 900;
  font-size: 13px;
  line-height: 1.25;
  text-shadow: 0 1px 4px rgba(0,0,0,.5);
}
.albumCoverCount {
  font-size: 11px;
  opacity: .85;
  margin-top: 2px;
}

/* ── HERO ─────────────────────────────── */
.heroWrap {
  position: relative;
  overflow: hidden;
  height: 320px;
  cursor: pointer;
  background: #c8d8e8;
  border-radius: 14px;
  margin-bottom: 10px;
}
.heroImg { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .4s ease; }
.heroWrap:hover .heroImg { transform: scale(1.02); }
.heroOverlay {
  position: absolute; inset: 0;
  background: linear-gradient(180deg, rgba(0,0,0,0) 30%, rgba(2,22,50,.88) 100%);
}
.heroText {
  position: absolute;
  left: 20px; right: 20px; bottom: 20px;
  color: #fff;
}
.heroTitle {
  font-weight: 900;
  font-size: 20px;
  text-transform: uppercase;
  letter-spacing: .03em;
  line-height: 1.2;
  text-shadow: 0 2px 12px rgba(0,0,0,.4);
}
.heroHint {
  margin-top: 8px;
  font-size: 12px;
  opacity: .9;
  display: flex;
  align-items: center;
  gap: 6px;
}
.heroHintIcon { font-size: 14px; }

/* ── MASONRY ──────────────────────────── */
.masonryWrap { margin-top: 10px; }

.masonry {
  display: flex;
  gap: 8px;
  align-items: flex-start;
}
.masonryCol {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

/* Responsive visibility */
.masonry--3 { display: flex; }
.masonry--2 { display: none; }
.masonry--1 { display: none; }

.masonryItem {
  border: none;
  padding: 0;
  cursor: pointer;
  background: #e0e8f0;
  border-radius: 8px;
  overflow: hidden;
  position: relative;
  display: block;
  width: 100%;
}
.masonryImg {
  width: 100%;
  height: auto;
  display: block;
  transition: transform .22s ease;
}
.masonryItem:hover .masonryImg { transform: scale(1.03); }

.masonryHover {
  position: absolute;
  inset: 0;
  background: rgba(5, 20, 45, 0);
  display: flex;
  align-items: center;
  justify-content: center;
  transition: background .2s;
}
.masonryItem:hover .masonryHover { background: rgba(5, 20, 45, .32); }
.masonryHoverIcon {
  color: #fff;
  font-size: 28px;
  opacity: 0;
  transition: opacity .2s;
}
.masonryItem:hover .masonryHoverIcon { opacity: 1; }

.masonryNo {
  color: #666;
  font-size: 12px;
  padding: 40px 0;
  text-align: center;
}

/* ── EMPTY ────────────────────────────── */
.empty {
  padding: 22px;
  border: 1px solid #e4ecf4;
  border-radius: 12px;
  color: #4a6a8a;
  background: #fff;
}

/* ═══════════════════════════════════════
   LIGHTBOX MEJORADO
   ═══════════════════════════════════════ */
.modalBackdrop {
  position: fixed; inset: 0;
  background: rgba(0, 0, 0, .82);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 14px;
  z-index: 9999;
  backdrop-filter: blur(4px);
}

.modal {
  width: min(1020px, 96vw);
  background: #111820;
  border-radius: 16px;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  max-height: 96vh;
  box-shadow: 0 40px 80px rgba(0,0,0,.7);
}

/* Top bar del modal */
.modalTop {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  padding: 12px 16px;
  background: #0c1219;
  border-bottom: 1px solid rgba(255,255,255,.07);
}

.modalBreadcrumb {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 2px;
  min-width: 0;
}
.modalCrumb {
  display: inline-flex;
  align-items: center;
  font-size: 12px;
  color: rgba(255,255,255,.45);
  font-weight: 600;
}
.modalCrumb--active { color: rgba(255,255,255,.9); }
.modalCrumbSep { margin: 0 4px; color: rgba(255,255,255,.25); font-size: 13px; }

.modalTopRight {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-shrink: 0;
}
.modalCounter {
  font-size: 12px;
  color: rgba(255,255,255,.5);
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}

.xbtn {
  border: 1px solid rgba(255,255,255,.15);
  background: rgba(255,255,255,.07);
  border-radius: 9px;
  padding: 6px 11px;
  cursor: pointer;
  font-weight: 900;
  color: rgba(255,255,255,.8);
  font-size: 13px;
  transition: background .13s;
}
.xbtn:hover { background: rgba(255,255,255,.15); }

/* Body */
.modalBody {
  position: relative;
  flex: 1;
  background: #0b0f16;
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 420px;
  overflow: hidden;
}

.imgSpinner {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
}

.modalImg {
  width: 100%;
  max-height: 68vh;
  object-fit: contain;
  display: block;
  opacity: 0;
  transition: opacity .3s ease;
}
.modalImg--loaded { opacity: 1; }

/* Info overlay mejorado */
.infoOverlay {
  position: absolute;
  left: 0; right: 0; top: 0;
  padding: 20px 20px 30px;
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 18px;
  color: #fff;
  pointer-events: none;
  background: linear-gradient(180deg, rgba(0,0,0,.7) 0%, rgba(0,0,0,.2) 65%, rgba(0,0,0,0) 100%);
  opacity: 0;
  transition: opacity .3s ease;
}
.infoOverlay--visible { opacity: 1; }

.infoLeft { min-width: 0; flex: 1; }
.infoTitle {
  font-size: 22px;
  font-weight: 900;
  line-height: 1.2;
  text-shadow: 0 2px 12px rgba(0,0,0,.5);
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.infoDesc {
  font-size: 14px;
  opacity: .88;
  margin-top: 6px;
  text-shadow: 0 2px 8px rgba(0,0,0,.4);
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.infoRight {
  display: flex;
  flex-direction: column;
  gap: 7px;
  align-items: flex-end;
  flex-shrink: 0;
}
.infoChip {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: rgba(255,255,255,.12);
  backdrop-filter: blur(6px);
  border: 1px solid rgba(255,255,255,.15);
  border-radius: 20px;
  padding: 4px 12px;
  font-size: 12px;
}
.infoLabel { opacity: .8; }
.infoValue { font-weight: 800; }

/* Nav buttons */
.navBtn {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  width: 46px; height: 46px;
  border-radius: 50%;
  border: 1.5px solid rgba(255,255,255,.2);
  background: rgba(255,255,255,.09);
  color: #fff;
  font-size: 26px;
  font-weight: 900;
  cursor: pointer;
  z-index: 2;
  transition: background .15s, transform .15s;
}
.navBtn:hover {
  background: rgba(255,255,255,.2);
}
.navBtn.left { left: 12px; }
.navBtn.left:hover { transform: translateY(-50%) translateX(-1px); }
.navBtn.right { right: 12px; }
.navBtn.right:hover { transform: translateY(-50%) translateX(1px); }

/* ── THUMBNAIL STRIP ─────────────────── */
.modalStrip {
  display: flex;
  gap: 5px;
  padding: 10px 14px;
  background: #0c1219;
  border-top: 1px solid rgba(255,255,255,.06);
  overflow-x: auto;
  scrollbar-width: thin;
  scrollbar-color: rgba(255,255,255,.2) transparent;
}

.stripThumb {
  flex-shrink: 0;
  width: 52px; height: 40px;
  border-radius: 6px;
  overflow: hidden;
  border: 2px solid transparent;
  background: #1a2535;
  cursor: pointer;
  padding: 0;
  transition: border-color .15s, transform .15s;
}
.stripThumb:hover { transform: scale(1.06); }
.stripThumb--active {
  border-color: #4a9de8;
  transform: scale(1.06);
}
.stripThumb img {
  width: 100%; height: 100%;
  object-fit: cover;
  display: block;
}

/* ── TRANSITIONS ─────────────────────── */
.backdrop-enter-active, .backdrop-leave-active { transition: opacity .22s ease; }
.backdrop-enter-from, .backdrop-leave-to { opacity: 0; }

.modal-enter-active, .modal-leave-active { transition: opacity .2s ease, transform .2s ease; }
.modal-enter-from, .modal-leave-to { opacity: 0; transform: scale(.96); }

/* ── RESPONSIVE ──────────────────────── */
@media (max-width: 860px) {
  .gridAlbums { grid-template-columns: repeat(2, minmax(0,1fr)); }
  .masonry--3 { display: none; }
  .masonry--2 { display: flex; }
  .heroWrap { height: 240px; }
  .modalBody { min-height: 340px; }
  .infoTitle { font-size: 18px; }
}

@media (max-width: 820px) {
  .infoOverlay { flex-direction: column; }
  .infoRight { align-items: flex-start; }
}

@media (max-width: 520px) {
  .gridAlbums { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .albumCover { height: 110px; }
  .masonry--2 { display: none; }
  .masonry--1 { display: flex; }
  .nav-bar { gap: 8px; }
  .back-btn { padding: 6px 10px; font-size: 12px; }
  .breadcrumb { font-size: 12px; }
  .modalStrip { padding: 8px 10px; }
  .stripThumb { width: 42px; height: 32px; }
}
</style>