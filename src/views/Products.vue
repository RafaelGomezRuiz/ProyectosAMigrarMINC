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
import Textarea from "primevue/textarea";
import ProgressSpinner from "primevue/progressspinner";
import Toolbar from "primevue/toolbar";

const toast = useToast();
const confirm = useConfirm();

/* ============================
      STATE
============================ */
const products = ref([]);
const poas = ref([]);
const strategicObjectives = ref([]);
const departments = ref([]);

const isLoading = ref(true);

const search = ref("");
const rows = ref(10);
const totalRecords = ref(0);
const page = ref(1);
const first = ref(0);

const showModal = ref(false);
const isEditing = ref(false);

/* FORM (alineado al Model Product) */
const form = ref({
  id: null,
  poa_id: null,
  strategic_objective_id: null,
  department_id: null,
  name: "",
  description: "",
  impact_description: "",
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

function safeNumber(val, fallback = 0) {
  const n = Number(val);
  return Number.isFinite(n) ? n : fallback;
}

function normalizeArray(payload) {
  if (Array.isArray(payload)) return payload;
  if (Array.isArray(payload?.data)) return payload.data;
  if (Array.isArray(payload?.data?.data)) return payload.data.data;
  return [];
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
    const list = normalizeArray(data);
    poas.value = list.map((p) => ({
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

const fetchStrategicObjectives = async () => {
  try {
    // Ajusta esta ruta si en tu backend se llama diferente
    const { data } = await apiClient.get("/admin/strategic-objectives");
    const list = normalizeArray(data);
    strategicObjectives.value = list.map((o) => ({
      id: o.id,
      label: o.name,
    }));
  } catch {
    toast.add({
      severity: "error",
      summary: "Error",
      detail: "No se pudieron cargar los objetivos estratégicos.",
      life: 3000,
    });
  }
};

const fetchDepartments = async () => {
  try {
    // Ajusta esta ruta si en tu backend se llama diferente
    const { data } = await apiClient.get("/admin/getdepartments");
    const list = normalizeArray(data);
    departments.value = list.map((d) => ({
      id: d.id,
      label: d.name   }));
  } catch {
    toast.add({
      severity: "error",
      summary: "Error",
      detail: "No se pudieron cargar los departamentos.",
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
    const payload = {
      poa_id: form.value.poa_id,
      strategic_objective_id: form.value.strategic_objective_id,
      department_id: form.value.department_id,
      name: form.value.name,
      description: form.value.description || null,
      impact_description: form.value.impact_description || null,
      unit: form.value.unit,
      target_value: form.value.target_value,
      budget_allocated: form.value.budget_allocated,
    };

    if (isEditing.value) {
      await apiClient.put(`/admin/products/${form.value.id}`, payload);
      toast.add({
        severity: "success",
        summary: "Actualizado",
        detail: "Producto actualizado correctamente.",
        life: 3000,
      });
    } else {
      await apiClient.post("/admin/products", payload);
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
      : (error.response?.data?.message ?? "Ocurrió un error al guardar el producto.");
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
      } catch (error) {
        toast.add({
          severity: "error",
          summary: "Error",
          detail: error.response?.data?.message ?? "No se pudo eliminar el producto.",
          life: 4000,
        });
      }
    },
  });
};

/* ============================
      UI ACTIONS
============================ */
const resetForm = () => {
  form.value = {
    id: null,
    poa_id: null,
    strategic_objective_id: null,
    department_id: null,
    name: "",
    description: "",
    impact_description: "",
    unit: "",
    target_value: 0,
    budget_allocated: 0,
  };
};

const openNewModal = () => {
  isEditing.value = false;
  resetForm();
  showModal.value = true;
};

const openEditModal = (item) => {
  isEditing.value = true;

  form.value = {
    id: item.id,
    poa_id: item.poa_id,
    strategic_objective_id: item.strategic_objective_id,
    department_id: item.department_id,
    name: item.name ?? "",
    description: item.description ?? "",
    impact_description: item.impact_description ?? "",
    unit: item.unit ?? "",
    target_value: safeNumber(item.target_value, 0),
    budget_allocated: safeNumber(item.budget_allocated, 0),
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

function trunc(txt, max = 60) {
  if (!txt) return "—";
  const s = String(txt);
  return s.length > max ? s.slice(0, max) + "…" : s;
}

onMounted(() => {
  fetchProducts();
  fetchPOAs();
  fetchStrategicObjectives();
  fetchDepartments();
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
          <Column header="POA Año">
            <template #body="{ data }">
              {{ data.poa?.year ?? "—" }}
            </template>
          </Column>

          <Column header="Objetivo Estratégico">
            <template #body="{ data }">
              {{ data.strategic_objective?.name ?? data.strategicObjective?.name ?? "—" }}
            </template>
          </Column>

          <Column header="Departamento">
            <template #body="{ data }">
              {{ data.department?.name ?? "—" }}
            </template>
          </Column>

          <Column field="name" header="Producto" sortable />

          <Column header="Descripción">
            <template #body="{ data }">
              {{ trunc(data.description, 70) }}
            </template>
          </Column>

          <Column header="Impacto">
            <template #body="{ data }">
              {{ trunc(data.impact_description, 70) }}
            </template>
          </Column>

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
          <label class="block text-sm font-medium mb-2">Objetivo Estratégico</label>
          <Dropdown
            v-model="form.strategic_objective_id"
            :options="strategicObjectives"
            optionLabel="label"
            optionValue="id"
            placeholder="Seleccione un objetivo"
            class="w-full"
          />
        </div>

        <div>
          <label class="block text-sm font-medium mb-2">Departamento (Unidad ejecutora)</label>
          <Dropdown
            v-model="form.department_id"
            :options="departments"
            optionLabel="label"
            optionValue="id"
            placeholder="Seleccione un departamento"
            class="w-full"
          />
          <small class="text-gray-500">
            Nota: si tu usuario no es admin, el backend puede ignorar este campo y asignarlo automáticamente.
          </small>
        </div>

        <div>
          <label class="block text-sm font-medium mb-2">Nombre</label>
          <InputText v-model="form.name" class="w-full" />
        </div>

        <div>
          <label class="block text-sm font-medium mb-2">Descripción</label>
          <Textarea v-model="form.description" class="w-full" autoResize rows="3" />
        </div>

        <div>
          <label class="block text-sm font-medium mb-2">Descripción de Impacto</label>
          <Textarea v-model="form.impact_description" class="w-full" autoResize rows="3" />
        </div>

        <div>
          <label class="block text-sm font-medium mb-2">Unidad</label>
          <InputText v-model="form.unit" class="w-full" />
        </div>

        <div>
          <label class="block text-sm font-medium mb-2">Meta</label>
          <InputText v-model="form.target_value" type="number" class="w-full" />
        </div>

        <div>
          <label class="block text-sm font-medium mb-2">Presupuesto Asignado</label>
          <InputText v-model="form.budget_allocated" type="number" class="w-full" />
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
