<script setup>
import { ref, onMounted } from "vue";
import apiClient from "../api/axios";

import { useToast } from "primevue/usetoast";
import { useConfirm } from "primevue/useconfirm";

/* PrimeVue */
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

/* =====================================
          STATE
===================================== */
const evidences = ref([]);
const progresses = ref([]);

const filterProgress = ref("");
const search = ref("");

const showModal = ref(false);
const selectedFile = ref(null);

const rows = ref(10);
const page = ref(1);
const totalRecords = ref(0);
const first = ref(0);
const isLoading = ref(true);

const form = ref({
  id: null,
  progress_id: ""
});

/* =====================================
        PAYLOAD NORMALIZER
===================================== */
function normalize(data) {
  if (Array.isArray(data)) return { items: data, total: data.length };

  if (data?.data) {
    return { items: data.data, total: Number(data.total) };
  }

  return { items: [], total: 0 };
}

/* =====================================
          LOAD DATA
===================================== */
const fetchEvidences = async () => {
  isLoading.value = true;

  try {
    const params = {
      per_page: rows.value,
      page: page.value,
      progress_id: filterProgress.value || undefined,
      search: search.value || undefined
    };

    const { data } = await apiClient.get("/admin/evidences", { params });
    const { items, total } = normalize(data);

    evidences.value = items;
    totalRecords.value = total;

  } catch (e) {
    toast.add({
      severity: "error",
      summary: "Error",
      detail: "No se pudieron cargar las evidencias.",
      life: 3000
    });
  } finally {
    isLoading.value = false;
  }
};

const fetchProgresses = async () => {
  const { data } = await apiClient.get("/admin/progresses");
  progresses.value = data;
};

/* =====================================
            MODAL
===================================== */
const openUpload = () => {
  form.value = { progress_id: "" };
  selectedFile.value = null;
  showModal.value = true;
};

const closeModal = () => {
  showModal.value = false;
};

const onFileSelect = (e) => {
  selectedFile.value = e.target.files[0];
};

/* =====================================
          UPLOAD FILE
===================================== */
const uploadEvidence = async () => {
  if (!form.value.progress_id || !selectedFile.value) {
    toast.add({
      severity: "warn",
      summary: "Faltan datos",
      detail: "Debe seleccionar un avance y un archivo.",
      life: 3000
    });
    return;
  }

  const fd = new FormData();
  fd.append("progress_id", form.value.progress_id);
  fd.append("file", selectedFile.value);

  try {
    await apiClient.post("/admin/evidences", fd, {
      headers: { "Content-Type": "multipart/form-data" }
    });

    toast.add({
      severity: "success",
      summary: "Éxito",
      detail: "Evidencia subida correctamente.",
      life: 3000
    });

    closeModal();
    fetchEvidences();

  } catch (e) {
    toast.add({
      severity: "error",
      summary: "Error",
      detail: "No se pudo subir la evidencia.",
      life: 3000
    });
  }
};

/* =====================================
            DELETE
===================================== */
const deleteEvidence = (ev) => {
  confirm.require({
    message: `¿Eliminar evidencia "${ev.file_name}"?`,
    header: "Confirmación",
    icon: "pi pi-exclamation-triangle",
    acceptClass: "p-button-danger",
    acceptLabel: "Eliminar",
    rejectLabel: "Cancelar",
    accept: async () => {
      await apiClient.delete(`/admin/evidences/${ev.id}`);
      toast.add({
        severity: "warn",
        summary: "Eliminado",
        detail: "Evidencia eliminada correctamente.",
        life: 3000
      });
      fetchEvidences();
    }
  });
};

/* =====================================
            TABLE EVENTS
===================================== */
function doSearch() {
  page.value = 1;
  first.value = 0;
  fetchEvidences();
}

function clearSearch() {
  search.value = "";
  filterProgress.value = "";
  doSearch();
}

function onPageChange(evt) {
  first.value = evt.first;
  rows.value = evt.rows;
  page.value = Math.floor(evt.first / evt.rows) + 1;
  fetchEvidences();
}

/* =====================================
            INIT
===================================== */
onMounted(() => {
  fetchProgresses();
  fetchEvidences();
});
</script>



<template>
  <div class="space-y-6">

    <Card class="bg-white shadow-sm border-0">

      <template #title>
        <h2 class="text-xl font-bold text-gray-900">Evidencias</h2>
      </template>

      <template #content>

        <!-- TOOLBAR -->
        <Toolbar class="mb-4 bg-gray-50 border-gray-200 rounded-lg">

          <template #start>
            <div class="flex items-center gap-3">

              <InputText
                v-model="search"
                placeholder="Buscar archivo..."
                @keyup.enter="doSearch"
              />

              <Dropdown
                v-model="filterProgress"
                :options="progresses"
                optionValue="id"
                optionLabel="activity.name"
                placeholder="Filtrar por avance"
                class="w-64"
                @change="doSearch"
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
              icon="pi pi-upload"
              label="Subir Evidencia"
              class="p-button-primary"
              @click="openUpload"
            />
          </template>

        </Toolbar>

        <!-- LOADING -->
        <div v-if="isLoading" class="flex justify-center py-8">
          <ProgressSpinner />
        </div>

        <!-- TABLE -->
        <DataTable
          v-else
          :value="evidences"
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

          <Column header="Actividad" field="progress.activity.name" sortable />

          <Column header="Periodo" field="progress.report_period" sortable />

          <Column header="Archivo">
            <template #body="slotProps">
              <a
                :href="slotProps.data.url"
                target="_blank"
                class="text-blue-700 underline"
              >
                {{ slotProps.data.file_name }}
              </a>
            </template>
          </Column>

          <Column field="file_type" header="Tipo" sortable />

          <Column header="Acciones" style="width: 140px">
            <template #body="slotProps">
              <Button
                icon="pi pi-trash"
                class="p-button-danger p-button-text p-button-sm"
                @click="deleteEvidence(slotProps.data)"
              />
            </template>
          </Column>

        </DataTable>

      </template>
    </Card>

    <!-- UPLOAD MODAL -->
    <Dialog
      v-model:visible="showModal"
      header="Subir Evidencia"
      modal
      class="w-full max-w-lg"
    >

      <div class="space-y-4">

        <div>
          <label class="block text-sm font-medium mb-2">Avance (Progress)</label>
          <Dropdown
            v-model="form.progress_id"
            :options="progresses"
            optionValue="id"
            optionLabel="activity.name"
            placeholder="Seleccione un avance"
            class="w-full"
          />
        </div>

        <div>
          <label class="block text-sm font-medium mb-2">Archivo</label>
          <input
            type="file"
            class="p-inputtext w-full border rounded p-2"
            @change="onFileSelect"
          />
        </div>

      </div>

      <template #footer>
        <div class="flex justify-end space-x-3">
          <Button
            label="Cancelar"
            icon="pi pi-times"
            class="p-button-text"
            @click="closeModal"
          />

          <Button
            label="Subir"
            icon="pi pi-upload"
            class="p-button-primary"
            @click="uploadEvidence"
          />
        </div>
      </template>

    </Dialog>

  </div>
</template>
