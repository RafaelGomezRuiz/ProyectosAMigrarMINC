<script setup>
import { ref, onMounted } from 'vue';
import apiClient from '../api/axios';
import { useToast } from 'primevue/usetoast';
import { useConfirm } from 'primevue/useconfirm';

/* PRIMEVUE */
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

/* ============================
      STATE
============================ */
const poas = ref([]);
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
  year: '',
  responsible_user_id: '',
  status: 'activo'
});

/* ============================
      PARSE PAYLOAD LARAVEL
============================ */
function parsePayload(data) {
  if (Array.isArray(data)) return { items: data, total: data.length };
  if (data && Array.isArray(data.data)) {
    return {
      items: data.data,
      total: Number(data.total ?? data.data.length)
    };
  }
  return { items: [], total: 0 };
}

/* ============================
      LOADERS
============================ */
const fetchPOA = async () => {
  isLoading.value = true;

  try {
    const { data } = await apiClient.get('/admin/poas', {
      params: {
        per_page: rows.value,
        page: page.value,
        search: search.value || undefined
      }
    });

    const { items, total } = parsePayload(data);
    poas.value = items;
    totalRecords.value = total;
  } catch (err) {
    console.error(err);
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'No se pudieron cargar los POA.',
      life: 3000
    });
  } finally {
    isLoading.value = false;
  }
};

const loadUsers = async () => {
  try {
    const { data } = await apiClient.get('/admin/usuarios');
    // Si el endpoint devuelve { data: [...] }
    users.value = Array.isArray(data) ? data : data.data ?? [];
  } catch (err) {
    console.error(err);
    toast.add({
      severity: 'warn',
      summary: 'Aviso',
      detail: 'No se pudieron cargar los usuarios responsables.',
      life: 3000
    });
  }
};

/* ============================
      CRUD
============================ */
const savePOA = async () => {
  if (!form.value.year || !form.value.responsible_user_id || !form.value.status) {
    toast.add({
      severity: 'warn',
      summary: 'Validación',
      detail: 'Completa todos los campos obligatorios.',
      life: 3000
    });
    return;
  }

  isLoading.value = true;

  const payload = {
    year: form.value.year,
    responsible_user_id: form.value.responsible_user_id,
    status: form.value.status
  };

  try {
    if (isEditing.value && form.value.id) {
      await apiClient.put(`/admin/poas/${form.value.id}`, payload);
      toast.add({
        severity: 'success',
        summary: 'Actualizado',
        detail: 'POA actualizado correctamente.',
        life: 3000
      });
    } else {
      await apiClient.post('/admin/poas', payload);
      toast.add({
        severity: 'success',
        summary: 'Guardado',
        detail: 'POA creado correctamente.',
        life: 3000
      });
    }

    showModal.value = false;
    await fetchPOA();
  } catch (err) {
    console.error(err);
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'No se pudo guardar el POA.',
      life: 3000
    });
  } finally {
    isLoading.value = false;
  }
};

const deletePOA = (poa) => {
  confirm.require({
    message: `¿Seguro deseas eliminar el POA del año "${poa.year}"?`,
    header: 'Confirmación',
    icon: 'pi pi-exclamation-triangle',
    acceptClass: 'p-button-danger',
    acceptLabel: 'Sí, eliminar',
    rejectLabel: 'Cancelar',
    accept: async () => {
      try {
        await apiClient.delete(`/admin/poas/${poa.id}`);
        toast.add({
          severity: 'warn',
          summary: 'Eliminado',
          detail: 'POA eliminado correctamente.',
          life: 3000
        });
        await fetchPOA();
      } catch (err) {
        console.error(err);
        toast.add({
          severity: 'error',
          summary: 'Error',
          detail: 'No se pudo eliminar.',
          life: 3000
        });
      }
    }
  });
};

/* ============================
      UI ACTIONS
============================ */
const openNewModal = () => {
  isEditing.value = false;
  form.value = {
    id: null,
    year: new Date().getFullYear(),
    responsible_user_id: '',
    status: 'activo'
  };
  showModal.value = true;
};

const openEditModal = (poa) => {
  isEditing.value = true;
  form.value = {
    id: poa.id,
    year: poa.year,
    responsible_user_id: poa.responsible_user_id ?? poa.responsible_user?.id ?? '',
    status: poa.status ?? 'activo'
  };
  showModal.value = true;
};

function onPageChange(evt) {
  first.value = evt.first;
  rows.value = evt.rows;
  page.value = Math.floor(evt.first / evt.rows) + 1;
  fetchPOA();
}

function doSearch() {
  page.value = 1;
  first.value = 0;
  fetchPOA();
}

function clearSearch() {
  search.value = '';
  page.value = 1;
  first.value = 0;
  fetchPOA();
}

onMounted(() => {
  fetchPOA();
  loadUsers();
});
</script>

<template>
  <div class="space-y-6">
    <Card class="bg-white shadow-sm border-0">
      <!-- TÍTULO -->
      <template #title>
        <div class="flex items-center justify-between">
          <h2 class="text-xl font-bold text-gray-900">
            POA - Plan Operativo Anual
          </h2>
        </div>
      </template>

      <template #content>
        <!-- Toolbar -->
        <Toolbar class="mb-4 bg-gray-50 border-gray-200 rounded-lg">
          <template #start>
            <div class="flex items-center gap-2">
              <InputText
                v-model="search"
                placeholder="Buscar por año..."
                @keyup.enter="doSearch"
              />
              <Button
                icon="pi pi-search"
                label="Buscar"
                class="p-button-secondary"
                @click="doSearch"
              />
              <Button
                icon="pi pi-times"
                label="Limpiar"
                class="p-button-text"
                @click="clearSearch"
              />
            </div>
          </template>

          <template #end>
            <Button
              label="Nuevo POA"
              icon="pi pi-plus"
              class="p-button-primary"
              @click="openNewModal"
            />
          </template>
        </Toolbar>

        <!-- LOADING -->
        <div v-if="isLoading" class="flex justify-center py-8">
          <ProgressSpinner />
        </div>

        <!-- TABLA -->
        <DataTable
          v-else
          :value="poas"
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
          <Column field="year" header="Año" sortable />

          <Column header="Responsable" sortable>
            <template #body="slotProps">
              <span>
                {{
                  slotProps.data.responsible_user?.name
                    || slotProps.data.responsibleUser?.name
                    || '—'
                }}
              </span>
            </template>
          </Column>

          <Column header="Estatus">
            <template #body="slotProps">
              <span
                class="px-2 py-1 rounded text-white text-xs"
                :class="{
                  'bg-green-500': slotProps.data.status === 'activo',
                  'bg-gray-400': slotProps.data.status === 'inactivo',
                  'bg-blue-500': slotProps.data.status === 'en_proceso',
                  'bg-purple-500': slotProps.data.status === 'finalizado'
                }"
              >
                {{ slotProps.data.status }}
              </span>
            </template>
          </Column>

          <Column header="Acciones" style="width: 150px">
            <template #body="slotProps">
              <div class="flex space-x-2">
                <Button
                  icon="pi pi-pencil"
                  class="p-button-text p-button-sm"
                  @click="openEditModal(slotProps.data)"
                />

                <Button
                  icon="pi pi-trash"
                  class="p-button-text p-button-sm p-button-danger"
                  @click="deletePOA(slotProps.data)"
                />
              </div>
            </template>
          </Column>

          <template #empty>
            <div class="text-center py-8 text-gray-500">
              No hay POA registrados.
            </div>
          </template>
        </DataTable>
      </template>
    </Card>

    <!-- MODAL -->
    <Dialog
      v-model:visible="showModal"
      :header="isEditing ? 'Editar POA' : 'Nuevo POA'"
      :modal="true"
      class="w-full max-w-xl mx-4"
    >
      <div class="space-y-4">
        <div>
          <label class="block text-sm font-medium mb-2">Año</label>
          <InputText type="number" v-model="form.year" class="w-full" />
        </div>

        <div>
          <label class="block text-sm font-medium mb-2">Responsable</label>
          <Dropdown
            v-model="form.responsible_user_id"
            :options="users"
            optionLabel="name"
            optionValue="id"
            placeholder="Seleccione..."
            class="w-full"
          />
        </div>

        <div>
          <label class="block text-sm font-medium mb-2">Estatus</label>
          <Dropdown
            v-model="form.status"
            :options="[
              { label: 'Activo', value: 'activo' },
              { label: 'Inactivo', value: 'inactivo' },
              { label: 'En Proceso', value: 'en_proceso' },
              { label: 'Finalizado', value: 'finalizado' }
            ]"
            placeholder="Seleccione..."
            class="w-full"
          />
        </div>
      </div>

      <template #footer>
        <div class="flex justify-end space-x-3 pt-4">
          <Button
            label="Cancelar"
            icon="pi pi-times"
            class="p-button-text"
            @click="showModal = false"
          />
          <Button
            label="Guardar"
            icon="pi pi-check"
            class="p-button-primary"
            @click="savePOA"
          />
        </div>
      </template>
    </Dialog>
  </div>
</template>
