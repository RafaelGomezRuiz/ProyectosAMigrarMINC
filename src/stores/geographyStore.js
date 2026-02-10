import { defineStore } from 'pinia'
import { ref } from 'vue'
import apiClient from '../api/axios'

const REGIONS_KEY = 'geo_regions'
const PROVINCES_KEY = (regionId) => `geo_provinces_${regionId}`
const MUNICIPALITIES_KEY = (provinceId) => `geo_municipalities_${provinceId}`

function readSession(key) {
  try {
    const raw = sessionStorage.getItem(key)
    return raw ? JSON.parse(raw) : null
  } catch {
    return null
  }
}

function writeSession(key, value) {
  try {
    sessionStorage.setItem(key, JSON.stringify(value))
  } catch {}
}

export const useGeographyStore = defineStore('geography', () => {
  const regions = ref([])
  const provincesByRegion = ref({})
  const municipalitiesByProvince = ref({})
  const isLoading = ref(false)

  function hydrateRegionsFromSession() {
    if (regions.value.length) return
    const cached = readSession(REGIONS_KEY)
    if (Array.isArray(cached)) regions.value = cached
  }

  function hydrateProvincesFromSession(regionId) {
    if (!regionId) return
    if (provincesByRegion.value[regionId]?.length) return
    const cached = readSession(PROVINCES_KEY(regionId))
    if (Array.isArray(cached)) provincesByRegion.value[regionId] = cached
  }

  function hydrateMunicipalitiesFromSession(provinceId) {
    if (!provinceId) return
    if (municipalitiesByProvince.value[provinceId]?.length) return
    const cached = readSession(MUNICIPALITIES_KEY(provinceId))
    if (Array.isArray(cached)) municipalitiesByProvince.value[provinceId] = cached
  }

  function normalizeArray(payload) {
    if (Array.isArray(payload)) return payload
    if (Array.isArray(payload?.data)) return payload.data
    if (Array.isArray(payload?.data?.data)) return payload.data.data
    return []
  }

  async function fetchRegions() {
    hydrateRegionsFromSession()
    if (regions.value.length) return regions.value

    isLoading.value = true
    try {
      const { data } = await apiClient.get('/admin/regions')
      const list = normalizeArray(data).map((r) => ({ id: r.id, label: r.name }))
      regions.value = list
      writeSession(REGIONS_KEY, list)
      return list
    } finally {
      isLoading.value = false
    }
  }

  async function fetchProvinces(regionId) {
    if (!regionId) return []
    hydrateProvincesFromSession(regionId)
    if (provincesByRegion.value[regionId]?.length) return provincesByRegion.value[regionId]

    isLoading.value = true
    try {
      const { data } = await apiClient.get('/admin/provinces', { params: { region_id: regionId } })
      const list = normalizeArray(data).map((p) => ({ id: p.id, label: p.name }))
      provincesByRegion.value[regionId] = list
      writeSession(PROVINCES_KEY(regionId), list)
      return list
    } finally {
      isLoading.value = false
    }
  }

  async function fetchMunicipalities(provinceId) {
    if (!provinceId) return []
    hydrateMunicipalitiesFromSession(provinceId)
    if (municipalitiesByProvince.value[provinceId]?.length) return municipalitiesByProvince.value[provinceId]

    isLoading.value = true
    try {
      const { data } = await apiClient.get('/admin/municipalities', { params: { province_id: provinceId } })
      const list = normalizeArray(data).map((m) => ({ id: m.id, label: m.name }))
      municipalitiesByProvince.value[provinceId] = list
      writeSession(MUNICIPALITIES_KEY(provinceId), list)
      return list
    } finally {
      isLoading.value = false
    }
  }

  return {
    regions,
    provincesByRegion,
    municipalitiesByProvince,
    isLoading,
    fetchRegions,
    fetchProvinces,
    fetchMunicipalities,
  }
})
