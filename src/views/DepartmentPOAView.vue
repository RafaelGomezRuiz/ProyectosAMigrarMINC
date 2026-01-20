<script setup lang="ts">
import { ref, onMounted } from 'vue'
import axios from 'axios'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'

import Card from 'primevue/card'
import Toolbar from 'primevue/toolbar'
import DataTable from 'primevue/datatable'
import Column from 'primevue/column'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Tag from 'primevue/tag'
import ProgressSpinner from 'primevue/progressspinner'

import apiClient from '../api/axios' // 👈 cliente LOCAL del POA (http://127.0.0.1:8000/api)

// 👇 Cliente HTTP para el sistema de RRHH
const hrApi = axios.create({
  baseURL: 'https://api-sgrh-backend.azurewebsites.net/api',
    // baseURL: 'http://127.0.0.1:8001/api',

  withCredentials: false,
  headers: { Accept: 'application/json' },
})

// Add token to hrApi requests
hrApi.interceptors.request.use((config) => {
  const token = localStorage.getItem('token');
  const tokenType = localStorage.getItem('token_type') || 'Bearer';

  if (token) {
    config.headers.Authorization = `${tokenType} ${token}`;
  }

  return config;
});

const toast = useToast()
const confirm = useConfirm()

/** ========== TIPOS ========== */
interface RemoteDepartment {
  id: number
  nombre: string
  descripcion?: string
  parent_id?: number | null
}

interface RemotePagination {
  current_page?: number
  last_page?: number
  total?: number
  from?: number
  to?: number
}

interface LocalDepartment {
  id: number
  name: string
  description?: string | null
  type?: 'misional' | 'transversal' | string
  external_id?: number | null
  external_source?: string | null
}

/** ========== STATE RRHH (FUENTE) ========== */
const remoteDepartments = ref<RemoteDepartment[]>([])
const remotePagination = ref<RemotePagination>({})
const remoteLoading = ref(false)
const remoteSearch = ref('')
const remotePage = ref(1)

/** ========== STATE POA (DESTINO) ========== */
const localDepartments = ref<LocalDepartment[]>([])
const localLoading = ref(false)

// const toast = useToast()
// const confirm = useConfirm()

/** ========== CARGAR RRHH VIA API POA ========== */
const fetchRemoteDepartments = async (page = 1) => {
  remoteLoading.value = true
  try {
    const params: Record<string, any> = { page }
    if (remoteSearch.value) params.search = remoteSearch.value

    const { data } = await hrApi.get('/admin/departments', { params })

    const rows = Array.isArray(data.data) ? data.data : []
    remoteDepartments.value = rows.filter((d: any) => d)

    remotePagination.value = {
      current_page: data.current_page,
      last_page: data.last_page,
      total: data.total,
      from: data.from,
      to: data.to,
    }

    remotePage.value = data.current_page ?? page
  } catch (e) {
    console.error('RRHH error:', e)
    toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudieron cargar los departamentos desde RRHH.', life: 3500 })
  } finally {
    remoteLoading.value = false
  }
}

/** ========== CARGAR DEPARTAMENTOS DEL POA ========== */
const fetchLocalDepartments = async () => {
  localLoading.value = true
  try {
    const { data } = await apiClient.get('/admin/departments')
    localDepartments.value = Array.isArray(data) ? data : data.data ?? []
  } catch (e) {
    toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudieron cargar los departamentos del POA.', life: 3500 })
  } finally {
    localLoading.value = false
  }
}

/** ========== IMPORTAR DEPARTAMENTO RRHH → POA ========== */
const importDepartment = async (dept: RemoteDepartment, type: 'misional' | 'transversal') => {
  try {
    const exists = localDepartments.value.find(d => d.external_id === dept.id && d.type === type)
    if (exists) {
      toast.add({ severity: 'info', summary: 'Ya existe', detail: `Este departamento ya está como ${type}.`, life: 3000 })
      return
    }

    const payload = {
      name: dept.name,
      description: dept.descripcion ?? '',
      type,
      code: dept.id,
      parent_id: dept.parent_id ?? null,
      external_id: dept.id,
      external_source: 'sgrh'
    }

    await apiClient.post('/admin/departments', payload)

    toast.add({ severity: 'success', summary: 'Agregado', detail: `"${dept.name}" agregado como ${type}.`, life: 3000 })
    await fetchLocalDepartments()
  } catch (e: any) {
    console.error('Import error:', e)
    const msg = e?.response?.data?.message || 'No se pudo registrar el departamento.'
    toast.add({ severity: 'error', summary: 'Error', detail: msg, life: 4000 })
  }
}

/** ========== ELIMINAR UNIDAD DEL POA ========== */
const deleteLocalDepartment = (dept: LocalDepartment) => {
  confirm.require({
    message: `¿Eliminar "${dept.name}" del POA?`,
    header: 'Confirmación',
    icon: 'pi pi-exclamation-triangle',
    acceptLabel: 'Sí, eliminar',
    rejectLabel: 'Cancelar',
    acceptClass: 'p-button-danger',
    accept: async () => {
      try {
        await apiClient.delete(`/admin/departments/${dept.id}`)
        toast.add({ severity: 'warn', summary: 'Eliminado', detail: 'Departamento eliminado.', life: 3000 })
        await fetchLocalDepartments()
      } catch (e: any) {
        const msg = e?.response?.data?.message || 'Error eliminando el departamento.'
        toast.add({ severity: 'error', summary: 'Error', detail: msg, life: 4000 })
      }
    }
  })
}

/** ========== EVENTOS UI ========== */
const handleRemoteSearch = () => fetchRemoteDepartments(1)
const clearRemoteSearch = () => { remoteSearch.value = ''; fetchRemoteDepartments(1) }
const goRemotePage = (dir: 'prev' | 'next') => {
  const c = remotePagination.value.current_page ?? 1
  const l = remotePagination.value.last_page ?? 1
  if (dir === 'prev' && c > 1) fetchRemoteDepartments(c - 1)
  if (dir === 'next' && c < l) fetchRemoteDepartments(c + 1)
}

onMounted(() => {
  fetchRemoteDepartments(1)
  fetchLocalDepartments()
})
</script>

<!-- ========================================================================================= -->
<!-- ======================================= TEMPLATE ========================================= -->
<!-- ========================================================================================= -->

<template>
  <!-- GRID DE DOS COLUMNAS -->
  <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

    <!-- =============================================================== -->
    <!-- =================== COL 1: RRHH Departments =================== -->
    <!-- =============================================================== -->

    <Card class="bg-white shadow-sm border-0 h-full">
      <template #title>
        <h2 class="text-lg md:text-xl font-bold text-gray-900">Departamentos del sistema RRHH</h2>
        <p class="text-sm text-gray-500 mt-1">
          Extraídos desde RRHH vía API del POA.
        </p>
      </template>

      <template #content>
        <Toolbar class="mb-4 bg-gray-50 border-gray-200 rounded-lg">
          <template #start>
            <div class="flex items-center gap-2">
              <InputText v-model="remoteSearch" placeholder="Buscar..." @keyup.enter="handleRemoteSearch" />
              <Button icon="pi pi-search" class="p-button-secondary" label="Buscar" @click="handleRemoteSearch" />
              <Button icon="pi pi-times" class="p-button-text" label="Limpiar" @click="clearRemoteSearch" />
            </div>
          </template>

          <template #end>
            <Button icon="pi pi-refresh" class="p-button-text p-button-sm" @click="fetchRemoteDepartments(remotePage)" />
          </template>
        </Toolbar>

        <div v-if="remoteLoading" class="flex justify-center py-8">
          <ProgressSpinner />
        </div>

        <div v-else>
          <DataTable :value="remoteDepartments" stripedRows responsiveLayout="scroll" class="p-datatable-sm">

            <Column field="id" header="ID" style="width: 70px" />

            <Column field="nombre" header="Nombre">
              <template #body="{ data }">
                <div class="flex flex-col">
                  <span class="font-medium text-gray-900">{{ data.name }}</span>
                  <span class="text-xs text-gray-500">{{ data.descripcion || 'Sin descripción' }}</span>
                </div>
              </template>
            </Column>

            <Column header="Usar en POA" style="width: 220px">
              <template #body="{ data }">
                <div class="flex justify-end gap-2">
                  <Button label="Misional" class="p-button-sm bg-emerald-600 border-0" @click="importDepartment(data, 'misional')" />
                  <Button label="Transversal" class="p-button-sm bg-blue-600 border-0" @click="importDepartment(data, 'transversal')" />
                </div>
              </template>
            </Column>

            <template #empty>
              <div class="text-center py-8 text-gray-500">No se encontraron resultados.</div>
            </template>

          </DataTable>

          <!-- PAGINACIÓN -->
          <div v-if="remotePagination.total > 0" class="flex justify-between items-center mt-4 text-sm text-gray-600">
            <div>
              Mostrando {{ remotePagination.from }}–{{ remotePagination.to }} de {{ remotePagination.total }}
            </div>
            <div class="flex items-center gap-2">
              <Button icon="pi pi-angle-left" class="p-button-text p-button-sm" :disabled="remotePagination.current_page <= 1" @click="goRemotePage('prev')" />
              <span>Página {{ remotePagination.current_page }} de {{ remotePagination.last_page }}</span>
              <Button icon="pi pi-angle-right" class="p-button-text p-button-sm" :disabled="remotePagination.current_page >= remotePagination.last_page" @click="goRemotePage('next')" />
            </div>
          </div>

        </div>
      </template>
    </Card>



    <!-- =============================================================== -->
    <!-- =================== COL 2: POA Departments ===================== -->
    <!-- =============================================================== -->

    <Card class="bg-white shadow-sm border-0 h-full">
      <template #title>
        <h2 class="text-lg md:text-xl font-bold text-gray-900">Departamentos utilizados en el POA</h2>
        <p class="text-sm text-gray-500 mt-1">Unidades misionales o transversales importadas desde RRHH.</p>
      </template>

      <template #content>
        <div v-if="localLoading" class="flex justify-center py-8">
          <ProgressSpinner />
        </div>

        <div v-else>
          <DataTable :value="localDepartments" stripedRows responsiveLayout="scroll" class="p-datatable-sm">

            <Column field="name" header="Nombre">
              <template #body="{ data }">
                <div class="flex flex-col">
                  <span class="font-medium">{{ data.name }}</span>
                  <span class="text-xs text-gray-500">{{ data.description || '—' }}</span>
                </div>
              </template>
            </Column>

            <Column field="type" header="Tipo" style="width: 120px">
              <template #body="{ data }">
                <Tag
                  :value="data.type === 'misional' ? 'Misional' : 'Transversal'"
                  :severity="data.type === 'misional' ? 'success' : 'info'"
                  class="text-xs"
                />
              </template>
            </Column>

            <Column header="Origen" style="width: 150px">
              <template #body="{ data }">
                <span class="text-xs text-gray-500">
                  {{ data.external_source || 'manual' }}
                  <span v-if="data.external_id">(ID: {{ data.external_id }})</span>
                </span>
              </template>
            </Column>

            <Column header="Acciones" style="width: 90px">
              <template #body="{ data }">
                <Button icon="pi pi-trash" class="p-button-text p-button-danger p-button-sm"
                        @click="deleteLocalDepartment(data)" />
              </template>
            </Column>

            <template #empty>
              <div class="text-center py-8 text-gray-500">
                No hay unidades ejecutoras registradas.
              </div>
            </template>

          </DataTable>
        </div>
      </template>
    </Card>

  </div>
</template>
