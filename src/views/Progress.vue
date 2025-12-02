<script setup>
import { ref, onMounted } from 'vue';
import apiClient from '../api/axios';
import { useToast } from 'primevue/usetoast';
import { useConfirm } from 'primevue/useconfirm';

import Button from 'primevue/button';
import Card from 'primevue/card';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Dialog from 'primevue/dialog';
import InputText from 'primevue/inputtext';
import Dropdown from 'primevue/dropdown';
import ProgressSpinner from 'primevue/progressspinner';
import Toolbar from 'primevue/toolbar';

const toast = useToast();
const confirm = useConfirm();

/* ================================
        STATE
================================ */
const progresses = ref([]);
const activities = ref([]);
const users = ref([]);

const isLoading = ref(true);

const search = ref('');
const rows = ref(10);
const totalRecords = ref(0);
const page = ref(1);   
const first = ref(0);

const showModal = ref(false);
const isEditing = ref(false);

const form = ref({
  id: null,
  activity_id: '',
  reported_by_user_id: '',
  report_period: '',
  physical_advance: '',
  financial_spent: '',
  comments: '',
});

/* ================================
        UTILS
================================ */
function parsePayload(data) {
  if (Array.isArray(data)) {
    return { items: data, total: data.length };
  }
  if (data && Array.isArray(data.data)) {
    return { items: data.data, total: Number(data.total ?? data.data.length) };
  }
  return { items: [], total: 0 };
}

/* ================================
        API LOADERS
================================ */
const fetchProgress = async () => {
  isLoading.value = true;

  try {
    const { data } = await apiClient.get('/admin/progresses', {
      params: {
        per_page: rows.value,
        page: page.value,
        search: search.value || undefined,
      }
    });

    const { items, total } = parsePayload(data);
    progresses.value = items;
    totalRecords.value = total;
  } catch (error) {
    console.error(error);
    toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo cargar la lista de avances', life: 3000 });
  } finally {
    isLoading.value = false;
  }
};

const fetchActivities = async () => {
  try {
    const { data } = await apiClient.get('/admin/activities');
    activities.value = data;
  } catch {
    toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudieron cargar las actividades.', life: 3000 });
  }
};

const fetchUsers = async () => {
  try {
    const { data } = await apiClient.get('/admin/usuarios');
    users.value = data;
  } catch {
    toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudieron cargar los usuarios.', life: 3000 });
  }
};

/* ================================
        CRUD
================================ */

const saveProgress = async () => {
  isLoading.value = true;

  try {
    if (isEditing.value) {
      await apiClient.put(`/admin/progresses/${form.value.id}`, form.value);
      toast.add({ severity: 'success', summary: 'Actualizado', detail: 'Avance actualizado correctamente.', life: 3000 });
    } else {
      await apiClient.post('/admin/progresses', form.value);
      toast.add({ severity: 'success', summary: 'Guardado', detail: 'Avance registrado correctamente.', life: 3000 });
    }

    showModal.value = false;

    // Ajuste si la página queda vacía
    if (!isEditing.value && progresses.value.length === 0 && page.value > 1) {
      page.value -= 1;
      first.value = (page.value - 1) * rows.value;
    }

    await fetchProgress();

  } catch (error) {
    const msg = error.response?.data?.errors
      ? Object.values(error.response.data.errors).flat().join(' ')
      : 'Ocurrió un error al guardar el registro.';
    toast.add({ severity: 'error', summary: 'Error', detail: msg, life: 5000 });
  } finally {
    isLoading.value = false;
  }
};

const deleteProgress = (item) => {
  confirm.require({
    message: `¿Deseas eliminar este avance?`,
    header: 'Confirmación de eliminación',
    icon: 'pi pi-exclamation-triangle',
    acceptClass: 'p-button-danger',
    acceptLabel: 'Sí, eliminar',
    rejectLabel: 'Cancelar',
    accept: async () => {
      try {
        await apiClient.delete(`/admin/progresses/${item.id}`);
        toast.add({ severity: 'warn', summary: 'Eliminado', detail: 'Registro eliminado.', life: 3000 });

        if (progresses.value.length === 1 && page.value > 1) {
          page.value -= 1;
          first.value = (page.value - 1) * rows.value;
        }

        await fetchProgress();
      } catch {
        toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo eliminar el registro.', life: 3000 });
      }
    },
  });
};

/* ================================
        UI Actions
================================ */
const openNewModal = () => {
  isEditing.value = false;
  form.value = {
    id: null,
    activity_id: '',
    reported_by_user_id: '',
    report_period: '',
    physical_advance: '',
    financial_spent: '',
    comments: '',
  };
  showModal.value = true;
};

const openEditModal = (item) => {
  isEditing.value = true;
  form.value = { ...item };
  showModal.value = true;
};

function onPageChange(evt) {
  first.value = evt.first;
  rows.value = evt.rows;
  page.value = Math.floor(evt.first / evt.rows) + 1;
  fetchProgress();
}

function doSearch() {
  page.value = 1;
  first.value = 0;
  fetchProgress();
}

function clearSearch() {
  search.value = '';
  page.value = 1;
  first.value = 0;
  fetchProgress();
}

onMounted(() => {
  fetchProgress();
  fetchActivities();
  fetchUsers();
});
</script>


<template>
  <div class="space-y-6">
    <Card class="bg-white shadow-sm border-0">

      <!-- TÍTULO -->
      <template #title>
        <div class="flex items-center justify-between">
          <h2 class="text-xl font-bold text-gray-900">Gestión de Avances (Progress)</h2>
        </div>
      </template>

      <!-- CONTENIDO -->
      <template #content>

        <!-- TOOLBAR -->
        <Toolbar class="mb-4 bg-gray-50 border-gray-200 rounded-lg">
          <template #start>
            <div class="flex items-center gap-2">
              <InputText v-model="search" placeholder="Buscar por periodo, actividad..." @keyup.enter="doSearch" />
              <Button icon="pi pi-search" label="Buscar" class="p-button-secondary" @click="doSearch" />
              <Button icon="pi pi-times" label="Limpiar" class="p-button-text" @click="clearSearch" />
            </div>
          </template>

          <template #end>
            <Button label="Registrar Avance" icon="pi pi-plus" class="p-button-primary" @click="openNewModal" />
          </template>
        </Toolbar>

        <!-- LOADING -->
        <div v-if="isLoading" class="flex justify-center items-center py-8">
          <ProgressSpinner />
        </div>

        <!-- TABLA -->
        <DataTable
          v-else
          :value="progresses"
          responsiveLayout="scroll"
          class="p-datatable-sm"
          stripedRows
          :paginator="true"
          :rows="rows"
          :first="first"
          :totalRecords="totalRecords"
          lazy
          @page="onPageChange"
        >

          <Column field="activity.name" header="Actividad" sortable style="min-width: 14rem" />
          <Column field="report_period" header="Periodo" sortable />
          <Column field="physical_advance" header="Avance Físico (%)" sortable />
          <Column field="financial_spent" header="Gasto Financiero" sortable />
          <Column field="reported_by_user.name" header="Reportado por" sortable />

          <Column header="Acciones" style="width: 140px">
            <template #body="slotProps">
              <div class="flex space-x-2">
                <Button icon="pi pi-pencil" class="p-button-text p-button-sm"
                        @click="openEditModal(slotProps.data)" />
                <Button icon="pi pi-trash" class="p-button-text p-button-sm p-button-danger"
                        @click="deleteProgress(slotProps.data)" />
              </div>
            </template>
          </Column>

          <template #empty>
            <div class="text-center py-8">
              <i class="pi pi-chart-line text-4xl text-gray-300 mb-2"></i>
              <p class="text-gray-500">No hay registros disponibles.</p>
            </div>
          </template>

        </DataTable>

      </template>
    </Card>

    <!-- MODAL -->
    <Dialog v-model:visible="showModal"
            :header="isEditing ? 'Editar Avance' : 'Registrar Avance'"
            :modal="true"
            class="w-full max-w-2xl mx-4">
      
      <div class="space-y-4 p-2">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium mb-2">Actividad</label>
            <Dropdown v-model="form.activity_id"
                      :options="activities"
                      optionLabel="name"
                      optionValue="id"
                      placeholder="Seleccione una actividad"
                      class="w-full" />
          </div>

          <div>
            <label class="block text-sm font-medium mb-2">Reportado por</label>
            <Dropdown v-model="form.reported_by_user_id"
                      :options="users"
                      optionLabel="name"
                      optionValue="id"
                      placeholder="Seleccione un usuario"
                      class="w-full" />
          </div>
        </div>

        <div>
          <label class="block text-sm font-medium mb-2">Periodo Reportado</label>
          <InputText v-model="form.report_period" placeholder="Ej: Enero 2025" class="w-full" />
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium mb-2">Avance Físico (%)</label>
            <InputText v-model="form.physical_advance" type="number" class="w-full" />
          </div>

          <div>
            <label class="block text-sm font-medium mb-2">Gasto Financiero</label>
            <InputText v-model="form.financial_spent" type="number" class="w-full" />
          </div>
        </div>

        <div>
          <label class="block text-sm font-medium mb-2">Comentarios</label>
          <InputText v-model="form.comments" class="w-full" />
        </div>

      </div>

      <template #footer>
        <div class="flex justify-end space-x-3 pt-4">
          <Button label="Cancelar" icon="pi pi-times" class="p-button-text" @click="showModal = false" />
          <Button label="Guardar" icon="pi pi-check" class="p-button-primary" @click="saveProgress" />
        </div>
      </template>

    </Dialog>
  </div>
</template>
