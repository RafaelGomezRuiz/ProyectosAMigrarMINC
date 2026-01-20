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
  // baseURL: 'https://api-sgrh-backend.azurewebsites.net/api',
    baseURL: 'http://127.0.0.1:8001/api',

  // Si necesitas token del RRHH, aquí se le agrega un interceptor o headers
})

const toast = useToast()
const confirm = useConfirm()

/** ========== TIPOS ========== */
interface RemoteDepartment {
  id: number
  nombre: string
  descripcion?: string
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

/** ========== CARGAR DEPARTAMENTOS DESDE RRHH ========== */
const fetchRemoteDepartments = async (page = 1) => {
  remoteLoading.value = true
  try {
    const params: Record<string, any> = { page }
    if (remoteSearch.value) {
      params.search = remoteSearch.value
    }

    const { data } = await hrApi.get('/admin/departments', { params })

    // Estructura basada en el Pinia que usas en RRHH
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
    console.error('Error cargando departamentos RRHH:', e)
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'No se pudieron cargar los departamentos desde RRHH.',
      life: 3500,
    })
  } finally {
    remoteLoading.value = false
  }
}

/** ========== CARGAR DEPARTAMENTOS USADOS EN EL POA ========== */
const fetchLocalDepartments = async () => {
  localLoading.value = true
  try {
    const { data } = await apiClient.get('/admin/departments')
    // Puede ser lista simple o paginada; soportamos ambas
    const rows = Array.isArray(data) ? data : data.data ?? []
    localDepartments.value = rows
  } catch (e) {
    console.error('Error cargando departamentos POA:', e)
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'No se pudieron cargar los departamentos del POA.',
      life: 3500,
    })
  } finally {
    localLoading.value = false
  }
}

/** ========== IMPORTAR DEPARTAMENTO DESDE RRHH AL POA ========== */
const importDepartment = async (dept: RemoteDepartment, type: 'misional' | 'transversal') => {
  try {
    // Evitar duplicados por external_id + type, si quieres puedes validar en backend también
    const already = localDepartments.value.find(
      (d) => d.external_id === dept.id && d.type === type,
    )
    if (already) {
      toast.add({
        severity: 'info',
        summary: 'Ya existe',
        detail: `Este departamento ya está registrado como ${type}.`,
        life: 3000,
      })
      return
    }

    // Payload esperado por tu API del POA
    const payload = {
      name: dept.nombre,
      description: dept.descripcion ?? '',
      type, // 'misional' | 'transversal'
      external_id: dept.id,
      external_source: 'sgrh',
    }

    await apiClient.post('/admin/departments', payload)

    toast.add({
      severity: 'success',
      summary: 'Departamento agregado',
      detail: `Se agregó "${dept.nombre}" como unidad ${type}.`,
      life: 3000,
    })

    await fetchLocalDepartments()
  } catch (e: any) {
    console.error('Error importando departamento:', e)
    const msg =
      e?.response?.data?.message ||
      'No se pudo registrar el departamento en el POA.'
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: msg,
      life: 4000,
    })
  }
}

/** ========== ELIMINAR DEPARTAMENTO DEL POA ========== */
const deleteLocalDepartment = (dept: LocalDepartment) => {
  confirm.require({
    message: `¿Seguro que deseas quitar del POA el departamento "${dept.name}"?`,
    header: 'Confirmación',
    icon: 'pi pi-exclamation-triangle',
    acceptLabel: 'Sí, eliminar',
    rejectLabel: 'Cancelar',
    acceptClass: 'p-button-danger',
    accept: async () => {
      try {
        await apiClient.delete(`/admin/departments/${dept.id}`)
        toast.add({
          severity: 'warn',
          summary: 'Eliminado',
          detail: 'Departamento eliminado del POA.',
          life: 3000,
        })
        await fetchLocalDepartments()
      } catch (e: any) {
        console.error('Error eliminando departamento POA:', e)
        const msg =
          e?.response?.data?.message ||
          'No se pudo eliminar el registro del POA.'
        toast.add({
          severity: 'error',
          summary: 'Error',
          detail: msg,
          life: 4000,
        })
      }
    },
  })
}

/** ========== HANDLERS UI ========== */
const handleRemoteSearch = () => {
  fetchRemoteDepartments(1)
}

const clearRemoteSearch = () => {
  remoteSearch.value = ''
  fetchRemoteDepartments(1)
}

const goRemotePage = (dir: 'prev' | 'next') => {
  const current = remotePagination.value.current_page ?? 1
  const last = remotePagination.value.last_page ?? 1
  if (dir === 'prev' && current > 1) {
    fetchRemoteDepartments(current - 1)
  } else if (dir === 'next' && current < last) {
    fetchRemoteDepartments(current + 1)
  }
}

onMounted(() => {
  fetchRemoteDepartments(1)
  fetchLocalDepartments()
})
</script>

<template>
  <div class="space-y-8">
    <!-- BLOQUE: Departamentos del sistema RRHH -->
    <Card class="bg-white shadow-sm border-0">
      <template #title>
        <div class="flex items-center justify-between gap-4">
          <div>
            <h2 class="text-lg md:text-xl font-bold text-gray-900">
              Departamentos del sistema RRHH
            </h2>
            <p class="text-sm text-gray-500 mt-1 max-w-2xl">
              Aquí se listan los departamentos desde
              <span class="font-mono text-xs">api-sgrh-backend</span>. Selecciona
              cuáles se usarán en el POA como unidades
              <span class="font-semibold">misionales</span> o
              <span class="font-semibold">transversales</span>.
            </p>
          </div>
        </div>
      </template>

      <template #content>
        <Toolbar class="mb-4 bg-gray-50 border-gray-200 rounded-lg">
          <template #start>
            <div class="flex items-center gap-2">
              <InputText
                v-model="remoteSearch"
                placeholder="Buscar por nombre..."
                @keyup.enter="handleRemoteSearch"
              />
              <Button
                icon="pi pi-search"
                label="Buscar"
                class="p-button-secondary"
                @click="handleRemoteSearch"
              />
              <Button
                icon="pi pi-times"
                label="Limpiar"
                class="p-button-text"
                @click="clearRemoteSearch"
              />
            </div>
          </template>

          <template #end>
            <Button
              icon="pi pi-refresh"
              class="p-button-text p-button-sm"
              label="Actualizar"
              @click="fetchRemoteDepartments(remotePage)"
            />
          </template>
        </Toolbar>

        <div v-if="remoteLoading" class="flex justify-center py-8">
          <ProgressSpinner />
        </div>

        <div v-else>
          <DataTable
            :value="remoteDepartments"
            stripedRows
            responsiveLayout="scroll"
            class="p-datatable-sm"
          >
            <Column field="id" header="ID" style="width: 80px" />

            <Column field="nombre" header="Nombre">
              <template #body="slotProps">
                <div class="flex flex-col">
                  <span class="font-medium text-gray-900">
                    {{ slotProps.data.nombre }}
                  </span>
                  <span class="text-xs text-gray-500">
                    {{ slotProps.data.descripcion || 'Sin descripción' }}
                  </span>
                </div>
              </template>
            </Column>

            <Column header="Usar en POA" style="width: 260px">
              <template #body="slotProps">
                <div class="flex flex-wrap gap-2 justify-end">
                  <Button
                    label="Misional"
                    class="p-button-sm bg-emerald-600 border-0 hover:bg-emerald-500"
                    @click="importDepartment(slotProps.data, 'misional')"
                  />
                  <Button
                    label="Transversal"
                    class="p-button-sm bg-blue-600 border-0 hover:bg-blue-500"
                    @click="importDepartment(slotProps.data, 'transversal')"
                  />
                </div>
              </template>
            </Column>

            <template #empty>
              <div class="text-center py-8 text-gray-500">
                No se encontraron departamentos en RRHH.
              </div>
            </template>
          </DataTable>

          <!-- Paginación RRHH -->
          <div
            v-if="remotePagination.total && remotePagination.last_page && remotePagination.last_page > 1"
            class="flex items-center justify-between mt-4 text-sm text-gray-600"
          >
            <div>
              Mostrando
              <span class="font-semibold">{{ remotePagination.from || 0 }}</span>
              -
              <span class="font-semibold">{{ remotePagination.to || 0 }}</span>
              de
              <span class="font-semibold">{{ remotePagination.total || 0 }}</span>
              departamentos
            </div>
            <div class="flex items-center gap-2">
              <Button
                icon="pi pi-angle-left"
                class="p-button-text p-button-sm"
                :disabled="(remotePagination.current_page || 1) <= 1"
                @click="goRemotePage('prev')"
              />
              <span>
                Página
                <span class="font-semibold">{{ remotePagination.current_page || 1 }}</span>
                de
                <span class="font-semibold">{{ remotePagination.last_page || 1 }}</span>
              </span>
              <Button
                icon="pi pi-angle-right"
                class="p-button-text p-button-sm"
                :disabled="
                  (remotePagination.current_page || 1) >= (remotePagination.last_page || 1)
                "
                @click="goRemotePage('next')"
              />
            </div>
          </div>
        </div>
      </template>
    </Card>

    <!-- BLOQUE: Departamentos usados en el POA -->
    <Card class="bg-white shadow-sm border-0">
      <template #title>
        <div class="flex items-center justify-between gap-4">
          <div>
            <h2 class="text-lg md:text-xl font-bold text-gray-900">
              Departamentos utilizados en el POA
            </h2>
            <p class="text-sm text-gray-500 mt-1">
              Estos son los departamentos importados desde RRHH y clasificados como
              unidades ejecutoras misionales o transversales.
            </p>
          </div>
        </div>
      </template>

      <template #content>
        <div v-if="localLoading" class="flex justify-center py-8">
          <ProgressSpinner />
        </div>

        <div v-else>
          <DataTable
            :value="localDepartments"
            stripedRows
            responsiveLayout="scroll"
            class="p-datatable-sm"
          >
            <Column field="name" header="Nombre">
              <template #body="slotProps">
                <div class="flex flex-col">
                  <span class="font-medium text-gray-900">
                    {{ slotProps.data.name }}
                  </span>
                  <span class="text-xs text-gray-500">
                    {{ slotProps.data.description || '—' }}
                  </span>
                </div>
              </template>
            </Column>

            <Column field="type" header="Tipo" style="width: 140px">
              <template #body="slotProps">
                <Tag
                  :value="slotProps.data.type === 'misional' ? 'Misional' : 'Transversal'"
                  :severity="slotProps.data.type === 'misional' ? 'success' : 'info'"
                  class="text-xs"
                />
              </template>
            </Column>

            <Column header="Origen" style="width: 160px">
              <template #body="slotProps">
                <span class="text-xs text-gray-500">
                  {{ slotProps.data.external_source || 'manual' }}
                  <span v-if="slotProps.data.external_id">
                    (ID: {{ slotProps.data.external_id }})
                  </span>
                </span>
              </template>
            </Column>

            <Column header="Acciones" style="width: 120px">
              <template #body="slotProps">
                <div class="flex justify-end">
                  <Button
                    icon="pi pi-trash"
                    class="p-button-text p-button-sm p-button-danger"
                    v-tooltip="'Quitar del POA'"
                    @click="deleteLocalDepartment(slotProps.data)"
                  />
                </div>
              </template>
            </Column>

            <template #empty>
              <div class="text-center py-8 text-gray-500">
                Aún no has marcado ningún departamento del RRHH como unidad ejecutora del POA.
              </div>
            </template>
          </DataTable>
        </div>
      </template>
    </Card>
  </div>
</template>
