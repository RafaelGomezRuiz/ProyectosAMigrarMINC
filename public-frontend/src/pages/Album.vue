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

function goHome() {
  router.push({ name: 'Home' })
}

function openSubAlbum(id: number) {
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
  selectedIndex.value = index
  showModal.value = true
}

function closeModal() {
  showModal.value = false
}

function nextPhoto() {
  if (!allPhotos.value.length) return
  selectedIndex.value = (selectedIndex.value + 1) % allPhotos.value.length
}

function prevPhoto() {
  if (!allPhotos.value.length) return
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

/** ✅ TS-safe: nunca devuelve undefined */
const heroPhoto = computed<Photo | null>(() => allPhotos.value[0] ?? null)
const thumbs = computed<Photo[]>(() => (allPhotos.value.length > 1 ? allPhotos.value.slice(1) : []))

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
      <button class="back" type="button" @click="goHome">← Volver</button>

      <h2 class="title">{{ albums.current?.name || 'Álbum' }}</h2>

      <div v-if="albums.loading || photosStore.loading" class="loading">Cargando…</div>

      <template v-else>
        <div v-if="albums.children?.length" class="subalbums">
          <h3 class="h3">Subálbumes</h3>
          <div class="gridAlbums">
            <button v-for="c in albums.children" :key="c.id" class="albumCard" type="button" @click="openSubAlbum(c.id)">
              <div class="albumName">{{ c.name }}</div>
              <div class="albumMeta">
                {{
                  (c.photo_count ?? c.photos_count ?? '') ? (c.photo_count ?? c.photos_count) + ' fotos' : ''
                }}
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
            <div class="heroHint">Click para ver galería • {{ allPhotos.length }} fotos</div>
          </div>
        </div>

        <div v-else class="empty">No hay fotos en este álbum.</div>

        <!-- THUMBS -->
        <div v-if="thumbs.length" class="gridPhotos">
          <button
            v-for="(p, i) in thumbs"
            :key="p.id"
            class="thumbBtn"
            type="button"
            @click="openPhotoAt(i + 1)"
          >
            <img v-if="p.url" class="thumbImg" :src="p.url" :alt="p.title || 'Foto'" />
            <div v-else class="thumbNo">Sin preview</div>
          </button>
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

          <!-- ✅ OVERLAY tipo captura -->
          <div class="infoOverlay">
            <div class="infoLeft">
              <div class="infoTitle">{{ selectedPhoto?.title || 'Foto' }}</div>
              <div class="infoDesc">{{ selectedPhoto?.description || '' }}</div>
            </div>

            <div class="infoRight">
              <div class="infoLine">
                <span class="infoLabel">Subida el</span>
                <span class="infoValue">{{ formatDate((selectedPhoto as any)?.uploaded_at ?? (selectedPhoto as any)?.created_at) }}</span>
              </div>
              <div class="infoLine">
                <span class="infoLabel">Usuario:</span>
                <span class="infoValue">{{ (selectedPhoto as any)?.user_name || (selectedPhoto as any)?.user?.name || '—' }}</span>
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
.container { max-width: 980px; margin: 0 auto; padding: 18px; }

.back{
  border:none; background:transparent; cursor:pointer;
  color:#1c4b7a; font-weight:800;
  padding: 6px 0;
}

.title{
  margin: 8px 0 14px;
  font-size: 22px;
  font-weight: 900;
  color:#12263a;
}

.loading{ padding:24px 0; color:#2a4b73; }

.subalbums{ margin: 6px 0 18px; }
.h3{ margin:0 0 10px; font-size: 14px; color:#1c3554; text-transform: uppercase; letter-spacing:.06em; }

.gridAlbums{
  display:grid;
  grid-template-columns: repeat(4, minmax(0,1fr));
  gap:12px;
}
.albumCard{
  background:#fff;
  border:1px solid #eef2f6;
  border-radius:12px;
  padding:14px;
  cursor:pointer;
  text-align:left;
  transition: transform .12s ease, border-color .12s ease, box-shadow .12s ease;
}
.albumCard:hover{
  transform: translateY(-1px);
  border-color:#dbe6f2;
  box-shadow: 0 10px 24px rgba(12,26,43,.08);
}
.albumName{ font-weight: 900; color:#12263a; }
.albumMeta{ margin-top: 6px; font-size:12px; color:#6c7f98; }

.heroWrap{
  position: relative;
  overflow: hidden;
  height: 300px;
  cursor: pointer;
  background:#e9eef6;
}
.heroImg{ width:100%; height:100%; object-fit: cover; display:block; }
.heroOverlay{
  position:absolute; inset:0;
  background: linear-gradient(180deg, rgba(0,0,0,0) 35%, rgba(3,34,71,.86) 100%);
}
.heroText{
  position:absolute; left: 18px; right: 18px; bottom: 16px;
  color:#fff;
}
.heroTitle{
  font-weight: 900; font-size: 18px; text-transform: uppercase;
  letter-spacing: .02em; line-height: 1.2;
}
.heroHint{ margin-top: 6px; font-size: 12px; opacity: .95; }

.gridPhotos{
  margin-top: 10px;
  display:grid;
  grid-template-columns: repeat(3, minmax(0,1fr));
  gap: 8px;
}
.thumbBtn{
  border:none; padding:0; cursor:pointer; background: transparent;
  overflow:hidden; height: 150px;
  display:flex; align-items:center; justify-content:center;
  background:#f2f2f2;
}
.thumbImg{
  width:100%; height:100%;
  object-fit: cover;
  display:block;
  transition: transform .18s ease;
}
.thumbBtn:hover .thumbImg{ transform: scale(1.02); }
.thumbNo{ color:#666; font-size:12px; }

.empty{
  padding: 18px;
  border:1px solid #eef2f6;
  border-radius: 12px;
  color:#2a4b73;
}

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

/* ✅ overlay superpuesto */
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

@media (max-width: 900px){
  .gridAlbums{ grid-template-columns: repeat(2, minmax(0,1fr)); }
  .gridPhotos{ grid-template-columns: repeat(2, minmax(0,1fr)); }
  .heroWrap{ height: 240px; }
  .modalBody{ min-height: 420px; }
}
@media (max-width: 820px){
  .infoOverlay{ flex-direction: column; align-items: flex-start; }
  .infoRight{ width: 100%; text-align:left; }
  .infoLine{ justify-content:flex-start; }
  .infoTitle{ font-size: 22px; }
  .infoDesc{ font-size: 14px; }
}
@media (max-width: 520px){
  .gridAlbums{ grid-template-columns: 1fr; }
  .gridPhotos{ grid-template-columns: 1fr; }
  .thumbBtn{ height: 190px; }
}
</style>
