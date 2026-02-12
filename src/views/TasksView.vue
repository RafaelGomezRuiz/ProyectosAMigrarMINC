<script setup>
import { ref, onMounted, computed, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import apiClient from '../api/axios'
import { useAuthStore } from '../stores/authStore'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'

/* PrimeVue components */
import Button from 'primevue/button'
import Card from 'primevue/card'
import DataTable from 'primevue/datatable'
import Column from 'primevue/column'
import Dialog from 'primevue/dialog'
import InputText from 'primevue/inputtext'
import Dropdown from 'primevue/dropdown'
import Calendar from 'primevue/calendar'
import ProgressSpinner from 'primevue/progressspinner'
import Toolbar from 'primevue/toolbar'
import InputSwitch from 'primevue/inputswitch'
import InputNumber from 'primevue/inputnumber'
import Tag from 'primevue/tag'
import MultiSelect from 'primevue/multiselect'

const route = useRoute()
const router = useRouter()
const toast = useToast()
const confirm = useConfirm()
const auth = useAuthStore()

/* State */
const tasks = ref([])
const activities = ref([])
const departments = ref([])

const search = ref('')
const isLoading = ref(false)

const selectedActivityId = ref(route.query.activity_id ? Number(route.query.activity_id) : null)

watch(() => route.query.activity_id, (newVal) => {
  selectedActivityId.value = newVal ? Number(newVal) : null
  fetchTasks()
})

const selectedActivityName = computed(() => {
  return activities.value.find(a => a.id === selectedActivityId.value)?.name ?? null
})

const showModal = ref(false)
const isEditing = ref(false)

/* Form */
const form = ref({
  id: null,
  activity_id: selectedActivityId.value,
  name: '',
  area_responsable: auth.departmentName || 'No definido',
  involucrado_tipo_ui: 'interno',
  involucrados_departments: [],
  involucrados_externos: '',
  start_date: null,
  end_date: null,
  requires_budget: false,
  budget_amount: null,
})

/* Computed helpers */
const showInternal = computed(() => ['interno', 'ambos'].includes(form.value.involucrado_tipo_ui))
const showExternal = computed(() => ['externo', 'ambos'].includes(form.value.involucrado_tipo_ui))

const allDepartmentsSelected = computed(() =>
  form.value.involucrados_departments.length === departments.value.length &&
  departments.value.length > 0
)

const isFormValid = computed(() => {
  const f = form.value
  if (!f.activity_id) return false
  if (!f.name?.trim()) return false
  if (!f.start_date || !f.end_date) return false

  if (showInternal.value && !f.involucrados_departments.length) return false
  if (showExternal.value && !f.involucrados_externos?.trim()) return false
  if (f.requires_budget && !f.budget_amount) return false

  return true
})

/* Loaders */
const fetchTasks = async () => {
  isLoading.value = true
  try {
    const params = {
      search: search.value || undefined,
      activity_id: selectedActivityId.value || undefined,
    }
    const { data } = await apiClient.get('/admin/tasks', { params })
    tasks.value = Array.isArray(data) ? data : (data?.data ?? [])
  } catch (err) {
    toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudieron cargar las tareas' })
  } finally {
    isLoading.value = false
  }
}

const fetchActivities = async () => {
  try {
    const { data } = await apiClient.get('/admin/activities')
    activities.value = Array.isArray(data) ? data : (data?.data ?? [])
  } catch {}
}

const fetchDepartments = async () => {
  try {
    const { data } = await apiClient.get('/admin/departments')
    departments.value = Array.isArray(data) ? data : (data?.data ?? [])
  } catch {}
}

/* Payload builder */
function buildPayload() {
  const internos = form.value.involucrados_departments
    .map(id => departments.value.find(d => d.id === id)?.name)
    .filter(Boolean)

  const externos = form.value.involucrados_externos?.trim() || ''

  let type = 'internal'
  let involucrados = internos.join(', ')

  if (form.value.involucrado_tipo_ui === 'externo') {
    type = 'external'
    involucrados = externos
  } else if (form.value.involucrado_tipo_ui === 'ambos') {
    type = 'both'
    involucrados = internos.length > 0 && externos
      ? `Internos: ${internos.join(', ')} | Externos: ${externos}`
      : (internos.length > 0 ? internos.join(', ') : externos)
  }

  return {
    activity_id: form.value.activity_id,
    name: form.value.name.trim(),
    area_responsable: form.value.area_responsable?.trim() || null,
    involucrados: involucrados || null,
    type,
    start_date: form.value.start_date ? new Date(form.value.start_date).toISOString().split('T')[0] : null,
    end_date: form.value.end_date ? new Date(form.value.end_date).toISOString().split('T')[0] : null,
    requires_budget: form.value.requires_budget,
    budget_amount: form.value.requires_budget ? Number(form.value.budget_amount) : null,
  }
}

/* CRUD */
const saveTask = async () => {
  if (!isFormValid.value) {
    toast.add({ severity: 'warn', summary: 'Validación', detail: 'Complete los campos obligatorios' })
    return
  }

  const payload = buildPayload()

  try {
    isLoading.value = true
    if (isEditing.value) {
      await apiClient.put(`/admin/tasks/${form.value.id}`, payload)
      toast.add({ severity: 'success', summary: 'Éxito', detail: 'Tarea actualizada' })
    } else {
      await apiClient.post('/admin/tasks', payload)
      toast.add({ severity: 'success', summary: 'Éxito', detail: 'Tarea creada' })
    }
    showModal.value = false
    await fetchTasks()
  } catch (err) {
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: err.response?.data?.message || 'No se pudo guardar la tarea',
    })
  } finally {
    isLoading.value = false
  }
}

const deleteTask = (task) => {
  confirm.require({
    message: `¿Realmente desea eliminar la tarea "<strong>${task.name}</strong>"?`,
    header: 'Confirmar eliminación',
    icon: 'pi pi-exclamation-triangle',
    acceptClass: 'p-button-danger',
    accept: async () => {
      try {
        await apiClient.delete(`/admin/tasks/${task.id}`)
        toast.add({ severity: 'success', summary: 'Eliminado', detail: 'Tarea eliminada' })
        fetchTasks()
      } catch {
        toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo eliminar' })
      }
    },
  })
}

/* UI actions */
const toggleAllDepartments = () => {
  form.value.involucrados_departments = allDepartmentsSelected.value
    ? []
    : departments.value.map(d => d.id)
}

const openNewModal = () => {
  isEditing.value = false
  form.value = {
    id: null,
    activity_id: selectedActivityId.value,
    name: '',
    area_responsable: auth.departmentName || 'No definido',
    involucrado_tipo_ui: 'interno',
    involucrados_departments: [],
    involucrados_externos: '',
    start_date: null,
    end_date: null,
    requires_budget: false,
    budget_amount: null,
  }
  showModal.value = true
}

const openEditModal = (task) => {
  isEditing.value = true

  let tipoUi = 'interno'
  if (task.type === 'external') tipoUi = 'externo'
  if (task.type === 'both') tipoUi = 'ambos'

  // Nota: para edición, los departamentos internos no se precargan automáticamente
  // Si quieres precargarlos, necesitarías lógica inversa (parsear involucrados)
  form.value = {
    id: task.id,
    activity_id: task.activity_id,
    name: task.name || '',
    area_responsable: task.area_responsable || '',
    involucrado_tipo_ui: tipoUi,
    involucrados_departments: [], // ← Podrías intentar parsear si lo necesitas
    involucrados_externos: task.involucrados || '',
    start_date: task.start_date ? new Date(task.start_date) : null,
    end_date: task.end_date ? new Date(task.end_date) : null,
    requires_budget: !!task.requires_budget,
    budget_amount: task.budget_amount || null,
  }
  showModal.value = true
}

const goToProgress = (task) => {
  const activityId = task?.activity_id || selectedActivityId.value
  if (!activityId) {
    toast.add({ severity: 'warn', summary: 'Validación', detail: 'Seleccione una actividad para ver avances.' })
    return
  }

  router.push({
    name: 'TaskProgress',  // nombre de ruta que definimos antes
    params: {
      // Si tienes estos valores en el contexto (puedes pasarlos por query o store)
      // poaId: ..., poaDepartmentId: ..., productId: ..., activityId: task.activity_id,
      activity_id: activityId,
      taskId: task.id,
    },
    query: {
      activity_id: activityId,
      // Agrega más si los tienes disponibles (year, poa_id, etc.)
    }
  })
}

function goBackToActivities() {
  router.push({ path: '/activities' }) // o la ruta correcta
}

onMounted(async () => {
  await Promise.all([
    fetchActivities(),
    fetchDepartments(),
  ])
  await fetchTasks()
})
</script>

<template>
  <div class="space-y-6 p-4">
    <Card class="shadow-sm border-0">
      <template #title>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
          <div>
            <h2 class="text-2xl font-bold text-gray-800">Tareas</h2>
            <p v-if="selectedActivityName" class="text-gray-600 mt-1">
              Actividad seleccionada: <strong>{{ selectedActivityName }}</strong>
            </p>
          </div>
          <div class="flex flex-wrap gap-2">
            <Button v-if="route.query.activity_id" icon="pi pi-arrow-left" label="Volver" text @click="goBackToActivities" />
            <Button icon="pi pi-plus" label="Nueva Tarea" severity="success" @click="openNewModal" />
          </div>
        </div>
      </template>

      <template #content>
        <Toolbar class="mb-4 bg-gray-50 rounded-lg">
          <template #start>
            <div class="flex flex-wrap gap-2 items-center">
              <InputText v-model="search" placeholder="Buscar por nombre..." class="w-64" @keyup.enter="fetchTasks" />
              <Button icon="pi pi-search" severity="secondary" @click="fetchTasks" />
              <Button icon="pi pi-times" label="Limpiar" text @click="() => { search = ''; fetchTasks() }" />
            </div>
          </template>

          <template #end>
            <Dropdown
              v-model="selectedActivityId"
              :options="activities"
              optionLabel="name"
              optionValue="id"
              placeholder="Filtrar por actividad"
              class="w-72"
              filter
              showClear
              @change="fetchTasks"
            />
          </template>
        </Toolbar>

        <div v-if="isLoading" class="flex justify-center items-center py-12">
          <ProgressSpinner />
        </div>

        <DataTable
          v-else
          :value="tasks"
          :paginator="tasks.length > 10"
          :rows="10"
          responsiveLayout="scroll"
          stripedRows
          class="p-datatable-sm"
        >
          <Column field="name" header="Tarea" sortable />
          <Column field="area_responsable" header="Área Responsable" sortable />
          <Column header="Tipo">
            <template #body="{ data }">
              <Tag :severity="data.type === 'internal' ? 'info' : data.type === 'external' ? 'warning' : 'success'">
                {{ data.type === 'internal' ? 'Interno' : data.type === 'external' ? 'Externo' : 'Ambos' }}
              </Tag>
            </template>
          </Column>
          <Column header="Involucrados">
            <template #body="{ data }">
              <span class="text-sm">{{ data.involucrados || '—' }}</span>
            </template>
          </Column>
          <Column field="start_date" header="Inicio" sortable />
          <Column field="end_date" header="Fin" sortable />
          <Column header="Presupuesto">
            <template #body="{ data }">
              <Tag :severity="data.requires_budget ? 'success' : 'secondary'">
                {{ data.requires_budget ? `$${Number(data.budget_amount || 0).toLocaleString('es-DO')}` : 'No' }}
              </Tag>
            </template>
          </Column>
          <Column header="Acciones" style="width: 220px">
            <template #body="{ data }">
              <div class="flex flex-wrap gap-2">
                <Button icon="pi pi-pencil" text rounded @click="openEditModal(data)" />
                <Button icon="pi pi-trash" text rounded severity="danger" @click="deleteTask(data)" />
                <Button
                  icon="pi pi-chart-line"
                  label="Avances"
                  text
                  severity="info"
                  @click="goToProgress(data)"
                />
              </div>
            </template>
          </Column>
          <template #empty>
            <div class="text-center py-10 text-gray-500 italic">
              No hay tareas registradas para esta actividad.
            </div>
          </template>
        </DataTable>
      </template>
    </Card>

    <!-- Modal Nueva/Editar Tarea -->
    <Dialog
      v-model:visible="showModal"
      :header="isEditing ? 'Editar Tarea' : 'Crear Nueva Tarea'"
      :modal="true"
      :style="{ width: 'min(90vw, 720px)' }"
    >
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4 py-2">
        <div class="col-span-2">
          <label class="block text-sm font-medium mb-1">Actividad <span class="text-red-500">*</span></label>
          <Dropdown
            v-model="form.activity_id"
            :options="activities"
            optionLabel="name"
            optionValue="id"
            placeholder="Seleccione actividad"
            class="w-full"
            filter
            :invalid="!form.activity_id && showModal"
          />
        </div>

        <div class="col-span-2">
          <label class="block text-sm font-medium mb-1">Nombre de la tarea <span class="text-red-500">*</span></label>
          <InputText v-model="form.name" class="w-full" :invalid="!form.name?.trim() && showModal" />
        </div>

        <div>
          <label class="block text-sm font-medium mb-1">Área Responsable</label>
          <InputText v-model="form.area_responsable" class="w-full" disabled />
        </div>

        <div>
          <label class="block text-sm font-medium mb-1">Tipo de involucrados</label>
          <Dropdown
            v-model="form.involucrado_tipo_ui"
            :options="[
              { label: 'Solo interno', value: 'interno' },
              { label: 'Solo externo', value: 'externo' },
              { label: 'Interno y externo', value: 'ambos' }
            ]"
            optionLabel="label"
            optionValue="value"
            class="w-full"
          />
        </div>

        <div v-if="showInternal" class="col-span-2">
          <label class="block text-sm font-medium mb-1">Departamentos internos</label>
          <div class="flex items-center gap-3 mb-2">
            <Button
              :label="allDepartmentsSelected ? 'Deseleccionar todos' : 'Seleccionar todos'"
              text
              size="small"
              @click="toggleAllDepartments"
            />
          </div>
          <MultiSelect
            v-model="form.involucrados_departments"
            :options="departments"
            optionLabel="name"
            optionValue="id"
            display="chip"
            placeholder="Seleccione departamentos"
            class="w-full"
            filter
            :invalid="showInternal && !form.involucrados_departments.length && showModal"
          />
        </div>

        <div v-if="showExternal" class="col-span-2">
          <label class="block text-sm font-medium mb-1">Entidad(es) externa(s)</label>
          <InputText
            v-model="form.involucrados_externos"
            placeholder="Ej: Consultora XYZ, Proveedor ABC"
            class="w-full"
            :invalid="showExternal && !form.involucrados_externos?.trim() && showModal"
          />
        </div>

        <div>
          <label class="block text-sm font-medium mb-1">Fecha de inicio <span class="text-red-500">*</span></label>
          <Calendar
            v-model="form.start_date"
            dateFormat="yy-mm-dd"
            class="w-full"
            :invalid="!form.start_date && showModal"
          />
        </div>

        <div>
          <label class="block text-sm font-medium mb-1">Fecha de fin <span class="text-red-500">*</span></label>
          <Calendar
            v-model="form.end_date"
            dateFormat="yy-mm-dd"
            class="w-full"
            :invalid="!form.end_date && showModal"
          />
        </div>

        <div class="col-span-2 flex items-center gap-3">
          <InputSwitch v-model="form.requires_budget" />
          <label>Requiere asignación presupuestaria</label>
        </div>

        <div v-if="form.requires_budget" class="col-span-2">
          <label class="block text-sm font-medium mb-1">Monto presupuestado (DOP)</label>
          <InputNumber
            v-model="form.budget_amount"
            mode="currency"
            currency="DOP"
            locale="es-DO"
            :min="0"
            class="w-full"
            :invalid="form.requires_budget && !form.budget_amount && showModal"
          />
        </div>
      </div>

      <template #footer>
        <div class="flex justify-end gap-3">
          <Button label="Cancelar" text @click="showModal = false" />
          <Button
            label="Guardar"
            :disabled="!isFormValid || isLoading"
            :loading="isLoading"
            @click="saveTask"
          />
        </div>
      </template>
    </Dialog>
  </div>
</template>