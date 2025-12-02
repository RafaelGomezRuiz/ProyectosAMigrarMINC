<script setup>
import { ref, onMounted } from "vue";
import apiClient from "../api/axios";
import { useToast } from "primevue/usetoast";
import { useConfirm } from "primevue/useconfirm";

import Button from "primevue/button";
import Card from "primevue/card";
import DataTable from "primevue/datatable";
import Column from "primevue/column";
import Dialog from "primevue/dialog";
import InputText from "primevue/inputtext";
import Dropdown from "primevue/dropdown";
import ProgressSpinner from "primevue/progressspinner";
import Toolbar from "primevue/toolbar";

const toast = useToast();
const confirm = useConfirm();

/* ============================
      STATE
============================ */
const products = ref([]);
const poas = ref([]);

const isLoading = ref(true);

const search = ref("");
const rows = ref(10);
const totalRecords = ref(0);
const page = ref(1);
const first = ref(0);

const showModal = ref(false);
const isEditing = ref(false);

/* FORM */
const form = ref({
  id: null,
  poa_id: null,
  name: "",
  unit: "",
  target_value: 0,
  budget_allocated: 0,
});

/* ============================
   PAGINACIÓN + ADAPTACIÓN
============================ */
function parseLaravelPayload(data) {
  if (Array.isArray(data)) {
    return { items: data, total: data.length };
  }
  if (data && Array.isArray(data.data)) {
    return { items: data.data, total: Number(data.total ?? data.data.length) };
  }
  return { items: [], total: 0 };
}

/* ============================
      API LOADERS
============================ */
const fetchProducts = async () => {
  isLoading.value = true;

  try {
    const { data } = await apiClient.get("/admin/products", {
      params: {
        per_page: rows.value,
        page: page.value,
        search: search.value || undefined,
      },
    });

    const { items, total } = parseLaravelPayload(data);
    products.value = items;
    totalRecords.value = total;
  } catch (error) {
    toast.add({
      severity: "error",
      summary: "Error",
      detail: "No se pudieron cargar los productos.",
      life: 3000,
    });
  } finally {
    isLoading.value = false;
  }
};

const fetchPOAs = async () => {
  try {
    const { data } = await apiClient.get("/admin/poas");

    poas.value = data.map((p) => ({
      id: p.id,
      label: `${p.year} - ${p.strategic_objective?.name ?? "Sin objetivo"}`,
    }));
  } catch {
    toast.add({
      severity: "error",
      summary: "Error",
      detail: "No se pudieron cargar los POAs.",
      life: 3000,
    });
  }
};

/* ============================
      CRUD
============================ */
const saveProduct = async () => {
  isLoading.value = true;

  try {
    if (isEditing.value) {
      await apiClient.put(`/admin/products/${form.value.id}`, form.value);
      toast.add({
        severity: "success",
        summary: "Actualizado",
        detail: "Producto actualizado correctamente.",
        life: 3000,
      });
    } else {
      await apiClient.post("/admin/products", form.value);
      toast.add({
        severity: "success",
        summary: "Guardado",
        detail: "Producto creado correctamente.",
        life: 3000,
      });
    }

    showModal.value = false;
    await fetchProducts();
  } catch (error) {
    const messages = error.response?.data?.errors
      ? Object.values(error.response.data.errors).flat().join(" ")
      : "Ocurrió un error al guardar el producto.";
    toast.add({
      severity: "error",
      summary: "Error",
      detail: messages,
      life: 5000,
    });
  } finally {
    isLoading.value = false;
  }
};

const deleteProduct = (item) => {
  confirm.require({
    message: `¿Estás seguro de eliminar el producto "${item.name}"?`,
    header: "Confirmación",
    icon: "pi pi-exclamation-triangle",
    acceptClass: "p-button-danger",
    acceptLabel: "Sí, eliminar",
    rejectLabel: "Cancelar",
    accept: async () => {
      try {
        await apiClient.delete(`/admin/products/${item.id}`);
        toast.add({
          severity: "warn",
          summary: "Eliminado",
          detail: "Producto eliminado.",
          life: 3000,
        });
        await fetchProducts();
      } catch {
        toast.add({
          severity: "error",
          summary: "Error",
          detail: "No se pudo eliminar el producto.",
          life: 3000,
        });
      }
    },
  });
};

/* ============================
      UI ACTIONS
============================ */
const openNewModal = () => {
  isEditing.value = false;
  form.value = {
    id: null,
    poa_id: null,
    name: "",
    unit: "",
    target_value: 0,
    budget_allocated: 0,
  };
  showModal.value = true;
};

const openEditModal = (item) => {
  isEditing.value = true;

  form.value = {
    id: item.id,
    poa_id: item.poa_id,
    name: item.name,
    unit: item.unit,
    target_value: item.target_value,
    budget_allocated: item.budget_allocated,
  };

  showModal.value = true;
};

function onPageChange(evt) {
  first.value = evt.first;
  rows.value = evt.rows;
  page.value = Math.floor(evt.first / evt.rows) + 1;
  fetchProducts();
}

function doSearch() {
  page.value = 1;
  first.value = 0;
  fetchProducts();
}

function clearSearch() {
  search.value = "";
  page.value = 1;
  first.value = 0;
  fetchProducts();
}

onMounted(() => {
  fetchProducts();
  fetchPOAs();
});
</script>

<template>
  <div class="space-y-6">
    <Card class="bg-white shadow-sm border-0">

      <template #title>
        <div class="flex items-center justify-between">
          <h2 class="text-xl font-bold text-gray-900">Gestión de Productos</h2>
        </div>
      </template>

      <template #content>

        <!-- TOOLBAR -->
        <Toolbar class="mb-4 bg-gray-50 border-gray-200 rounded-lg">
          <template #start>
            <div class="flex items-center gap-2">
              <InputText
                v-model="search"
                placeholder="Buscar por nombre..."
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
              label="Nuevo Producto"
              icon="pi pi-plus"
              class="p-button-primary"
              @click="openNewModal"
            />
          </template>
        </Toolbar>

        <!-- LOADING -->
        <div v-if="isLoading" class="flex justify-center items-center py-8">
          <ProgressSpinner />
        </div>

        <!-- TABLA -->
        <DataTable
          v-else
          :value="products"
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

          <!-- COLUMNA POA -->
          <Column header="POA Año">
            <template #body="{ data }">
              {{ data.poa?.year ?? "—" }}
            </template>
          </Column>

          <Column field="name" header="Producto" sortable />
          <Column field="unit" header="Unidad" sortable />
          <Column field="target_value" header="Meta" sortable />
          <Column field="budget_allocated" header="Presupuesto" sortable />

          <Column header="Acciones">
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
                  @click="deleteProduct(slotProps.data)"
                />
              </div>
            </template>
          </Column>

          <template #empty>
            <div class="text-center py-8">
              <i class="pi pi-box text-4xl text-gray-300 mb-2"></i>
              <p class="text-gray-500">No hay productos registrados.</p>
            </div>
          </template>
        </DataTable>
      </template>
    </Card>

    <!-- MODAL -->
    <Dialog
      v-model:visible="showModal"
      :header="isEditing ? 'Editar Producto' : 'Nuevo Producto'"
      :modal="true"
      class="w-full max-w-2xl mx-4"
    >
      <div class="space-y-4 p-2">

        <div>
          <label class="block text-sm font-medium mb-2">POA</label>
          <Dropdown
            v-model="form.poa_id"
            :options="poas"
            optionLabel="label"
            optionValue="id"
            placeholder="Seleccione un POA"
            class="w-full"
          />
        </div>

        <div>
          <label class="block text-sm font-medium mb-2">Nombre</label>
          <InputText v-model="form.name" class="w-full" />
        </div>

        <div>
          <label class="block text-sm font-medium mb-2">Unidad</label>
          <InputText v-model="form.unit" class="w-full" />
        </div>

        <div>
          <label class="block text-sm font-medium mb-2">Meta</label>
          <InputText
            v-model="form.target_value"
            type="number"
            class="w-full"
          />
        </div>

        <div>
          <label class="block text-sm font-medium mb-2">Presupuesto Asignado</label>
          <InputText
            v-model="form.budget_allocated"
            type="number"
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
            @click="saveProduct"
          />
        </div>
      </template>
    </Dialog>
  </div>
</template>
