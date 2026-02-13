<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { usePublicPhotosStore, type Photo } from '../stores/publicPhotosStore'

const photosStore = usePublicPhotosStore()

// ---- pagination ----
const perPage = computed<number>(() => Number(photosStore.perPage || 24))
const page = computed<number>(() => Number(photosStore.page || 1))
const total = computed<number>(() => Number(photosStore.total || 0))

const totalPages = computed<number>(() => {
  const t = total.value
  const pp = perPage.value
  if (pp <= 0) return 1
  if (t <= 0) return 1
  return Math.max(1, Math.ceil(t / pp))
})

const pagesToShow = computed<number[]>(() => {
  const totalP = totalPages.value
  const cur = page.value
  const out: number[] = []
  const start = Math.max(1, cur - 3)
  const end = Math.min(totalP, cur + 3)
  for (let i = start; i <= end; i++) out.push(i)
  return out
})

const firstPageToShow = computed<number>(() => {
  const arr = pagesToShow.value
  if (!Array.isArray(arr) || arr.length === 0) return 1
  return Number(arr[0]) || 1
})

const lastPageToShow = computed<number>(() => {
  const arr = pagesToShow.value
  if (!Array.isArray(arr) || arr.length === 0) return 1
  return Number(arr[arr.length - 1]) || 1
})

// ---- data ----
const allPhotos = computed<Photo[]>(() => (Array.isArray(photosStore.items) ? photosStore.items : []))

// ---- lightbox ----
const showModal = ref(false)
const selectedIndex = ref<number>(0)

const selectedPhoto = computed<Photo | null>(() => {
  const arr = allPhotos.value
  if (!arr.length) return null
  const i = Math.min(Math.max(selectedIndex.value, 0), arr.length - 1)
  return arr[i] || null
})

function openPhotoAt(index: number) {
  selectedIndex.value = index
  showModal.value = true
}

function closeModal() {
  showModal.value = false
}

function nextPhoto() {
  const arr = allPhotos.value
  if (!arr.length) return
  selectedIndex.value = (selectedIndex.value + 1) % arr.length
}

function prevPhoto() {
  const arr = allPhotos.value
  if (!arr.length) return
  selectedIndex.value = (selectedIndex.value - 1 + arr.length) % arr.length
}

function onKeyDown(e: KeyboardEvent) {
  if (!showModal.value) return
  if (e.key === 'Escape') closeModal()
  if (e.key === 'ArrowRight') nextPhoto()
  if (e.key === 'ArrowLeft') prevPhoto()
}

function formatDate(d: unknown) {
  if (!d) return '—'
  const dt = new Date(String(d))
  if (isNaN(dt.getTime())) return String(d).slice(0, 10)
  const opts: Intl.DateTimeFormatOptions = { day: '2-digit', month: 'long', year: 'numeric' }
  return dt.toLocaleDateString('es-DO', opts)
}

async function fetchPage(p: number) {
  if (p < 1 || p > totalPages.value) return
  await photosStore.fetchAll(p, perPage.value)
}

onMounted(async () => {
  window.addEventListener('keydown', onKeyDown)
  await fetchPage(1)
})

watch(page, async (p) => {
  // si alguien cambia page desde el store, sincroniza (por seguridad)
  if (p < 1) return
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', onKeyDown)
})
</script>

<template>
  <div class="page">
    <div class="container">
      <h2 class="title">Fotos</h2>

      <div v-if="photosStore.loading" class="loading">Cargando…</div>

      <div v-else-if="!allPhotos.length" class="empty">
        No hay fotos para mostrar.
      </div>

      <template v-else>
        <!-- GRID -->
        <div class="gridPhotos">
          <button
            v-for="(p, i) in allPhotos"
            :key="p.id"
            class="thumbBtn"
            type="button"
            @click="openPhotoAt(i)"
          >
            <img
              v-if="p.url"
              class="thumbImg"
              :src="p.url"
              :alt="p.title || 'Foto'"
              loading="lazy"
            />
            <div v-else class="thumbFallback"></div>
          </button>
        </div>

        <!-- PAGINACIÓN -->
        <div class="pager" v-if="totalPages > 1">
          <button class="pbtn" :disabled="page <= 1" @click="fetchPage(page - 1)">‹</button>

          <button v-if="firstPageToShow > 1" class="pnum" @click="fetchPage(1)">1</button>
          <span v-if="firstPageToShow > 2" class="dots">…</span>

          <button
            v-for="p in pagesToShow"
            :key="p"
            class="pnum"
            :class="{ active: p === page }"
            @click="fetchPage(p)"
          >
            {{ p }}
          </button>

          <span v-if="lastPageToShow < totalPages - 1" class="dots">…</span>
          <button v-if="lastPageToShow < totalPages" class="pnum" @click="fetchPage(totalPages)">
            {{ totalPages }}
          </button>

          <button class="pbtn" :disabled="page >= totalPages" @click="fetchPage(page + 1)">›</button>
        </div>
      </template>
    </div>

    <!-- LIGHTBOX -->
    <div v-if="showModal" class="modalBackdrop" @click.self="closeModal">
      <div class="modal">
        <div class="modalTop">
          <div class="modalTitle">
            <div class="mTitle">{{ selectedPhoto?.title || 'Foto' }}</div>
            <div class="mSub">{{ selectedIndex + 1 }} / {{ allPhotos.length }}</div>
          </div>
          <button class="xbtn" type="button" @click="closeModal">✕</button>
        </div>

        <div class="modalBody">
          <button class="navBtn left" type="button" @click="prevPhoto" aria-label="Anterior">‹</button>

          <img
            v-if="selectedPhoto?.url"
            class="modalImg"
            :src="selectedPhoto.url"
            :alt="selectedPhoto.title || 'Foto'"
          />

          <!-- OVERLAY -->
          <div class="infoOverlay">
            <div class="infoLeft">
              <div class="infoTitle">{{ selectedPhoto?.title || 'Foto' }}</div>
              <div class="infoDesc">{{ selectedPhoto?.description || '' }}</div>
            </div>

            <div class="infoRight">
              <div class="infoLine">
                <span class="infoLabel">Subida el</span>
                <span class="infoValue">{{ formatDate(selectedPhoto?.uploaded_at) }}</span>
              </div>
              <div class="infoLine">
                <span class="infoLabel">Foto:</span>
                <span class="infoValue">{{ selectedPhoto?.user_name || '—' }}</span>
              </div>
            </div>
          </div>

          <button class="navBtn right" type="button" @click="nextPhoto" aria-label="Siguiente">›</button>
        </div>

        <div class="modalBottom">
          <button class="ghost" type="button" @click="prevPhoto">Anterior</button>
          <button class="primary" type="button" @click="nextPhoto">Siguiente</button>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.page { background:#fff; min-height: 100vh; }
.container { max-width: 1180px; margin: 0 auto; padding: 18px; }

.title{
  margin: 8px 0 14px;
  font-size: 22px;
  font-weight: 900;
  color:#12263a;
}

.loading{ padding:24px 0; color:#2a4b73; }
.empty{
  padding: 18px;
  border:1px solid #eef2f6;
  border-radius: 12px;
  color:#2a4b73;
}

/* GRID */
.gridPhotos{
  margin-top: 10px;
  display:grid;
  grid-template-columns: repeat(5, minmax(0,1fr));
  gap: 8px;
}
.thumbBtn{
  border:none; padding:0; cursor:pointer; background: transparent;
  overflow:hidden; height: 170px;
  border-radius: 10px;
}
.thumbImg{
  width:100%; height:100%;
  object-fit: cover;
  display:block;
  transition: transform .18s ease;
}
.thumbBtn:hover .thumbImg{ transform: scale(1.02); }
.thumbFallback{
  width:100%; height:100%;
  background: linear-gradient(135deg, #0b2f55 0%, #3d6ea5 100%);
}

/* PAGER */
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

/* LIGHTBOX */
.modalBackdrop{
  position:fixed; inset:0;
  background: rgba(0,0,0,.65);
  display:flex;
  align-items:center;
  justify-content:center;
  padding: 18px;
  z-index: 9999;
}
.modal{
  width: min(980px, 96vw);
  background:#fff;
  border-radius: 14px;
  padding: 14px;
}
.modalTop{
  display:flex;
  justify-content:space-between;
  align-items:flex-start;
  gap:10px;
}
.modalTitle{ min-width: 0; }
.mTitle{ font-weight: 900; color:#12263a; }
.mSub{ margin-top: 4px; color:#6c7f98; font-size: 12px; }
.xbtn{
  border:none; background:#f3f3f3;
  border-radius:10px; padding: 8px 12px;
  cursor:pointer;
  font-weight: 900;
}
.modalBody{
  position: relative;
  margin-top: 10px;
  background:#0b0f16;
  border-radius: 12px;
  overflow:hidden;
  display:flex;
  align-items:center;
  justify-content:center;
  min-height: 520px;
}
.modalImg{
  width:100%;
  height:100%;
  max-height: 75vh;
  object-fit: contain;
  display:block;
}

/* overlay superpuesto */
.infoOverlay{
  position:absolute;
  left: 0; right: 0; top: 0;
  padding: 18px 18px 12px;
  display:flex;
  justify-content: space-between;
  gap: 18px;
  color: #fff;
  pointer-events: none;
  background: linear-gradient(180deg, rgba(0,0,0,.62) 0%, rgba(0,0,0,.18) 70%, rgba(0,0,0,0) 100%);
}
.infoLeft{ min-width: 0; flex: 1; }
.infoTitle{
  font-size: 28px;
  font-weight: 900;
  line-height: 1.15;
  text-shadow: 0 8px 18px rgba(0,0,0,.35);
  margin-bottom: 10px;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.infoDesc{
  font-size: 16px;
  opacity: .95;
  text-shadow: 0 8px 18px rgba(0,0,0,.35);
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.infoRight{
  width: min(340px, 38%);
  text-align: right;
  display:flex;
  flex-direction: column;
  gap: 10px;
}
.infoLine{
  display:flex;
  gap: 8px;
  justify-content: flex-end;
  align-items: baseline;
  flex-wrap: wrap;
}
.infoLabel{ opacity: .9; font-weight: 700; }
.infoValue{ font-weight: 900; opacity: .98; }

.navBtn{
  position:absolute;
  top: 50%;
  transform: translateY(-50%);
  width: 44px;
  height: 44px;
  border-radius: 999px;
  border: 1px solid rgba(255,255,255,.25);
  background: rgba(255,255,255,.10);
  color:#fff;
  font-size: 26px;
  font-weight: 900;
  cursor:pointer;
}
.navBtn.left{ left: 10px; }
.navBtn.right{ right: 10px; }

.modalBottom{
  display:flex;
  justify-content:flex-end;
  gap:10px;
  margin-top: 12px;
}
.ghost{
  border: 1px solid #e6edf5;
  background:#fff;
  padding: 10px 14px;
  border-radius: 12px;
  cursor:pointer;
  font-weight: 800;
  color:#1c3554;
}
.primary{
  border:none;
  background:#0b2f55;
  color:#fff;
  padding: 10px 14px;
  border-radius: 12px;
  cursor:pointer;
  font-weight: 900;
}

@media (max-width: 1180px){ .gridPhotos{ grid-template-columns: repeat(4, minmax(0,1fr)); } }
@media (max-width: 920px){ .gridPhotos{ grid-template-columns: repeat(3, minmax(0,1fr)); } .modalBody{ min-height: 440px; } }
@media (max-width: 640px){ .gridPhotos{ grid-template-columns: repeat(2, minmax(0,1fr)); } }
@media (max-width: 520px){ .gridPhotos{ grid-template-columns: 1fr; } .thumbBtn{ height: 220px; } }
@media (max-width: 820px){
  .infoOverlay{ flex-direction: column; align-items: flex-start; }
  .infoRight{ width: 100%; text-align:left; }
  .infoLine{ justify-content:flex-start; }
  .infoTitle{ font-size: 22px; }
  .infoDesc{ font-size: 14px; }
}
</style>
