<script setup>
import { ref, onMounted } from 'vue';
import apiClient from '../api/axios';
import { useToast } from 'primevue/usetoast';
import { useConfirm } from 'primevue/useconfirm';

/* PrimeVue Components */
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
const objectives = ref([]);
const axes = ref([]);

const search = ref('');
const filterAxis = ref('');

const isLoading = ref(true);

const rows = ref(10);
const totalRecords = ref(0);
const page = ref(1);
const first = ref(0);

const showModal = ref(false);
const isEditing = ref(false);

const form = ref({
  id: null,
  strategic_axis_id: '',
  name: ''
});

/* ================================
      PARSE PAGINACIÓN LARAVEL
================================ */
function parsePayload(data) {
  if (Array.isArray(data)) return { items: data, total: data.length };
  if (data?.data && Array.isArray(data.data))
    return { items: data.data, total: Number(data.total ?? data.data.length) };
  return { items: [], total: 0 };
}

/* ================================
      LOADERS
================================ */
const fetchAxes = async () => {
  const { data } = await apiClient.get('/admin/strategic-axes');
  axes.value = data;
};

const fetchObjectives = async () => {
  isLoading.value = true;

  try {
    const params = {
      per_page: rows.value,
      page: page.value,
      search: search.value || undefined,
      strategic_axis_id: filterAxis.value || undefined
    };

    const { data } = await apiClient.get('/admin/strategic-objectives', { params });
    const { items, total } = parsePayload(data);

    objectives.value = items;
    totalRecords.value = total;
  } catch (err) {
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'No se pudieron cargar los objetivos.',
      life: 3000
    });
  } finally {
    isLoading.value = false;
  }
};

/* ================================
      CRUD
================================ */
const saveObjective = async () => {
  if (!form.value.strategic_axis_id || !form.value.name.trim()) {
    toast.add({
      severity: 'warn',
      summary: 'Validación',
      detail: 'Completa los campos obligatorios.',
      life: 3000
    });
    return;
  }

  isLoading.value = true;

  try {
    if (isEditing.value) {
      await apiClient.put(`/admin/strategic-objectives/${form.value.id}`, form.value);
      toast.add({ severity: 'success', summary: 'Actualizado', detail: 'Objetivo actualizado correctamente.' });
    } else {
      await apiClient.post('/admin/strategic-objectives', form.value);
      toast.add({ severity: 'success', summary: 'Guardado', detail: 'Objetivo creado correctamente.' });
    }

    showModal.value = false;
    await fetchObjectives();
  } catch (err) {
    toast.add({ severity: 'error', summary: 'Error', detail: 'Ocurrió un problema al guardar.', life: 3000 });
  } finally {
    isLoading.value = false;
  }
};

const deleteObjective = (objective) => {
  confirm.require({
    message: `¿Seguro deseas eliminar el objetivo "${objective.name}"?`,
    header: 'Confirmación',
    icon: 'pi pi-exclamation-triangle',
    acceptClass: 'p-button-danger',
    acceptLabel: 'Sí, eliminar',
    rejectLabel: 'Cancelar',
    accept: async () => {
      try {
        await apiClient.delete(`/admin/strategic-objectives/${objective.id}`);
        toast.add({ severity: 'warn', summary: 'Eliminado', detail: 'Objetivo eliminado correctamente.' });
        fetchObjectives();
      } catch {
        toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo eliminar el objetivo.' });
      }
    }
  });
};

/* ================================
      UI ACTIONS
================================ */
const openNewModal = () => {
  isEditing.value = false;
  form.value = {
    id: null,
    strategic_axis_id: '',
    name: ''
  };
  showModal.value = true;
};

const openEditModal = (obj) => {
  isEditing.value = true;
  form.value = {
    id: obj.id,
    strategic_axis_id: obj.strategic_axis_id,
    name: obj.name
  };
  showModal.value = true;
};

function doSearch() {
  page.value = 1;
  first.value = 0;
  fetchObjectives();
}

function clearSearch() {
  search.value = '';
  filterAxis.value = '';
  page.value = 1;
  first.value = 0;
  fetchObjectives();
}

function onPageChange(evt) {
  first.value = evt.first;
  rows.value = evt.rows;
  page.value = Math.floor(evt.first / evt.rows) + 1;
  fetchObjectives();
}

onMounted(() => {
  fetchAxes();
  fetchObjectives();
});
</script>



<template>
  <div class="space-y-6">
    <Card class="bg-white shadow-sm border-0">

      <!-- Título -->
      <template #title>
        <h2 class="text-xl font-bold text-gray-900">Objetivos Estratégicos</h2>
      </template>

      <!-- Contenido -->
      <template #content>

        <!-- Toolbar -->
        <Toolbar class="mb-4 bg-gray-50 border-gray-200 rounded-lg">

          <template #start>
            <div class="flex items-center gap-2">

              <InputText v-model="search"
                         placeholder="Buscar objetivo..."
                         @keyup.enter="doSearch" />

              <Dropdown
                v-model="filterAxis"
                :options="axes"
                optionLabel="name"
                optionValue="id"
                placeholder="Filtrar por eje"
                class="w-56"
                @change="doSearch"
              />

              <Button icon="pi pi-search"
                      label="Buscar"
                      class="p-button-secondary"
                      @click="doSearch" />

              <Button icon="pi pi-times"
                      label="Limpiar"
                      class="p-button-text"
                      @click="clearSearch" />

            </div>
          </template>

          <template #end>
            <Button label="Nuevo Objetivo"
                    icon="pi pi-plus"
                    class="p-button-primary"
                    @click="openNewModal" />
          </template>

        </Toolbar>

        <!-- LOADING -->
        <div v-if="isLoading" class="flex justify-center py-8">
          <ProgressSpinner />
        </div>

        <!-- TABLA -->
        <DataTable
          v-else
          :value="objectives"
          stripedRows
          responsiveLayout="scroll"
          class="p-datatable-sm"
          :paginator="true"
          :rows="rows"
          :first="first"
          :totalRecords="totalRecords"
          lazy
          @page="onPageChange"
        >

          <Column field="strategic_axis.name" header="Eje" sortable />

          <Column field="name" header="Objetivo" sortable />

          <Column header="Acciones" style="width: 140px">
            <template #body="slotProps">
              <div class="flex space-x-2">

                <Button icon="pi pi-pencil"
                        class="p-button-text p-button-sm"
                        @click="openEditModal(slotProps.data)" />

                <Button icon="pi pi-trash"
                        class="p-button-text p-button-sm p-button-danger"
                        @click="deleteObjective(slotProps.data)" />

              </div>
            </template>
          </Column>

          <template #empty>
            <div class="text-center py-8 text-gray-500">
              No hay objetivos registrados.
            </div>
          </template>

        </DataTable>

      </template>
    </Card>

    <!-- MODAL -->
    <Dialog v-model:visible="showModal"
            :header="isEditing ? 'Editar Objetivo' : 'Nuevo Objetivo'"
            :modal="true"
            class="w-full max-w-xl mx-4">

      <div class="space-y-4">

        <div>
          <label class="block text-sm font-medium mb-2">Eje Estratégico</label>
          <Dropdown
            v-model="form.strategic_axis_id"
            :options="axes"
            optionLabel="name"
            optionValue="id"
            placeholder="Seleccione un eje"
            class="w-full"
          />
        </div>

        <div>
          <label class="block text-sm font-medium mb-2">Nombre del Objetivo</label>
          <InputText v-model="form.name" class="w-full" placeholder="Ej: Mejorar la innovación cultural" />
        </div>

      </div>

      <template #footer>
        <div class="flex justify-end space-x-3 pt-4">
          <Button label="Cancelar" icon="pi pi-times" class="p-button-text" @click="showModal = false" />
          <Button label="Guardar" icon="pi pi-check" class="p-button-primary" @click="saveObjective" />
        </div>
      </template>

    </Dialog>
  </div>
</template>
