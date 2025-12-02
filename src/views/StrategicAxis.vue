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
import ProgressSpinner from 'primevue/progressspinner';
import Toolbar from 'primevue/toolbar';

const toast = useToast();
const confirm = useConfirm();

/* ============================
      STATE
============================ */
const axes = ref([]);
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
  name: ''
});

/* ============================
      UTILS PARA LARAVEL
============================ */
function parsePayload(data) {
  if (Array.isArray(data)) return { items: data, total: data.length };
  if (data && Array.isArray(data.data))
    return { items: data.data, total: Number(data.total ?? data.data.length) };
  return { items: [], total: 0 };
}

/* ============================
      LOADERS
============================ */
const fetchAxes = async () => {
  isLoading.value = true;
  try {
    const { data } = await apiClient.get('/admin/strategic-axes', {
      params: {
        per_page: rows.value,
        page: page.value,
        search: search.value || undefined
      }
    });

    const { items, total } = parsePayload(data);
    axes.value = items;
    totalRecords.value = total;
  } catch (error) {
    toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudieron cargar los ejes.', life: 3000 });
  } finally {
    isLoading.value = false;
  }
};

/* ============================
      CRUD
============================ */
const saveAxis = async () => {
  if (!form.value.name.trim()) {
    toast.add({ severity: 'warn', summary: 'Validación', detail: 'El nombre es obligatorio.', life: 3000 });
    return;
  }

  isLoading.value = true;
  try {
    if (isEditing.value) {
      await apiClient.put(`/admin/strategic-axes/${form.value.id}`, form.value);
      toast.add({ severity: 'success', summary: 'Actualizado', detail: 'Eje actualizado correctamente.', life: 3000 });
    } else {
      await apiClient.post('/admin/strategic-axes', form.value);
      toast.add({ severity: 'success', summary: 'Guardado', detail: 'Eje creado correctamente.', life: 3000 });
    }

    showModal.value = false;
    await fetchAxes();

  } catch (error) {
    toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo guardar el eje.', life: 3000 });
  } finally {
    isLoading.value = false;
  }
};

const deleteAxis = (item) => {
  confirm.require({
    message: `¿Seguro deseas eliminar el eje "${item.name}"?`,
    header: 'Confirmación',
    icon: 'pi pi-exclamation-triangle',
    acceptClass: 'p-button-danger',
    acceptLabel: 'Sí, eliminar',
    rejectLabel: 'Cancelar',
    accept: async () => {
      try {
        await apiClient.delete(`/admin/strategic-axes/${item.id}`);
        toast.add({ severity: 'warn', summary: 'Eliminado', detail: 'Eje eliminado correctamente.', life: 3000 });
        await fetchAxes();
      } catch {
        toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo eliminar el eje.', life: 3000 });
      }
    }
  });
};

/* ============================
      UI ACTIONS
============================ */
const openNewModal = () => {
  isEditing.value = false;
  form.value = { id: null, name: '' };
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
  fetchAxes();
}

function doSearch() {
  page.value = 1;
  first.value = 0;
  fetchAxes();
}

function clearSearch() {
  search.value = '';
  page.value = 1;
  first.value = 0;
  fetchAxes();
}

onMounted(fetchAxes);
</script>


<template>
  <div class="space-y-6">
    <Card class="bg-white shadow-sm border-0">

      <!-- Título -->
      <template #title>
        <div class="flex items-center justify-between">
          <h2 class="text-xl font-bold text-gray-900">Ejes Estratégicos</h2>
        </div>
      </template>

      <!-- CONTENIDO -->
      <template #content>

        <!-- Toolbar -->
        <Toolbar class="mb-4 bg-gray-50 border-gray-200 rounded-lg">
          <template #start>
            <div class="flex items-center gap-2">
              <InputText v-model="search" placeholder="Buscar eje..." @keyup.enter="doSearch" />
              <Button icon="pi pi-search" label="Buscar" class="p-button-secondary" @click="doSearch" />
              <Button icon="pi pi-times" label="Limpiar" class="p-button-text" @click="clearSearch" />
            </div>
          </template>

          <template #end>
            <Button label="Nuevo Eje" icon="pi pi-plus" class="p-button-primary" @click="openNewModal" />
          </template>
        </Toolbar>

        <!-- LOADING -->
        <div v-if="isLoading" class="flex justify-center py-8">
          <ProgressSpinner />
        </div>

        <!-- TABLA -->
        <DataTable
          v-else
          :value="axes"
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

          <Column field="name" header="Nombre del Eje" sortable />

          <Column header="Acciones" style="width: 140px">
            <template #body="slotProps">
              <div class="flex space-x-2">
                <Button icon="pi pi-pencil"
                        class="p-button-text p-button-sm"
                        @click="openEditModal(slotProps.data)" />
                <Button icon="pi pi-trash"
                        class="p-button-text p-button-sm p-button-danger"
                        @click="deleteAxis(slotProps.data)" />
              </div>
            </template>
          </Column>

          <template #empty>
            <div class="text-center py-8">
              <i class="pi pi-book text-4xl text-gray-300 mb-2"></i>
              <p class="text-gray-500">No hay ejes registrados.</p>
            </div>
          </template>

        </DataTable>

      </template>

    </Card>

    <!-- MODAL -->
    <Dialog v-model:visible="showModal"
            :header="isEditing ? 'Editar Eje Estratégico' : 'Nuevo Eje Estratégico'"
            :modal="true"
            class="w-full max-w-xl mx-4">

      <div class="space-y-4 p-2">
        <div>
          <label class="block text-sm font-medium mb-2">Nombre del Eje</label>
          <InputText v-model="form.name" class="w-full" placeholder="Ej: Desarrollo Institucional" />
        </div>
      </div>

      <template #footer>
        <div class="flex justify-end space-x-3 pt-4">
          <Button label="Cancelar" icon="pi pi-times" class="p-button-text" @click="showModal = false" />
          <Button label="Guardar" icon="pi pi-check" class="p-button-primary" @click="saveAxis" />
        </div>
      </template>

    </Dialog>
  </div>
</template>
