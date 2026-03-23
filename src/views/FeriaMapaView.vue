<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { useFeriaLocationsStore } from '@/stores/feriaLocationsStore'
import { useFeriaBonusStore } from '@/stores/feriaBonusStore'

import Card from 'primevue/card'
import Button from 'primevue/button'
import Message from 'primevue/message'

const locationsStore = useFeriaLocationsStore()
const bonusStore = useFeriaBonusStore()

const localError = ref('')
const locationMessage = ref('')
const locatingUser = ref(false)
const selectedFeatureId = ref('')
const searchQuery = ref('')
const now = ref(Date.now())
const userGeo = ref(null)

const viewport = reactive({
  scale: 1,
  x: 0,
  y: 0,
})

const dragState = reactive({
  active: false,
  startX: 0,
  startY: 0,
  originX: 0,
  originY: 0,
})

const filters = reactive({
  fair_id: null,
  pavilion_id: null,
  onlyActivePoints: false,
})

const layers = reactive({
  pavilions: true,
  stands: true,
  bathrooms: true,
  accesses: true,
  stage: true,
  food: true,
  info: true,
  points: true,
  agenda: true,
})

const routeNodes = {
  entranceWest: { x: 20, y: 39, label: 'Acceso oeste' },
  entranceNorth: { x: 53, y: 28, label: 'Acceso norte' },
  entranceEast: { x: 76, y: 27, label: 'Acceso este' },
  entranceSouth: { x: 90, y: 82, label: 'Acceso de emergencias' },
  plazaWest: { x: 29, y: 44, label: 'Plaza oeste' },
  theaterNorth: { x: 51, y: 35, label: 'Frente norte del teatro' },
  theaterEast: { x: 72, y: 49, label: 'Costado este del teatro' },
  theaterSouth: { x: 60, y: 64, label: 'Plaza sur del teatro' },
  bottomWest: { x: 40, y: 76, label: 'Corredor sur oeste' },
  bottomCenter: { x: 60, y: 78, label: 'Corredor central de pabellones' },
  bottomEast: { x: 82, y: 80, label: 'Corredor sur este' },
  abNode: { x: 77, y: 42, label: 'Bloque A y B' },
  tarimaNode: { x: 80, y: 56, label: 'Tarima principal' },
  artesaniaNode: { x: 73, y: 58, label: 'Zona de artesania' },
}

const routeGraph = {
  entranceWest: ['plazaWest'],
  plazaWest: ['entranceWest', 'theaterNorth', 'theaterSouth'],
  theaterNorth: ['plazaWest', 'entranceNorth', 'theaterEast'],
  entranceNorth: ['theaterNorth', 'entranceEast'],
  entranceEast: ['entranceNorth', 'abNode', 'tarimaNode'],
  abNode: ['entranceEast', 'theaterEast'],
  theaterEast: ['abNode', 'theaterNorth', 'tarimaNode', 'theaterSouth'],
  tarimaNode: ['entranceEast', 'theaterEast', 'artesaniaNode', 'bottomEast'],
  artesaniaNode: ['tarimaNode', 'theaterSouth'],
  theaterSouth: ['plazaWest', 'theaterEast', 'artesaniaNode', 'bottomWest', 'bottomCenter'],
  bottomWest: ['theaterSouth', 'bottomCenter'],
  bottomCenter: ['bottomWest', 'theaterSouth', 'bottomEast'],
  bottomEast: ['bottomCenter', 'tarimaNode', 'entranceSouth'],
  entranceSouth: ['bottomEast'],
}

const slotBlueprints = [
  { id: 'bonolibros', label: 'Bonolibros', category: 'feature', tone: 'teal', x: 24, y: 71, w: 12, h: 7, angle: -4, anchor: 'bottomWest', notes: 'Zona de activaciones y registro de bono libro.' },
  { id: 'comics', label: 'Pabellon Comics', category: 'pavilion', tone: 'indigo', x: 38, y: 72, w: 13, h: 10, angle: -4, anchor: 'bottomWest', notes: 'Franja cultural principal.' },
  { id: 'provincial', label: 'Pabellon Provincial', category: 'pavilion', tone: 'blue', x: 49, y: 74, w: 13, h: 10, angle: -4, anchor: 'bottomCenter', notes: 'Muestra territorial y editoriales.' },
  { id: 'libros', label: 'Pabellon Libros', category: 'pavilion', tone: 'navy', x: 60, y: 74, w: 25, h: 10, angle: -4, anchor: 'bottomCenter', notes: 'Corredor principal de libros y editoras.' },
  { id: 'infantil', label: 'Pabellon Infantil', category: 'pavilion', tone: 'royal', x: 83, y: 78, w: 10, h: 9, angle: -4, anchor: 'bottomEast', notes: 'Zona familiar e infantil.' },
  { id: 'artesania', label: 'Artesania', category: 'pavilion', tone: 'orange', x: 70, y: 55, w: 8, h: 8, angle: -28, anchor: 'artesaniaNode', notes: 'Artesania y oficios creativos.' },
  { id: 'tarima', label: 'Tarima', category: 'feature', tone: 'sky', x: 77, y: 51, w: 10, h: 10, angle: 0, anchor: 'tarimaNode', notes: 'Programacion y actividades en vivo.' },
  { id: 'ab', label: 'A & B', category: 'pavilion', tone: 'green', x: 74, y: 35, w: 8, h: 16, angle: -6, anchor: 'abNode', notes: 'Bloque lateral de pabellones.' },
  { id: 'editora', label: 'Editora Nacional', category: 'feature', tone: 'emerald', x: 62, y: 58, w: 11, h: 9, angle: 0, anchor: 'theaterSouth', notes: 'Homenajes y muestras editoriales.' },
  { id: 'cine', label: 'Pantalla Cinetamateca', category: 'feature', tone: 'rose', x: 86, y: 64, w: 10, h: 7, angle: 0, anchor: 'bottomEast', notes: 'Zona audiovisual y proyecciones.' },
]

function normalizeText(value) {
  return String(value || '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
}

function keywordScore(source, keywords) {
  return keywords.reduce((score, keyword) => score + (source.includes(keyword) ? 1 : 0), 0)
}

function haversineDistance(aLat, aLng, bLat, bLng) {
  const toRad = (value) => (value * Math.PI) / 180
  const dLat = toRad(bLat - aLat)
  const dLng = toRad(bLng - aLng)
  const a =
    Math.sin(dLat / 2) * Math.sin(dLat / 2) +
    Math.cos(toRad(aLat)) * Math.cos(toRad(bLat)) * Math.sin(dLng / 2) * Math.sin(dLng / 2)
  return 6371000 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a))
}

function clamp(value, min, max) {
  return Math.min(Math.max(value, min), max)
}

function shortestPath(graph, start, end) {
  if (!start || !end || !graph[start] || !graph[end]) return []
  if (start === end) return [start]

  const queue = [[start]]
  const visited = new Set([start])

  while (queue.length) {
    const path = queue.shift()
    const node = path[path.length - 1]
    for (const next of graph[node] || []) {
      if (visited.has(next)) continue
      const candidate = [...path, next]
      if (next === end) return candidate
      visited.add(next)
      queue.push(candidate)
    }
  }

  return []
}

const slotMatchers = {
  bonolibros: ['bonolibro', 'bono libro'],
  comics: ['comic'],
  provincial: ['provincial'],
  libros: ['libro', 'editorial'],
  infantil: ['infantil', 'nino', 'nina', 'kids'],
  artesania: ['artesania', 'artesanal', 'manualidades'],
  tarima: ['tarima', 'escenario', 'stage'],
  ab: ['a & b', 'a&b', 'a y b', 'bloque a', 'bloque b'],
  editora: ['editora nacional', 'homenaje'],
  cine: ['cinemateca', 'cine', 'audiovisual'],
}

const pavilionsFiltered = computed(() =>
  locationsStore.pavilions.filter((p) => !filters.fair_id || Number(p.fair_id) === Number(filters.fair_id))
)

const standsFiltered = computed(() =>
  locationsStore.stands.filter((s) => {
    if (filters.fair_id && Number(s.fair_id) !== Number(filters.fair_id)) return false
    if (filters.pavilion_id && Number(s.pavilion_id) !== Number(filters.pavilion_id)) return false
    return true
  })
)

const pointsFiltered = computed(() =>
  bonusStore.points.filter((sp) => {
    if (filters.fair_id && sp.fair_id != null && Number(sp.fair_id) !== Number(filters.fair_id)) return false
    if (filters.pavilion_id && sp.pavilion_id != null && Number(sp.pavilion_id) !== Number(filters.pavilion_id)) return false
    if (filters.onlyActivePoints && !sp.is_active) return false
    return true
  })
)

const standsByPavilion = computed(() => {
  const map = new Map()
  for (const stand of standsFiltered.value) {
    const key = stand.pavilion_id == null ? 'none' : Number(stand.pavilion_id)
    if (!map.has(key)) map.set(key, [])
    map.get(key).push(stand)
  }
  return map
})

const pointsByPavilion = computed(() => {
  const map = new Map()
  for (const point of pointsFiltered.value) {
    const key = point.pavilion_id == null ? 'none' : Number(point.pavilion_id)
    if (!map.has(key)) map.set(key, [])
    map.get(key).push(point)
  }
  return map
})

const mappedSlots = computed(() => {
  const remaining = [...pavilionsFiltered.value]
  const result = []

  for (const blueprint of slotBlueprints) {
    let matched = null
    const keywords = slotMatchers[blueprint.id] || []

    if (blueprint.category === 'pavilion') {
      let bestIndex = -1
      let bestScore = 0
      for (const [index, pavilion] of remaining.entries()) {
        const haystack = normalizeText(`${pavilion.name} ${pavilion.code} ${pavilion.description}`)
        const score = keywordScore(haystack, keywords)
        if (score > bestScore) {
          bestScore = score
          bestIndex = index
        }
      }

      if (bestIndex >= 0) matched = remaining.splice(bestIndex, 1)[0]
      else if (remaining.length) matched = remaining.shift()
    }

    const stands = matched?.id ? standsByPavilion.value.get(Number(matched.id)) || [] : []
    const points = matched?.id ? pointsByPavilion.value.get(Number(matched.id)) || [] : []

    result.push({
      ...blueprint,
      pavilion: matched,
      stands,
      points,
      activePoints: points.filter((point) => point.is_active).length,
      image: null,
      hours: '09:00 AM - 08:00 PM',
      cta: 'Ver ruta',
    })
  }

  return result
})

const visiblePavilionSlots = computed(() => mappedSlots.value.filter((slot) => slot.category === 'pavilion' && slot.pavilion))

const auxiliaryFeatures = computed(() =>
  locationsStore.mapZones
    .filter((feature) => !filters.fair_id || Number(feature.fair_id) === Number(filters.fair_id))
    .map((feature) => ({
      ...feature,
      id: String(feature.id),
      x: Number(feature.x_percent),
      y: Number(feature.y_percent),
      tone: feature.tone || 'slate',
      icon: feature.icon || 'pi pi-map-marker',
    }))
)

const selectedFeature = computed(() => {
  const mapped = mappedSlots.value.find((slot) => slot.id === selectedFeatureId.value && (slot.pavilion || slot.category !== 'pavilion'))
  if (mapped) return mapped
  const aux = auxiliaryFeatures.value.find((feature) => feature.id === selectedFeatureId.value)
  if (aux) return aux
  return visiblePavilionSlots.value[0] || mappedSlots.value[0] || auxiliaryFeatures.value[0]
})

const assignedPavilionIds = computed(() => {
  const used = new Set()
  for (const slot of mappedSlots.value) {
    if (slot.pavilion?.id) used.add(Number(slot.pavilion.id))
  }
  return used
})

const unassignedPavilions = computed(() =>
  pavilionsFiltered.value.filter((pavilion) => !assignedPavilionIds.value.has(Number(pavilion.id)))
)

const stats = computed(() => ({
  pavilions: pavilionsFiltered.value.length,
  stands: standsFiltered.value.length,
  points: pointsFiltered.value.length,
  activePoints: pointsFiltered.value.filter((point) => point.is_active).length,
}))

const agendaItems = computed(() =>
  locationsStore.mapEvents
    .filter((item) => !filters.fair_id || Number(item.fair_id) === Number(filters.fair_id))
    .map((item) => {
      const slot = mappedSlots.value.find((entry) => entry.id === item.slot_id)
      const starts = new Date(item.starts_at).getTime()
      const ends = new Date(item.ends_at || item.starts_at).getTime()
      const current = now.value
      const status = current >= starts && current <= ends ? 'live' : current < starts ? 'upcoming' : 'done'
      return {
        ...item,
        slot,
        slotId: item.slot_id,
        startsAt: item.starts_at,
        endsAt: item.ends_at || item.starts_at,
        place: item.place_label,
        status,
      }
    })
)

const agendaBySlot = computed(() => {
  const map = new Map()
  for (const item of agendaItems.value) {
    if (!item.slotId) continue
    if (!map.has(item.slotId)) map.set(item.slotId, [])
    map.get(item.slotId).push(item)
  }
  return map
})

const planHighlights = computed(() => [
  { id: 'route', label: 'Recorrido', value: `${stats.value.pavilions} pabellones`, accent: 'pink' },
  { id: 'stands', label: 'Stands', value: `${stats.value.stands} activos`, accent: 'blue' },
  { id: 'agenda', label: 'Agenda', value: `${agendaItems.value.filter((item) => item.status === 'live').length} en vivo`, accent: 'green' },
  { id: 'focus', label: 'Foco', value: selectedFeature.value?.pavilion?.code || selectedFeature.value?.name || selectedFeature.value?.label || 'Plano', accent: 'amber' },
])

const pulseNodes = computed(() => {
  const nodes = []
  for (const slot of mappedSlots.value) {
    if (!slot.pavilion && slot.category === 'pavilion') continue
    nodes.push({
      id: `${slot.id}-core`,
      x: slot.x + (slot.w / 2),
      y: slot.y + (slot.h / 2),
      size: Math.max(14, Math.min(28, 14 + slot.activePoints * 2 + (agendaBySlot.value.get(slot.id)?.length || 0) * 2)),
      active: slot.activePoints > 0 || (agendaBySlot.value.get(slot.id)?.some((item) => item.status === 'live') ?? false) || slot.category !== 'pavilion',
      delay: `${(slot.x + slot.y) / 20}s`,
    })
  }
  return nodes
})

const displayedAuxiliaryFeatures = computed(() =>
  auxiliaryFeatures.value.filter((feature) => {
    if (feature.type === 'bathrooms') return layers.bathrooms
    if (feature.type === 'accesses') return layers.accesses
    if (feature.type === 'stage') return layers.stage
    if (feature.type === 'food') return layers.food
    if (feature.type === 'info') return layers.info
    return true
  })
)

const displayedSlots = computed(() => mappedSlots.value.filter((slot) => (slot.category === 'pavilion' ? layers.pavilions : true)))

const standDots = computed(() => {
  if (!layers.stands) return []
  const dots = []
  for (const slot of visiblePavilionSlots.value) {
    const count = Math.min(slot.stands.length, 6)
    for (let index = 0; index < count; index += 1) {
      dots.push({
        id: `${slot.id}-stand-${index}`,
        x: slot.x + 1.8 + (index % 3) * 2.5,
        y: slot.y + slot.h - 2.2 - Math.floor(index / 3) * 2.2,
      })
    }
  }
  return dots
})

const scanPointDots = computed(() => {
  if (!layers.points) return []
  const dots = []
  for (const slot of visiblePavilionSlots.value) {
    const count = Math.min(slot.points.length, 4)
    for (let index = 0; index < count; index += 1) {
      dots.push({
        id: `${slot.id}-point-${index}`,
        x: slot.x + slot.w - 1.8 - index * 1.6,
        y: slot.y + 1.7,
        inactive: !slot.points[index]?.is_active,
      })
    }
  }
  return dots
})

const activeAgendaPins = computed(() => {
  if (!layers.agenda) return []
  return agendaItems.value
    .filter((item) => item.slot)
    .map((item) => ({
      id: item.id,
      x: item.slot.x + item.slot.w / 2,
      y: item.slot.y - 2.8,
      label: item.title,
      live: item.status === 'live',
    }))
})

const allSearchEntries = computed(() => {
  const results = []
  for (const slot of visiblePavilionSlots.value) {
    results.push({ id: `slot-${slot.id}`, type: 'pabellon', label: slot.pavilion.name, subtitle: slot.pavilion.code, featureId: slot.id })
  }
  for (const stand of standsFiltered.value.slice(0, 100)) {
    const owner = visiblePavilionSlots.value.find((slot) => slot.pavilion?.id === stand.pavilion_id)
    results.push({ id: `stand-${stand.id}`, type: 'stand', label: stand.name, subtitle: owner?.pavilion?.name || stand.code, featureId: owner?.id || '' })
  }
  for (const point of pointsFiltered.value.slice(0, 100)) {
    const owner = visiblePavilionSlots.value.find((slot) => slot.pavilion?.id === point.pavilion_id)
    results.push({ id: `point-${point.id}`, type: 'punto', label: point.name, subtitle: point.code, featureId: owner?.id || '' })
  }
  for (const item of agendaItems.value) {
    results.push({ id: item.id, type: 'agenda', label: item.title, subtitle: item.place, featureId: item.slotId })
  }
  for (const feature of auxiliaryFeatures.value) {
    results.push({ id: feature.id, type: feature.type, label: feature.name, subtitle: feature.description, featureId: feature.id })
  }
  return results
})

const searchResults = computed(() => {
  const query = normalizeText(searchQuery.value)
  if (!query) return []
  return allSearchEntries.value
    .filter((entry) => normalizeText(`${entry.label} ${entry.subtitle} ${entry.type}`).includes(query))
    .slice(0, 8)
})

const selectedRouteAnchor = computed(() => selectedFeature.value?.anchor || 'bottomCenter')

const startRouteAnchor = computed(() => {
  if (userGeo.value?.nearestAnchor) return userGeo.value.nearestAnchor
  return 'entranceNorth'
})

const routeNodeIds = computed(() => shortestPath(routeGraph, startRouteAnchor.value, selectedRouteAnchor.value))

const routePath = computed(() =>
  routeNodeIds.value
    .map((nodeId, index) => {
      const node = routeNodes[nodeId]
      if (!node) return null
      return `${index === 0 ? 'M' : 'L'} ${node.x * 10} ${node.y * 7.6}`
    })
    .filter(Boolean)
    .join(' ')
)

const routeSteps = computed(() => {
  if (!routeNodeIds.value.length) return []
  const steps = routeNodeIds.value.map((nodeId, index) => {
    const node = routeNodes[nodeId]
    if (index === 0) return `Inicia en ${node.label}.`
    if (index === routeNodeIds.value.length - 1) {
      return `Continua hasta ${node.label} y entra a ${selectedFeature.value?.pavilion?.name || selectedFeature.value?.name || selectedFeature.value?.label}.`
    }
    return `Avanza por ${node.label}.`
  })
  if (selectedFeature.value?.category === 'feature' || selectedFeature.value?.type) {
    steps.push(`Tu destino es ${selectedFeature.value?.name || selectedFeature.value?.label}.`)
  }
  return steps
})

const userMarkerStyle = computed(() => {
  const anchor = routeNodes[startRouteAnchor.value]
  if (!anchor) return null
  return { left: `${anchor.x}%`, top: `${anchor.y}%` }
})

const selectedAgenda = computed(() => {
  const key = selectedFeature.value?.id
  return key ? agendaBySlot.value.get(key) || [] : []
})

const selectedFeatureMetrics = computed(() => {
  if (!selectedFeature.value) return { stands: 0, points: 0, activePoints: 0 }
  return {
    stands: selectedFeature.value.stands?.length || 0,
    points: selectedFeature.value.points?.length || 0,
    activePoints: selectedFeature.value.activePoints || 0,
  }
})

function toneClass(item) {
  return `tone-${item.tone || 'slate'}`
}

function slotStyle(slot) {
  return {
    left: `${slot.x}%`,
    top: `${slot.y}%`,
    width: `${slot.w}%`,
    height: `${slot.h}%`,
    transform: `rotate(${slot.angle}deg)`,
  }
}

function markerStyle(feature) {
  return {
    left: `${feature.x}%`,
    top: `${feature.y}%`,
  }
}

function dotStyle(dot) {
  return {
    left: `${dot.x}%`,
    top: `${dot.y}%`,
  }
}

function agendaPinStyle(pin) {
  return {
    left: `${pin.x}%`,
    top: `${pin.y}%`,
  }
}

function selectFeature(feature) {
  selectedFeatureId.value = feature.id
  if (feature.pavilion?.id) {
    filters.pavilion_id = Number(feature.pavilion.id)
  } else {
    filters.pavilion_id = null
  }
}

function clearSelectedPavilion() {
  filters.pavilion_id = null
  selectedFeatureId.value = visiblePavilionSlots.value[0]?.id || ''
}

function selectSearchResult(result) {
  searchQuery.value = result.label
  if (!result.featureId) return
  const mapped = mappedSlots.value.find((slot) => slot.id === result.featureId)
  if (mapped) selectFeature(mapped)
  else {
    const aux = auxiliaryFeatures.value.find((feature) => feature.id === result.featureId)
    if (aux) selectFeature(aux)
  }
}

function zoomBy(delta) {
  viewport.scale = clamp(viewport.scale + delta, 1, 2.8)
}

function resetView() {
  viewport.scale = 1
  viewport.x = 0
  viewport.y = 0
}

function onWheel(event) {
  event.preventDefault()
  zoomBy(event.deltaY < 0 ? 0.15 : -0.15)
}

function beginDrag(event) {
  dragState.active = true
  dragState.startX = event.clientX
  dragState.startY = event.clientY
  dragState.originX = viewport.x
  dragState.originY = viewport.y
}

function onDrag(event) {
  if (!dragState.active || viewport.scale <= 1) return
  viewport.x = dragState.originX + (event.clientX - dragState.startX)
  viewport.y = dragState.originY + (event.clientY - dragState.startY)
}

function endDrag() {
  dragState.active = false
}

function findNearestPavilion(position) {
  const withCoords = pavilionsFiltered.value.filter(
    (pavilion) => pavilion.latitude != null && pavilion.longitude != null && !Number.isNaN(Number(pavilion.latitude)) && !Number.isNaN(Number(pavilion.longitude))
  )
  if (!withCoords.length) return null

  let nearest = null
  let shortest = Number.POSITIVE_INFINITY

  for (const pavilion of withCoords) {
    const distance = haversineDistance(
      position.coords.latitude,
      position.coords.longitude,
      Number(pavilion.latitude),
      Number(pavilion.longitude)
    )
    if (distance < shortest) {
      shortest = distance
      nearest = pavilion
    }
  }

  return nearest ? { pavilion: nearest, distance: shortest } : null
}

function useMyLocation() {
  if (!navigator.geolocation) {
    locationMessage.value = 'Tu navegador no soporta geolocalizacion.'
    return
  }

  locatingUser.value = true
  locationMessage.value = ''

  navigator.geolocation.getCurrentPosition(
    (position) => {
      const nearest = findNearestPavilion(position)
      if (nearest?.pavilion) {
        const slot = mappedSlots.value.find((item) => item.pavilion?.id === nearest.pavilion.id)
        userGeo.value = {
          latitude: position.coords.latitude,
          longitude: position.coords.longitude,
          nearestAnchor: slot?.anchor || 'entranceNorth',
        }
        if (slot) selectFeature(slot)
        locationMessage.value = `Estas cerca de ${nearest.pavilion.name}. Ruta guiada activada en el plano.`
      } else {
        userGeo.value = {
          latitude: position.coords.latitude,
          longitude: position.coords.longitude,
          nearestAnchor: 'entranceNorth',
        }
        locationMessage.value = 'Ubicacion detectada. No pude asociarla a un pabellon exacto.'
      }
      locatingUser.value = false
    },
    () => {
      locatingUser.value = false
      locationMessage.value = 'No pude obtener tu ubicacion. Debes permitir acceso a la geolocalizacion.'
    },
    { enableHighAccuracy: true, timeout: 10000, maximumAge: 30000 }
  )
}

async function loadData() {
  localError.value = ''
  try {
    await Promise.all([
      locationsStore.fetchFairs(),
      locationsStore.fetchPavilions({ fair_id: filters.fair_id || undefined }),
      locationsStore.fetchStands({ fair_id: filters.fair_id || undefined }),
      locationsStore.fetchMapZones({ fair_id: filters.fair_id || undefined }),
      locationsStore.fetchMapEvents({ fair_id: filters.fair_id || undefined }),
      bonusStore.fetchPoints({
        fair_id: filters.fair_id || undefined,
        pavilion_id: filters.pavilion_id || undefined,
        active_only: false,
        type: undefined,
      }),
    ])
  } catch {
    localError.value = locationsStore.error || bonusStore.error || 'No se pudieron cargar los datos del plano.'
  }
}

async function reloadAll() {
  await loadData()
}

let clockTimer = null

watch(
  () => filters.fair_id,
  async () => {
    filters.pavilion_id = null
    await loadData()
  }
)

watch(
  () => filters.pavilion_id,
  async () => {
    await bonusStore.fetchPoints({
      fair_id: filters.fair_id || undefined,
      pavilion_id: filters.pavilion_id || undefined,
      active_only: false,
      type: undefined,
    }).catch(() => {})
  }
)

watch(visiblePavilionSlots, (slots) => {
  if (!slots.length) {
    selectedFeatureId.value = auxiliaryFeatures.value[0]?.id || ''
    return
  }
  const exists = slots.some((slot) => slot.id === selectedFeatureId.value) || auxiliaryFeatures.value.some((feature) => feature.id === selectedFeatureId.value)
  if (!exists) selectedFeatureId.value = slots[0].id
}, { immediate: true })

onMounted(async () => {
  await loadData()
  clockTimer = window.setInterval(() => {
    now.value = Date.now()
  }, 60000)
  window.addEventListener('mousemove', onDrag)
  window.addEventListener('mouseup', endDrag)
})

onBeforeUnmount(() => {
  if (clockTimer) window.clearInterval(clockTimer)
  window.removeEventListener('mousemove', onDrag)
  window.removeEventListener('mouseup', endDrag)
})
</script>

<template>
  <div class="space-y-4">
    <Card class="feria-map-shell">
      <template #title>Mapa Interactivo Premium</template>
      <template #subtitle>Ruta guiada, zoom, agenda, capas y exploracion visual del recinto</template>
      <template #content>
        <div class="top-toolbar">
          <div class="toolbar-main">
            <div class="field">
              <label>Feria</label>
              <select v-model="filters.fair_id" class="ui-input">
                <option :value="null">Todas las ferias</option>
                <option v-for="fair in locationsStore.fairs" :key="fair.id" :value="fair.id">{{ fair.name }} ({{ fair.code }})</option>
              </select>
            </div>

            <div class="field">
              <label>Buscar</label>
              <input v-model="searchQuery" class="ui-input" type="text" placeholder="Pabellon, stand, agenda, punto informativo..." />
              <div v-if="searchResults.length" class="search-panel">
                <button v-for="result in searchResults" :key="result.id" type="button" class="search-row" @click="selectSearchResult(result)">
                  <strong>{{ result.label }}</strong>
                  <span>{{ result.type }} · {{ result.subtitle }}</span>
                </button>
              </div>
            </div>

            <div class="field compact">
              <label>Pabellon</label>
              <select v-model="filters.pavilion_id" class="ui-input">
                <option :value="null">Todos</option>
                <option v-for="slot in visiblePavilionSlots" :key="slot.id" :value="slot.pavilion.id">{{ slot.pavilion.name }}</option>
              </select>
            </div>
          </div>

          <div class="toolbar-actions">
            <label class="toggle-chip">
              <input v-model="filters.onlyActivePoints" type="checkbox" />
              <span>Solo puntos activos</span>
            </label>
            <Button label="Usar mi ubicacion" icon="pi pi-map-marker" outlined severity="contrast" @click="useMyLocation" :loading="locatingUser" />
            <Button label="Recargar" icon="pi pi-refresh" @click="reloadAll" :loading="locationsStore.loadingFairs || locationsStore.loadingPavilions || locationsStore.loadingStands || bonusStore.loadingPoints" />
            <Button label="Reset vista" icon="pi pi-search-minus" severity="secondary" outlined @click="resetView" />
            <Button v-if="filters.pavilion_id" label="Limpiar" severity="secondary" text @click="clearSelectedPavilion" />
          </div>
        </div>

        <Message v-if="localError" severity="error" :closable="false" class="mb-4">{{ localError }}</Message>
        <Message v-if="locationMessage" severity="success" :closable="false" class="mb-4">{{ locationMessage }}</Message>

        <div class="stats-row">
          <div v-for="highlight in planHighlights" :key="highlight.id" class="stat-card" :class="`accent-${highlight.accent}`">
            <span class="stat-label">{{ highlight.label }}</span>
            <strong class="stat-value">{{ highlight.value }}</strong>
          </div>
        </div>

        <div class="plan-layout">
          <section class="plan-stage">
            <div class="layers-strip">
              <label class="layer-pill"><input v-model="layers.pavilions" type="checkbox" /> Pabellones</label>
              <label class="layer-pill"><input v-model="layers.stands" type="checkbox" /> Stands</label>
              <label class="layer-pill"><input v-model="layers.bathrooms" type="checkbox" /> Banos</label>
              <label class="layer-pill"><input v-model="layers.accesses" type="checkbox" /> Accesos</label>
              <label class="layer-pill"><input v-model="layers.stage" type="checkbox" /> Tarima</label>
              <label class="layer-pill"><input v-model="layers.food" type="checkbox" /> Comida</label>
              <label class="layer-pill"><input v-model="layers.info" type="checkbox" /> Info</label>
              <label class="layer-pill"><input v-model="layers.points" type="checkbox" /> Puntos</label>
              <label class="layer-pill"><input v-model="layers.agenda" type="checkbox" /> Agenda</label>
            </div>

            <div class="zoom-toolbar">
              <button type="button" class="zoom-btn" @click="zoomBy(0.2)">+</button>
              <button type="button" class="zoom-btn" @click="zoomBy(-0.2)">-</button>
              <span class="zoom-label">{{ Math.round(viewport.scale * 100) }}%</span>
            </div>

            <div class="site-plan-shell" @wheel="onWheel">
              <div
                class="site-plan-viewport"
                :style="{ transform: `translate(${viewport.x}px, ${viewport.y}px) scale(${viewport.scale})` }"
                @mousedown="beginDrag"
              >
                <div class="site-plan">
                  <div class="site-plan__aurora site-plan__aurora--one"></div>
                  <div class="site-plan__aurora site-plan__aurora--two"></div>
                  <div class="site-plan__grid"></div>

                  <svg class="site-plan__paths" viewBox="0 0 1000 760" preserveAspectRatio="none" aria-hidden="true">
                    <path class="route route-main" d="M110 70 L235 255 L205 330 L275 342 L335 614 L802 673 L880 681 L922 637" />
                    <path class="route route-secondary" d="M286 352 L284 272 L560 235 L698 213 L764 263 L785 503" />
                    <path class="route route-accent" d="M745 502 L810 447 L860 480" />
                    <path class="fence" d="M75 30 L185 40 L237 38 L115 145" />
                    <path class="fence alt" d="M333 618 L300 702 L856 734 L908 668 L974 682" />
                    <path v-if="routePath" class="route route-live" :d="routePath" />
                  </svg>

                  <div class="site-plan__north">NORTE</div>
                  <div class="site-plan__legend">
                    <div class="legend-title">Leyenda</div>
                    <div class="legend-item"><span class="legend-swatch legend-swatch--pink"></span> Recorrido peatonal</div>
                    <div class="legend-item"><span class="legend-swatch legend-swatch--orange"></span> Ruta guiada</div>
                    <div class="legend-item"><span class="legend-swatch legend-swatch--blue"></span> Pabellones</div>
                    <div class="legend-item"><span class="legend-swatch legend-swatch--sky"></span> Zonas especiales</div>
                  </div>

                  <div class="site-plan__theater">
                    <div class="theater-title">Gran Teatro del Cibao</div>
                    <div class="theater-subtitle">Nucleo central del recinto</div>
                  </div>

                  <div class="site-plan__perifoneo">Perifoneo</div>
                  <div v-if="layers.accesses" class="site-plan__entry site-plan__entry--west">Acceso vehicular<br />entrada</div>
                  <div v-if="layers.accesses" class="site-plan__entry site-plan__entry--north">Acceso peatonal</div>
                  <div v-if="layers.accesses" class="site-plan__entry site-plan__entry--east">Acceso vehicular<br />salida</div>
                  <div v-if="layers.accesses" class="site-plan__entry site-plan__entry--south">Acceso emergencias</div>

                  <div v-if="userMarkerStyle" class="user-marker" :style="userMarkerStyle">
                    <div class="user-marker__pulse"></div>
                    <div class="user-marker__core"></div>
                    <div class="user-marker__label">Estas aqui</div>
                  </div>

                  <div
                    v-for="node in pulseNodes"
                    :key="node.id"
                    class="pulse-node"
                    :class="{ active: node.active }"
                    :style="{ left: `${node.x}%`, top: `${node.y}%`, width: `${node.size}px`, height: `${node.size}px`, animationDelay: node.delay }"
                  ></div>

                  <span v-for="dot in standDots" :key="dot.id" class="stand-dot" :style="dotStyle(dot)"></span>
                  <span v-for="dot in scanPointDots" :key="dot.id" class="point-dot-map" :class="{ inactive: dot.inactive }" :style="dotStyle(dot)"></span>

                  <button
                    v-for="pin in activeAgendaPins"
                    :key="pin.id"
                    type="button"
                    class="agenda-pin"
                    :class="{ live: pin.live }"
                    :style="agendaPinStyle(pin)"
                    @click="selectFeature(mappedSlots.find((slot) => slot.id === agendaItems.find((item) => item.id === pin.id)?.slotId) || selectedFeature)"
                  >
                    <span>{{ pin.live ? 'EN VIVO' : 'PROX' }}</span>
                  </button>

                  <button
                    v-for="slot in displayedSlots"
                    :key="slot.id"
                    type="button"
                    class="plan-slot"
                    :class="[toneClass(slot), { 'is-selected': selectedFeature?.id === slot.id, 'is-empty': slot.category === 'pavilion' && !slot.pavilion }]"
                    :style="slotStyle(slot)"
                    @click="selectFeature(slot)"
                  >
                    <span class="slot-tag">{{ slot.category === 'pavilion' ? 'Pabellon' : 'Zona' }}</span>
                    <strong class="slot-title">{{ slot.pavilion?.name || slot.label }}</strong>
                    <span class="slot-code">{{ slot.pavilion?.code || slot.notes }}</span>
                    <span v-if="slot.pavilion" class="slot-meta">{{ slot.stands.length }} stands · {{ slot.activePoints }}/{{ slot.points.length }} puntos</span>
                    <span v-if="layers.agenda && agendaBySlot.get(slot.id)?.length" class="slot-badge">{{ agendaBySlot.get(slot.id).length }} agenda</span>
                  </button>

                  <button
                    v-for="feature in displayedAuxiliaryFeatures"
                    :key="feature.id"
                    type="button"
                    class="aux-marker"
                    :class="[toneClass(feature), { active: selectedFeature?.id === feature.id }]"
                    :style="markerStyle(feature)"
                    @click="selectFeature(feature)"
                  >
                    <i :class="feature.icon"></i>
                    <span>{{ feature.name }}</span>
                  </button>
                </div>
              </div>
            </div>

            <div class="bottom-rail">
              <button
                v-for="slot in visiblePavilionSlots"
                :key="`${slot.id}-rail`"
                type="button"
                class="rail-card"
                :class="{ active: selectedFeature?.id === slot.id }"
                @click="selectFeature(slot)"
              >
                <span class="rail-code">{{ slot.pavilion.code }}</span>
                <strong>{{ slot.pavilion.name }}</strong>
                <span>{{ slot.stands.length }} stands</span>
              </button>
            </div>
          </section>

          <aside class="plan-sidebar">
            <section class="detail-card hero-card">
              <p class="eyebrow">Destino activo</p>
              <h3>{{ selectedFeature?.pavilion?.name || selectedFeature?.name || selectedFeature?.label }}</h3>
              <p class="detail-copy">{{ selectedFeature?.pavilion?.description || selectedFeature?.description || selectedFeature?.notes }}</p>

              <div class="mini-preview" :class="toneClass(selectedFeature || { tone: 'slate' })">
                <div class="mini-preview__glow"></div>
                <div class="mini-preview__code">{{ selectedFeature?.pavilion?.code || selectedFeature?.type || 'zona' }}</div>
                <div class="mini-preview__title">{{ selectedFeature?.pavilion?.name || selectedFeature?.name || selectedFeature?.label }}</div>
                <div class="mini-preview__hours">{{ selectedFeature?.hours || '09:00 AM - 08:00 PM' }}</div>
              </div>

              <div class="detail-metrics">
                <div><span class="metric-value">{{ selectedFeatureMetrics.stands }}</span><span class="metric-label">Stands</span></div>
                <div><span class="metric-value">{{ selectedFeatureMetrics.points }}</span><span class="metric-label">Puntos</span></div>
                <div><span class="metric-value">{{ selectedFeatureMetrics.activePoints }}</span><span class="metric-label">Activos</span></div>
              </div>

              <div class="chips-wrap" v-if="selectedFeature?.stands?.length">
                <span v-for="stand in selectedFeature.stands.slice(0, 8)" :key="stand.id" class="mini-chip">{{ stand.name }}</span>
                <span v-if="selectedFeature.stands.length > 8" class="mini-chip muted">+{{ selectedFeature.stands.length - 8 }} mas</span>
              </div>
            </section>

            <section class="detail-card">
              <p class="eyebrow">Ruta paso a paso</p>
              <div class="route-start">Desde: {{ routeNodes[startRouteAnchor]?.label }}</div>
              <div class="steps-list">
                <div v-for="(step, index) in routeSteps" :key="`${index}-${step}`" class="step-row">
                  <span class="step-index">{{ index + 1 }}</span>
                  <span>{{ step }}</span>
                </div>
              </div>
            </section>

            <section class="detail-card">
              <p class="eyebrow">Agenda sobre el mapa</p>
              <div class="agenda-list">
                <button
                  v-for="item in agendaItems"
                  :key="item.id"
                  type="button"
                  class="agenda-row"
                  :class="item.status"
                  @click="item.slot && selectFeature(item.slot)"
                >
                  <div>
                    <strong>{{ item.title }}</strong>
                    <div class="agenda-meta">{{ new Date(item.startsAt).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) }} · {{ item.place }}</div>
                  </div>
                  <span class="agenda-status">{{ item.status === 'live' ? 'En vivo' : item.status === 'upcoming' ? 'Proximo' : 'Finalizado' }}</span>
                </button>
              </div>
            </section>

            <section class="detail-card" v-if="selectedAgenda.length">
              <p class="eyebrow">Tarjetas emergentes</p>
              <div class="popup-card" v-for="item in selectedAgenda" :key="item.id">
                <strong>{{ item.title }}</strong>
                <div class="agenda-meta">{{ new Date(item.startsAt).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) }} - {{ new Date(item.endsAt).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) }}</div>
                <p>{{ item.place }} · {{ item.type }}</p>
                <div class="popup-actions">
                  <Button label="Ir con ruta" size="small" @click="item.slot && selectFeature(item.slot)" />
                  <Button label="Ver zona" size="small" text @click="item.slot && selectFeature(item.slot)" />
                </div>
              </div>
            </section>

            <section class="detail-card">
              <p class="eyebrow">Zonas visibles</p>
              <div class="pavilion-list">
                <button
                  v-for="slot in visiblePavilionSlots"
                  :key="slot.id"
                  type="button"
                  class="pavilion-row"
                  :class="{ active: selectedFeature?.id === slot.id }"
                  @click="selectFeature(slot)"
                >
                  <div>
                    <strong>{{ slot.pavilion.name }}</strong>
                    <div class="row-subtitle">{{ slot.pavilion.code }}</div>
                  </div>
                  <div class="row-count">{{ slot.stands.length }}</div>
                </button>
              </div>

              <div v-if="unassignedPavilions.length" class="unassigned-box">
                <div class="unassigned-title">Pabellones sin slot visual</div>
                <div class="chips-wrap">
                  <span v-for="pavilion in unassignedPavilions" :key="pavilion.id" class="mini-chip muted">{{ pavilion.name }}</span>
                </div>
              </div>
            </section>
          </aside>
        </div>
      </template>
    </Card>
  </div>
</template>

<style scoped>
.feria-map-shell :deep(.p-card) {
  overflow: hidden;
  border: 1px solid rgba(15, 23, 42, 0.08);
  background:
    radial-gradient(circle at top left, rgba(255, 255, 255, 0.96), rgba(244, 247, 251, 0.94) 42%, rgba(232, 239, 246, 0.96)),
    linear-gradient(135deg, rgba(255, 255, 255, 0.84), rgba(228, 236, 244, 0.92));
  box-shadow: 0 30px 90px rgba(15, 23, 42, 0.12);
}

.top-toolbar,
.toolbar-main,
.toolbar-actions,
.stats-row,
.layers-strip,
.bottom-rail,
.chips-wrap,
.popup-actions {
  display: flex;
  gap: 0.75rem;
  flex-wrap: wrap;
}

.top-toolbar {
  justify-content: space-between;
  align-items: flex-end;
  margin-bottom: 1rem;
}

.toolbar-main {
  flex: 1;
  min-width: 0;
}

.toolbar-actions {
  align-items: center;
  justify-content: flex-end;
}

.field {
  position: relative;
  min-width: 220px;
  flex: 1 1 220px;
}

.field.compact {
  flex: 0 1 180px;
}

.field label {
  display: block;
  margin-bottom: 0.35rem;
  font-size: 0.78rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: #0f766e;
}

.ui-input {
  width: 100%;
  border: 1px solid rgba(148, 163, 184, 0.3);
  border-radius: 1rem;
  padding: 0.85rem 0.95rem;
  background: rgba(255, 255, 255, 0.82);
  color: #0f172a;
  outline: none;
}

.toggle-chip,
.layer-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.7rem 0.9rem;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.74);
  border: 1px solid rgba(148, 163, 184, 0.22);
  color: #334155;
  font-size: 0.83rem;
}

.search-panel {
  position: absolute;
  z-index: 20;
  top: calc(100% + 0.45rem);
  left: 0;
  right: 0;
  border-radius: 1rem;
  background: rgba(255, 255, 255, 0.96);
  border: 1px solid rgba(148, 163, 184, 0.2);
  box-shadow: 0 22px 45px rgba(15, 23, 42, 0.12);
  overflow: hidden;
}

.search-row {
  width: 100%;
  padding: 0.8rem 0.95rem;
  text-align: left;
  border-bottom: 1px solid rgba(148, 163, 184, 0.14);
  background: transparent;
}

.search-row:last-child {
  border-bottom: 0;
}

.search-row strong,
.search-row span {
  display: block;
}

.search-row span {
  margin-top: 0.2rem;
  font-size: 0.76rem;
  color: #64748b;
}

.stats-row {
  margin-bottom: 1rem;
}

.stat-card {
  min-width: 170px;
  padding: 0.95rem 1rem;
  border-radius: 1.15rem;
  background: rgba(15, 23, 42, 0.88);
  color: white;
}

.stat-label,
.metric-label,
.row-subtitle,
.agenda-meta {
  font-size: 0.76rem;
  color: rgba(255, 255, 255, 0.72);
}

.stat-value {
  display: block;
  margin-top: 0.25rem;
  font-size: 1.05rem;
  font-weight: 800;
}

.accent-pink { background: linear-gradient(135deg, #be185d, #ec4899); }
.accent-blue { background: linear-gradient(135deg, #1d4ed8, #0ea5e9); }
.accent-green { background: linear-gradient(135deg, #15803d, #10b981); }
.accent-amber { background: linear-gradient(135deg, #b45309, #f97316); }

.plan-layout {
  display: grid;
  gap: 1.25rem;
  grid-template-columns: minmax(0, 1.75fr) minmax(340px, 0.95fr);
}

.plan-stage,
.detail-card {
  position: relative;
  border-radius: 1.5rem;
  border: 1px solid rgba(148, 163, 184, 0.18);
  background: rgba(255, 255, 255, 0.72);
  backdrop-filter: blur(10px);
  box-shadow: 0 14px 36px rgba(15, 23, 42, 0.08);
}

.plan-stage {
  padding: 1rem;
}

.layers-strip {
  margin-bottom: 0.85rem;
}

.zoom-toolbar {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  margin-bottom: 0.8rem;
}

.zoom-btn {
  width: 2.2rem;
  height: 2.2rem;
  border-radius: 999px;
  background: #0f172a;
  color: #fff;
  font-weight: 800;
}

.zoom-label {
  color: #475569;
  font-size: 0.8rem;
  font-weight: 700;
}

.site-plan-shell {
  overflow: hidden;
  border-radius: 1.35rem;
  border: 1px solid rgba(148, 163, 184, 0.24);
  background: linear-gradient(180deg, #f9fbfd, #edf2f7 42%, #f5f7fb 100%);
  min-height: 760px;
}

.site-plan-viewport {
  width: 100%;
  height: 100%;
  transform-origin: center center;
  transition: transform 180ms ease;
  cursor: grab;
}

.site-plan-viewport:active {
  cursor: grabbing;
}

.site-plan {
  position: relative;
  min-height: 760px;
  overflow: hidden;
  background:
    radial-gradient(circle at 18% 16%, rgba(233, 245, 228, 0.96), rgba(233, 245, 228, 0.66) 18%, transparent 19%),
    radial-gradient(circle at 82% 25%, rgba(233, 245, 228, 0.96), rgba(233, 245, 228, 0.66) 20%, transparent 21%),
    radial-gradient(circle at 64% 92%, rgba(233, 245, 228, 0.96), rgba(233, 245, 228, 0.66) 22%, transparent 23%),
    linear-gradient(180deg, #f9fbfd, #edf2f7 42%, #f5f7fb 100%);
}

.site-plan__aurora,
.site-plan__grid,
.site-plan__north,
.site-plan__legend,
.site-plan__theater,
.site-plan__perifoneo,
.site-plan__entry,
.user-marker,
.pulse-node,
.stand-dot,
.point-dot-map,
.agenda-pin,
.aux-marker {
  position: absolute;
}

.site-plan__aurora {
  border-radius: 999px;
  filter: blur(36px);
  opacity: 0.42;
  pointer-events: none;
}

.site-plan__aurora--one {
  top: -4%;
  left: 10%;
  width: 26%;
  height: 18%;
  background: rgba(56, 189, 248, 0.2);
  animation: drift 14s ease-in-out infinite;
}

.site-plan__aurora--two {
  right: 8%;
  bottom: 10%;
  width: 24%;
  height: 16%;
  background: rgba(45, 212, 191, 0.18);
  animation: drift 16s ease-in-out infinite reverse;
}

.site-plan__grid {
  inset: 0;
  background-image:
    linear-gradient(rgba(148, 163, 184, 0.08) 1px, transparent 1px),
    linear-gradient(90deg, rgba(148, 163, 184, 0.08) 1px, transparent 1px);
  background-size: 44px 44px;
  pointer-events: none;
}

.site-plan__paths {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
}

.route,
.fence {
  fill: none;
  stroke-linecap: round;
  stroke-linejoin: round;
}

.route-main {
  stroke: #ff20da;
  stroke-width: 4;
}

.route-secondary {
  stroke: #ff20da;
  stroke-width: 3;
}

.route-accent {
  stroke: #4c2fff;
  stroke-width: 4;
}

.route-live {
  stroke: #f97316;
  stroke-width: 6;
  stroke-dasharray: 18 12;
  filter: drop-shadow(0 0 8px rgba(249, 115, 22, 0.3));
  animation: dash-move 18s linear infinite;
}

.fence {
  stroke: #7cf000;
  stroke-width: 4;
}

.fence.alt {
  stroke-width: 4.5;
}

.site-plan__north {
  top: 4%;
  left: 58%;
  color: rgba(100, 116, 139, 0.75);
  font-size: 0.76rem;
  font-weight: 700;
  letter-spacing: 0.16em;
}

.site-plan__legend {
  top: 2.5%;
  right: 3%;
  width: 240px;
  padding: 0.9rem 1rem;
  border-radius: 1rem;
  background: rgba(255, 255, 255, 0.92);
  border: 1px solid rgba(15, 23, 42, 0.12);
  box-shadow: 0 16px 35px rgba(15, 23, 42, 0.1);
}

.legend-title {
  margin-bottom: 0.75rem;
  font-size: 0.95rem;
  font-weight: 800;
  text-transform: uppercase;
}

.legend-item {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  margin-bottom: 0.45rem;
  color: #334155;
  font-size: 0.85rem;
}

.legend-swatch {
  width: 2.5rem;
  height: 0.75rem;
  border-radius: 999px;
}

.legend-swatch--pink { background: #ff20da; }
.legend-swatch--orange { background: #f97316; }
.legend-swatch--blue { background: #1d4ed8; }
.legend-swatch--sky { background: #38bdf8; }

.site-plan__theater {
  top: 35%;
  left: 39%;
  width: 29%;
  height: 23%;
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  border: 2px solid rgba(148, 163, 184, 0.55);
  border-radius: 0.7rem;
  background:
    repeating-linear-gradient(135deg, rgba(148, 163, 184, 0.14) 0 7px, transparent 7px 14px),
    rgba(255, 255, 255, 0.84);
}

.theater-title {
  font-size: 1.15rem;
  font-weight: 800;
  color: #1e293b;
}

.theater-subtitle,
.detail-copy,
.route-start,
.popup-card p {
  color: #64748b;
}

.site-plan__perifoneo {
  top: 62%;
  left: 36%;
  color: #334155;
  font-size: 0.86rem;
  font-weight: 600;
}

.site-plan__entry {
  color: #334155;
  font-size: 0.7rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  text-align: center;
}

.site-plan__entry--west { top: 37%; left: 19%; }
.site-plan__entry--north { top: 29%; left: 50%; }
.site-plan__entry--east { top: 26%; left: 72%; }
.site-plan__entry--south { top: 82%; right: 8%; }

.user-marker {
  transform: translate(-50%, -50%);
  z-index: 4;
}

.user-marker__pulse {
  position: absolute;
  inset: -12px;
  border-radius: 999px;
  background: rgba(37, 99, 235, 0.18);
  animation: pulse-ring 2s ease-out infinite;
}

.user-marker__core {
  position: relative;
  width: 18px;
  height: 18px;
  border-radius: 999px;
  border: 3px solid #fff;
  background: #2563eb;
  box-shadow: 0 10px 24px rgba(37, 99, 235, 0.32);
}

.user-marker__label {
  margin-top: 0.6rem;
  margin-left: -1.6rem;
  padding: 0.35rem 0.55rem;
  border-radius: 999px;
  background: rgba(15, 23, 42, 0.88);
  color: #fff;
  font-size: 0.72rem;
  font-weight: 700;
  white-space: nowrap;
}

.pulse-node,
.stand-dot,
.point-dot-map {
  transform: translate(-50%, -50%);
  pointer-events: none;
}

.pulse-node {
  border-radius: 999px;
  border: 2px solid rgba(255, 255, 255, 0.95);
  background: rgba(148, 163, 184, 0.58);
  box-shadow: 0 0 0 8px rgba(148, 163, 184, 0.14);
  z-index: 1;
}

.pulse-node.active {
  background: rgba(22, 163, 74, 0.92);
  animation: pulse-ring 2.4s ease-out infinite;
}

.stand-dot,
.point-dot-map {
  width: 8px;
  height: 8px;
  border-radius: 999px;
  z-index: 3;
}

.stand-dot {
  background: rgba(255, 255, 255, 0.9);
}

.point-dot-map {
  background: #16a34a;
  box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.18);
}

.point-dot-map.inactive {
  background: #94a3b8;
  box-shadow: 0 0 0 4px rgba(148, 163, 184, 0.14);
}

.agenda-pin {
  transform: translate(-50%, -50%);
  z-index: 4;
  border-radius: 999px;
  padding: 0.3rem 0.55rem;
  background: rgba(15, 23, 42, 0.88);
  color: #fff;
  font-size: 0.64rem;
  font-weight: 800;
}

.agenda-pin.live {
  background: linear-gradient(135deg, #dc2626, #f97316);
  animation: float 2.4s ease-in-out infinite;
}

.plan-slot {
  position: absolute;
  z-index: 3;
  display: flex;
  flex-direction: column;
  justify-content: flex-end;
  gap: 0.2rem;
  padding: 0.75rem;
  border-radius: 1rem;
  border: 1px solid rgba(255, 255, 255, 0.35);
  color: white;
  text-align: left;
  box-shadow: 0 18px 34px rgba(15, 23, 42, 0.15);
  transition: transform 160ms ease, box-shadow 160ms ease, outline 160ms ease;
}

.plan-slot:hover,
.plan-slot.is-selected {
  outline: 3px solid rgba(255, 255, 255, 0.7);
  box-shadow: 0 24px 44px rgba(15, 23, 42, 0.22);
}

.plan-slot.is-empty {
  opacity: 0.42;
}

.slot-tag,
.slot-badge,
.rail-code,
.eyebrow,
.agenda-status {
  text-transform: uppercase;
  letter-spacing: 0.08em;
  font-weight: 800;
}

.slot-tag,
.slot-badge {
  align-self: flex-start;
  padding: 0.18rem 0.45rem;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.18);
  font-size: 0.62rem;
}

.slot-badge {
  margin-top: 0.25rem;
}

.slot-title {
  font-size: 0.94rem;
  line-height: 1.1;
}

.slot-code,
.slot-meta {
  font-size: 0.72rem;
}

.aux-marker {
  transform: translate(-50%, -50%);
  z-index: 4;
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.42rem 0.6rem;
  border-radius: 999px;
  color: #fff;
  box-shadow: 0 12px 28px rgba(15, 23, 42, 0.16);
}

.aux-marker.active {
  outline: 3px solid rgba(255, 255, 255, 0.72);
}

.aux-marker span {
  font-size: 0.7rem;
  font-weight: 700;
}

.tone-teal { background: linear-gradient(150deg, #0f766e, #14b8a6); }
.tone-indigo { background: linear-gradient(150deg, #1d4ed8, #3730a3); }
.tone-blue { background: linear-gradient(150deg, #2563eb, #0284c7); }
.tone-navy { background: linear-gradient(150deg, #1e3a8a, #0f766e); }
.tone-royal { background: linear-gradient(150deg, #312e81, #1d4ed8); }
.tone-orange { background: linear-gradient(150deg, #ea580c, #fb923c); }
.tone-sky { background: linear-gradient(150deg, #0ea5e9, #38bdf8); }
.tone-green { background: linear-gradient(150deg, #65a30d, #16a34a); }
.tone-emerald { background: linear-gradient(150deg, #059669, #34d399); }
.tone-rose { background: linear-gradient(150deg, #be123c, #fb7185); }
.tone-slate { background: linear-gradient(150deg, #475569, #94a3b8); }
.tone-amber { background: linear-gradient(150deg, #b45309, #f59e0b); }
.tone-cyan { background: linear-gradient(150deg, #0f766e, #06b6d4); }
.tone-fuchsia { background: linear-gradient(150deg, #be185d, #d946ef); }

.bottom-rail {
  margin-top: 0.95rem;
  overflow-x: auto;
  padding-bottom: 0.2rem;
}

.rail-card {
  min-width: 160px;
  padding: 0.9rem 1rem;
  border-radius: 1rem;
  background: rgba(255, 255, 255, 0.82);
  border: 1px solid rgba(148, 163, 184, 0.2);
  text-align: left;
}

.rail-card.active {
  border-color: rgba(29, 78, 216, 0.36);
  box-shadow: 0 12px 28px rgba(15, 23, 42, 0.08);
}

.rail-card span,
.rail-card strong {
  display: block;
}

.rail-code {
  color: #0f766e;
  font-size: 0.68rem;
}

.plan-sidebar {
  display: grid;
  gap: 1rem;
}

.detail-card {
  padding: 1.1rem;
}

.hero-card {
  overflow: hidden;
}

.eyebrow {
  margin: 0 0 0.3rem;
  color: #0f766e;
  font-size: 0.72rem;
}

.detail-card h3 {
  margin: 0;
  font-size: 1.3rem;
  color: #0f172a;
}

.mini-preview {
  position: relative;
  overflow: hidden;
  margin-top: 1rem;
  padding: 1rem;
  border-radius: 1.2rem;
  color: white;
}

.mini-preview__glow {
  position: absolute;
  inset: auto -10% -40% auto;
  width: 180px;
  height: 180px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.16);
  filter: blur(20px);
}

.mini-preview__code {
  position: relative;
  font-size: 0.72rem;
  opacity: 0.85;
}

.mini-preview__title {
  position: relative;
  margin-top: 0.35rem;
  font-size: 1.15rem;
  font-weight: 800;
}

.mini-preview__hours {
  position: relative;
  margin-top: 0.35rem;
  font-size: 0.82rem;
  opacity: 0.88;
}

.detail-metrics {
  display: grid;
  gap: 0.75rem;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  margin: 1rem 0;
}

.detail-metrics > div {
  padding: 0.85rem;
  border-radius: 1rem;
  background: rgba(15, 23, 42, 0.04);
}

.metric-value {
  display: block;
  font-size: 1.25rem;
  font-weight: 800;
  color: #0f172a;
}

.mini-chip {
  padding: 0.42rem 0.68rem;
  border-radius: 999px;
  background: rgba(8, 47, 73, 0.08);
  color: #0f172a;
  font-size: 0.78rem;
  font-weight: 600;
}

.mini-chip.muted {
  background: rgba(148, 163, 184, 0.18);
  color: #475569;
}

.steps-list,
.agenda-list,
.pavilion-list {
  display: grid;
  gap: 0.7rem;
}

.step-row,
.agenda-row,
.pavilion-row,
.popup-card {
  border-radius: 1rem;
  border: 1px solid rgba(148, 163, 184, 0.18);
  background: rgba(248, 250, 252, 0.84);
}

.step-row {
  display: flex;
  gap: 0.7rem;
  padding: 0.85rem 0.95rem;
  align-items: flex-start;
}

.step-index {
  width: 1.8rem;
  height: 1.8rem;
  border-radius: 999px;
  background: #0f172a;
  color: #fff;
  display: grid;
  place-items: center;
  font-size: 0.76rem;
  font-weight: 800;
  flex: 0 0 auto;
}

.agenda-row,
.pavilion-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  width: 100%;
  padding: 0.9rem 1rem;
  text-align: left;
}

.agenda-row.live {
  border-color: rgba(249, 115, 22, 0.28);
  box-shadow: 0 10px 24px rgba(249, 115, 22, 0.08);
}

.agenda-row.upcoming {
  border-color: rgba(37, 99, 235, 0.22);
}

.agenda-status {
  color: #0f766e;
  font-size: 0.64rem;
}

.popup-card {
  padding: 0.95rem 1rem;
}

.popup-card strong {
  display: block;
  color: #0f172a;
}

.row-count {
  min-width: 2rem;
  height: 2rem;
  display: grid;
  place-items: center;
  border-radius: 999px;
  background: rgba(15, 118, 110, 0.1);
  color: #0f766e;
  font-weight: 800;
}

.pavilion-row.active {
  border-color: rgba(14, 116, 144, 0.38);
  box-shadow: 0 10px 22px rgba(15, 23, 42, 0.08);
}

.unassigned-box {
  margin-top: 1rem;
  padding-top: 1rem;
  border-top: 1px dashed rgba(148, 163, 184, 0.45);
}

.unassigned-title {
  font-size: 0.82rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: #64748b;
}

@keyframes pulse-ring {
  0% { box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.28); }
  70% { box-shadow: 0 0 0 16px rgba(22, 163, 74, 0); }
  100% { box-shadow: 0 0 0 0 rgba(22, 163, 74, 0); }
}

@keyframes drift {
  0%, 100% { transform: translate3d(0, 0, 0) scale(1); }
  50% { transform: translate3d(12px, -10px, 0) scale(1.06); }
}

@keyframes dash-move {
  to { stroke-dashoffset: -300; }
}

@keyframes float {
  0%, 100% { transform: translate(-50%, -50%) translateY(0); }
  50% { transform: translate(-50%, -50%) translateY(-4px); }
}

@media (max-width: 1279px) {
  .plan-layout {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 900px) {
  .top-toolbar {
    flex-direction: column;
    align-items: stretch;
  }

  .toolbar-actions {
    justify-content: flex-start;
  }

  .site-plan-shell,
  .site-plan {
    min-height: 620px;
  }

  .site-plan__legend {
    width: auto;
    right: 1rem;
    left: 1rem;
    top: 1rem;
  }
}

@media (max-width: 640px) {
  .detail-metrics {
    grid-template-columns: 1fr;
  }

  .field {
    min-width: 100%;
  }

  .site-plan-shell,
  .site-plan {
    min-height: 560px;
  }

  .site-plan__legend,
  .site-plan__north,
  .aux-marker span,
  .site-plan__grid,
  .site-plan__aurora {
    display: none;
  }

  .plan-slot {
    padding: 0.55rem;
  }

  .slot-title {
    font-size: 0.76rem;
  }

  .slot-code,
  .slot-meta {
    font-size: 0.6rem;
  }
}
</style>
