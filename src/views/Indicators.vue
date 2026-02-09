<script setup>
import { ref, onMounted } from "vue";
import apiClient from "../api/axios";

/* PrimeVue */
import { useToast } from "primevue/usetoast";
import { useConfirm } from "primevue/useconfirm";

import Button from "primevue/button";
import Card from "primevue/card";
import DataTable from "primevue/datatable";
import Column from "primevue/column";
import Dropdown from "primevue/dropdown";
import Dialog from "primevue/dialog";
import Toolbar from "primevue/toolbar";
import ProgressSpinner from "primevue/progressspinner";
import InputText from "primevue/inputtext";

const toast = useToast();
const confirm = useConfirm();

/* ==================================================
        STATES
================================================== */
const indicators = ref([]);
const products = ref([]);

const filterProduct = ref("");
const search = ref("");

const showModal = ref(false);
const isEditing = ref(false);

const rows = ref(10);
const page = ref(1);
const first = ref(0);
const totalRecords = ref(0);
const isLoading = ref(true);

const form = ref({
  id: null,
  product_id: "",
  name: "",
  verification_method: ""
});

/* ==================================================
        NORMALIZAR PAGINACIÓN LARAVEL
================================================== */
function parsePayload(data) {
  if (Array.isArray(data)) return { items: data, total: data.length };
  if (data?.data) return { items: data.data, total: Number(data.total ?? 0) };
  return { items: [], total: 0 };
}

function normalizeArray(payload) {
  if (Array.isArray(payload)) return payload;
  if (Array.isArray(payload?.data)) return payload.data;
  if (Array.isArray(payload?.data?.data)) return payload.data.data;
  return [];
}

/* ==================================================
        LOAD DATA
================================================== */
const fetchIndicators = async () => {
  isLoading.value = true;

  try {
    const params = {
      per_page: rows.value,
      page: page.value,
      product_id: filterProduct.value || undefined,
      search: search.value || undefined
    };

    const { data }  = await apiClient.get("/admin/indicators", { params });
    const { items, total } = parsePayload(data);

    indicators.value = items;
    totalRecords.value = total;

  } catch (e) {
    toast.add({
      severity: "error",
      summary: "Error",
      detail: "No se pudieron cargar los indicadores.",
      life: 3000
    });
  } finally {
    isLoading.value = false;
  }
};

const fetchProducts = async () => {
  const { data } = await apiClient.get("/admin/products");
  products.value = normalizeArray(data);
};

/* ==================================================
        MODAL
================================================== */
const resetForm = () => {
  form.value = {
    id: null,
    product_id: "",
    name: "",
    verification_method: ""
  };
};

const openNew = () => {
  resetForm();
  isEditing.value = false;
  showModal.value = true;
};

const openEdit = (indicator) => {
  isEditing.value = true;
  form.value = { ...indicator };
  showModal.value = true;
};

const closeModal = () => {
  showModal.value = false;
};

/* ==================================================
        SAVE
================================================== */
const saveIndicator = async () => {
  if (!form.value.product_id || !form.value.name) {
    toast.add({
      severity: "warn",
      summary: "Campos incompletos",
      detail: "Producto y nombre son obligatorios.",
      life: 3000
    });
    return;
  }

  try {
    if (isEditing.value) {
      await apiClient.put(`/admin/indicators/${form.value.id}`, form.value);
      toast.add({
        severity: "success",
        summary: "Actualizado",
        detail: "Indicador actualizado correctamente.",
        life: 3000
      });
    } else {
      await apiClient.post(`/admin/indicators`, form.value);
      toast.add({
        severity: "success",
        summary: "Guardado",
        detail: "Indicador creado correctamente.",
        life: 3000
      });
    }

    closeModal();
    fetchIndicators();

  } catch (e) {
    toast.add({
      severity: "error",
      summary: "Error",
      detail: "Hubo un problema al guardar.",
      life: 3000
    });
  }
};

/* ==================================================
        DELETE
================================================== */
const deleteIndicator = (indicator) => {
  confirm.require({
    message: `¿Eliminar el indicador "${indicator.name}"?`,
    header: "Confirmación",
    icon: "pi pi-exclamation-triangle",
    acceptClass: "p-button-danger",
    acceptLabel: "Eliminar",
    rejectLabel: "Cancelar",

    accept: async () => {
      await apiClient.delete(`/admin/indicators/${indicator.id}`);
      toast.add({
        severity: "warn",
        summary: "Eliminado",
        detail: "Indicador eliminado correctamente.",
        life: 3000
      });
      fetchIndicators();
    }
  });
};

/* ==================================================
        TABLE EVENTS
================================================== */
const doSearch = () => {
  page.value = 1;
  first.value = 0;
  fetchIndicators();
};

const clearSearch = () => {
  search.value = "";
  filterProduct.value = "";
  doSearch();
};

function onPageChange(evt) {
  first.value = evt.first;
  rows.value = evt.rows;
  page.value = Math.floor(evt.first / evt.rows) + 1;
  fetchIndicators();
}

/* ==================================================
        INIT
================================================== */
onMounted(() => {
  fetchProducts();
  fetchIndicators();
});
</script>

<template>
  <div class="space-y-6">
    <Card class="bg-white shadow-sm border-0">

      <template #title>
        <h2 class="text-xl font-bold text-gray-900">Gestión de Indicadores</h2>
      </template>

      <template #content>

        <!-- TOOLBAR -->
        <Toolbar class="mb-4 bg-gray-50 border-gray-200 rounded-lg">
          <template #start>
            <div class="flex items-center gap-3">

              <InputText
                v-model="search"
                placeholder="Buscar indicador..."
                @keyup.enter="doSearch"
              />

              <Dropdown
                v-model="filterProduct"
                :options="products"
                optionLabel="name"
                optionValue="id"
                placeholder="Filtrar por producto"
                class="w-60"
                @change="doSearch"
              />

              <Button icon="pi pi-search" label="Buscar" class="p-button-secondary" @click="doSearch" />
              <Button icon="pi pi-times" label="Limpiar" class="p-button-text" @click="clearSearch" />

            </div>
          </template>

          <template #end>
            <Button icon="pi pi-plus" label="Nuevo Indicador" class="p-button-primary" @click="openNew" />
          </template>
        </Toolbar>

        <!-- LOADING -->
        <div v-if="isLoading" class="flex justify-center py-8">
          <ProgressSpinner />
        </div>

        <!-- TABLE -->
        <DataTable
          v-else
          :value="indicators"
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

          <Column header="Producto">
            <template #body="slotProps">
              {{ slotProps.data.product?.name }}
            </template>
          </Column>

          <Column field="name" header="Indicador" sortable />

          <Column field="verification_method" header="Método de Verificación" />

          <Column header="Acciones" style="width: 150px">
            <template #body="slotProps">
              <div class="flex space-x-2">
                <Button
                  icon="pi pi-pencil"
                  class="p-button-text p-button-sm"
                  @click="openEdit(slotProps.data)"
                />

                <Button
                  icon="pi pi-trash"
                  class="p-button-danger p-button-text p-button-sm"
                  @click="deleteIndicator(slotProps.data)"
                />
              </div>
            </template>
          </Column>

        </DataTable>
      </template>

    </Card>

    <!-- MODAL -->
    <Dialog
      v-model:visible="showModal"
      :modal="true"
      header="Indicador"
      class="w-full max-w-lg mx-4"
    >
      <div class="space-y-4">

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">Producto</label>
          <Dropdown
            v-model="form.product_id"
            :options="products"
            optionValue="id"
            optionLabel="name"
            placeholder="Seleccione un producto"
            class="w-full"
          />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">Nombre del Indicador</label>
          <InputText v-model="form.name" class="w-full" />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">Método de Verificación</label>
          <InputText v-model="form.verification_method" class="w-full" />
        </div>

      </div>

      <template #footer>
        <div class="flex justify-end space-x-3 pt-4">
          <Button label="Cancelar" icon="pi pi-times" class="p-button-text" @click="closeModal" />
          <Button label="Guardar" icon="pi pi-check" class="p-button-primary" @click="saveIndicator" />
        </div>
      </template>
    </Dialog>

  </div>
</template>

<style scoped>
</style>
