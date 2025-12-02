<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import { storeToRefs } from 'pinia';
import { useProcesosStore } from '../stores/procesosStore';
import { useConfirm } from 'primevue/useconfirm';
import { useToast } from 'primevue/usetoast';
import apiClient from '../api/axios';

// PrimeVue
import Button from 'primevue/button';
import Card from 'primevue/card';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import ProgressSpinner from 'primevue/progressspinner';
import Chart from 'primevue/chart';
import Tag from 'primevue/tag';
import Dialog from 'primevue/dialog';
import InputText from 'primevue/inputtext';
import Dropdown from 'primevue/dropdown';
import Calendar from 'primevue/calendar';
import Checkbox from 'primevue/checkbox';

// Store
const store = useProcesosStore();
const confirm = useConfirm();
const toast = useToast();

const {
  procesos,
  postulantes,
  selectedProceso,
  isLoading,
} = storeToRefs(store);

const { fetchProcesos, selectProceso } = store;

/* =========================
   Modales y formularios
========================= */
const showProcesoModal = ref(false);
const formProceso = ref({
  id: null,
  ano: new Date().getFullYear(),
  desde: '',
  hasta: '',
  estado: 'Cerrado',
});

const showPostulanteModal = ref(false);
const formPostulante = ref({
  id: null,
  nombre_completo: '',
  cargo: '',
  email: '',
  telefono: '',
  grupo_ocupacional: '',
  valores: [],
  // foto_url llega desde el backend si existe
});

const fotoFile = ref(null);        // File seleccionado (solo en el cliente)
const fotoPreview = ref(null);     // URL.createObjectURL o foto_url existente
const isUploadingFoto = ref(false);

// Opciones para formularios
const valoresOptions = ref([
  'Colaboración', 'Compromiso', 'Confiabilidad', 'Disciplina', 'Discreción',
  'Honestidad', 'Honorabilidad', 'Honradez', 'Probidad', 'Rectitud',
  'Responsabilidad', 'Trabajo en equipo', 'Vocación al servicio',
]);
const grupoOcupacionalOptions = ref(['I', 'II', 'III', 'IV', 'V']);

const openProcesoModal = (proceso = null) => {
  formProceso.value = proceso
    ? { ...proceso, desde: new Date(proceso.desde), hasta: new Date(proceso.hasta) }
    : { id: null, ano: new Date().getFullYear(), desde: '', hasta: '', estado: 'Cerrado' };
  showProcesoModal.value = true;
};

const resetFotoPreview = () => {
  if (fotoPreview.value && fotoPreview.value.startsWith('blob:')) {
    URL.revokeObjectURL(fotoPreview.value);
  }
  fotoPreview.value = null;
};

const openPostulanteModal = (postulante = null) => {
  resetFotoPreview();
  fotoFile.value = null;

  if (postulante) {
    formPostulante.value = { ...postulante };
    fotoPreview.value = postulante.foto_url || null;
  } else {
    formPostulante.value = {
      id: null,
      nombre_completo: '',
      cargo: '',
      email: '',
      telefono: '',
      grupo_ocupacional: '',
      valores: [],
    };
    fotoPreview.value = null;
  }
  showPostulanteModal.value = true;
};

function onFotoChange(e) {
  const file = e.target.files?.[0] ?? null;
  if (file && file.size > 2 * 1024 * 1024) {
    toast.add({ severity: 'warn', summary: 'Archivo grande', detail: 'Máximo 2MB.', life: 3000 });
    e.target.value = '';
    return;
  }
  fotoFile.value = file;
  if (file) {
    resetFotoPreview();
    fotoPreview.value = URL.createObjectURL(file);
  } else if (formPostulante.value?.foto_url) {
    fotoPreview.value = formPostulante.value.foto_url;
  } else {
    fotoPreview.value = null;
  }
}

/* =========================
   Subir solo la foto (endpoint dedicado)
========================= */
const uploadSoloFoto = async () => {
  if (!formPostulante.value.id) {
    toast.add({ severity: 'warn', summary: 'Guarda primero', detail: 'Debes crear/guardar el registro antes de actualizar la imagen.', life: 3500 });
    return;
  }
  if (!fotoFile.value) {
    toast.add({ severity: 'warn', summary: 'Sin archivo', detail: 'Selecciona una imagen para subir.', life: 2500 });
    return;
  }
  try {
    isUploadingFoto.value = true;
    const fd = new FormData();
    fd.append('foto', fotoFile.value);

    const { data } = await apiClient.post(`/admin/postulantes/${formPostulante.value.id}/foto`, fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });

    if (data?.foto_url) {
      resetFotoPreview();
      fotoPreview.value = data.foto_url;
      formPostulante.value.foto_url = data.foto_url;
    }

    if (selectedProceso.value?.id) {
      await store.fetchDetallesProceso(selectedProceso.value.id);
    }

    fotoFile.value = null;
    toast.add({ severity: 'success', summary: 'Imagen actualizada', life: 2500 });
  } catch (e) {
    const msg =
      e?.response?.data?.message ||
      (e?.response?.data?.errors ? Object.values(e.response.data.errors).flat().join(' ') : null) ||
      'No se pudo actualizar la imagen.';
    toast.add({ severity: 'error', summary: 'Error', detail: msg, life: 4000 });
  } finally {
    isUploadingFoto.value = false;
  }
};

/* =========================
   Guardado Proceso/Postulante (CRUD principal)
========================= */
const handleSaveProceso = async () => {
  const success = await store.saveProceso(formProceso.value);
  if (success) showProcesoModal.value = false;
};

const handleSavePostulante = async () => {
  if (!selectedProceso.value) {
    toast.add({ severity: 'warn', summary: 'Seleccione un POA', detail: 'Debes seleccionar un POA o periodo para asociar el registro.', life: 3000 });
    return;
  }
  if (!formPostulante.value.nombre_completo?.trim()) {
    toast.add({ severity: 'warn', summary: 'Falta nombre', detail: 'El campo nombre es obligatorio.', life: 3000 });
    return;
  }
  if (!formPostulante.value.grupo_ocupacional) {
    toast.add({ severity: 'warn', summary: 'Falta grupo', detail: 'Selecciona el grupo ocupacional.', life: 3000 });
    return;
  }

  try {
    const fd = new FormData();

    if (formPostulante.value.id) {
      fd.append('_method', 'PUT');
    }

    fd.append('proceso_id', String(selectedProceso.value.id));
    fd.append('nombre_completo', formPostulante.value.nombre_completo ?? '');
    if (formPostulante.value.cargo != null) fd.append('cargo', formPostulante.value.cargo);
    if (formPostulante.value.email != null) fd.append('email', formPostulante.value.email);
    if (formPostulante.value.telefono != null) fd.append('telefono', formPostulante.value.telefono);
    fd.append('grupo_ocupacional', formPostulante.value.grupo_ocupacional ?? '');
    if (Array.isArray(formPostulante.value.valores)) {
      fd.append('valores', JSON.stringify(formPostulante.value.valores));
    }
    if (fotoFile.value) {
      fd.append('foto', fotoFile.value);
    }

    if (formPostulante.value.id) {
      await apiClient.post(`/admin/postulantes/${formPostulante.value.id}`, fd);
      toast.add({ severity: 'success', summary: 'Registro actualizado', life: 2500 });
    } else {
      await apiClient.post('/admin/postulantes', fd);
      toast.add({ severity: 'success', summary: 'Registro creado', life: 2500 });
    }

    showPostulanteModal.value = false;
    await store.fetchDetallesProceso(selectedProceso.value.id);
  } catch (error) {
    const message = error?.response?.data?.errors
      ? Object.values(error.response.data.errors).flat().join(' ')
      : 'No se pudo guardar el registro.';
    toast.add({ severity: 'error', summary: 'Error', detail: message, life: 4000 });
  }
};

const handleDeletePostulante = (id) => {
  confirm.require({
    message: '¿Estás seguro de que quieres eliminar este registro del POA?',
    header: 'Confirmación de Eliminación',
    icon: 'pi pi-exclamation-triangle',
    acceptClass: 'p-button-danger',
    acceptLabel: 'Sí, eliminar',
    rejectLabel: 'Cancelar',
    accept: async () => {
      try {
        await apiClient.delete(`/admin/postulantes/${id}`);
        toast.add({ severity: 'warn', summary: 'Eliminado', detail: 'Registro eliminado.', life: 2500 });
        if (selectedProceso.value?.id) {
          await store.fetchDetallesProceso(selectedProceso.value.id);
        }
      } catch (error) {
        toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo eliminar el registro.', life: 3000 });
      }
    },
  });
};

/* =========================
   Participación / Avance POA
========================= */
const participacion = ref({
  total_votantes: 0,
  votos_emitidos: 0,
  pendientes: 0,
  porcentaje: 0,
  por_grupo: [],
});
const isLoadingParticipacion = ref(false);

async function fetchParticipacion(procesoId) {
  if (!procesoId) return;
  isLoadingParticipacion.value = true;
  try {
    const { data } = await apiClient.get('/admin/votos/estadisticas', {
      params: { proceso_id: procesoId },
    });
    participacion.value = {
      total_votantes: Number(data.total_votantes ?? 0),
      votos_emitidos: Number(data.votos_emitidos ?? 0),
      pendientes: Number(data.pendientes ?? 0),
      porcentaje: Number(data.porcentaje ?? 0),
      por_grupo: Array.isArray(data.por_grupo) ? data.por_grupo : [],
    };
  } catch (e) {
    participacion.value = { total_votantes: 0, votos_emitidos: 0, pendientes: 0, porcentaje: 0, por_grupo: [] };
  } finally {
    isLoadingParticipacion.value = false;
  }
}

const participacionChartData = computed(() => {
  const em = participacion.value.votos_emitidos;
  const pen = Math.max(participacion.value.total_votantes - em, 0);
  return {
    labels: ['Ejecutado', 'Pendiente'],
    datasets: [
      {
        data: [em, pen],
        backgroundColor: ['#10B981', '#CBD5E1'],
        hoverBackgroundColor: ['#34D399', '#94A3B8'],
        borderWidth: 0,
      },
    ],
  };
});

const chartOptions = ref({
  plugins: {
    legend: {
      position: 'bottom',
      labels: { usePointStyle: true, color: '#333' },
    },
  },
  elements: { arc: { borderWidth: 0 } },
  cutout: '65%',
});

/* =========================
   Utils
========================= */
const scrollToSection = (id) => {
  const el = document.getElementById(id);
  if (el) {
    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
};

const procesosAbiertos = computed(() =>
  procesos.value.filter((p) => p.estado === 'Abierto').length
);

/* =========================
   Lifecycle
========================= */
onMounted(() => {
  fetchProcesos();
});

watch(selectedProceso, (p) => {
  if (p?.id) fetchParticipacion(p.id);
});

onBeforeUnmount(() => {
  resetFotoPreview();
});
</script>

<template>
  <!-- Tema claro / blanco -->
  <div class="min-h-screen flex bg-gray-100 text-gray-800">
    <!-- SIDEBAR -->
    <aside
      class="hidden lg:flex lg:flex-col w-72 bg-white border-r border-gray-200 shadow-sm"
    >
      <div class="px-6 py-5 border-b border-gray-200 flex items-center gap-3">
        <div
          class="w-10 h-10 rounded-xl bg-blue-100 border border-blue-200 flex items-center justify-center"
        >
          <i class="pi pi-sitemap text-blue-600 text-xl" />
        </div>
        <div>
          <p class="text-xs uppercase tracking-[0.2em] text-gray-500">Sistema POA</p>
          <p class="font-semibold text-gray-900">Panel de Gestión POA</p>
        </div>
      </div>

      <nav class="flex-1 overflow-y-auto px-4 py-4 space-y-2">
        <p class="text-[11px] uppercase tracking-[0.18em] text-gray-500 px-2 mb-1">
          Navegación
        </p>

        <button class="nav-item" @click="scrollToSection('resumen')">
          <i class="pi pi-home mr-3" />
          Resumen general
        </button>

        <button class="nav-item" @click="scrollToSection('procesos')">
          <i class="pi pi-calendar mr-3" />
          POA / Periodos
        </button>

        <button class="nav-item" @click="scrollToSection('participacion')">
          <i class="pi pi-chart-pie mr-3" />
          Avance del POA
        </button>

        <button class="nav-item" @click="scrollToSection('postulantes')">
          <i class="pi pi-list mr-3" />
          Registros del POA
        </button>

        <div class="mt-6 px-2 py-3 rounded-xl bg-blue-50 border border-blue-200">
          <p class="text-xs text-blue-700 font-semibold mb-1">
            POA seleccionado
          </p>
          <p class="text-sm text-gray-900 font-medium truncate">
            {{ selectedProceso ? `Año ${selectedProceso.ano}` : 'Ninguno seleccionado' }}
          </p>
          <p class="text-[11px] text-gray-500 mt-1">
            Selecciona un periodo POA para ver su ejecución.
          </p>
        </div>
      </nav>

      <div class="px-4 py-4 border-t border-gray-200">
        <div class="flex items-center gap-3">
          <div class="w-9 h-9 rounded-full bg-gray-200 flex items-center justify-center">
            <i class="pi pi-user text-gray-700" />
          </div>
          <div class="flex-1">
            <p class="text-xs text-gray-500 uppercase tracking-[0.14em]">
              Usuario
            </p>
            <p class="text-sm font-semibold text-gray-900 truncate">
              Admin Cultura
            </p>
          </div>
          <Button
            icon="pi pi-sign-out"
            class="p-button-text p-button-rounded p-button-sm text-gray-500 hover:text-red-500"
            v-tooltip.left="'Cerrar sesión'"
          />
        </div>
      </div>
    </aside>

    <!-- MAIN -->
    <div class="flex-1 flex flex-col min-w-0">
      <!-- TOPBAR -->
      <header
        class="h-16 border-b border-gray-200 px-4 lg:px-8 flex items-center justify-between bg-white shadow-sm"
      >
        <div class="flex items-center gap-3">
          <button
            class="inline-flex lg:hidden items-center justify-center w-9 h-9 rounded-full border border-gray-300 bg-white"
            @click="scrollToSection('resumen')"
          >
            <i class="pi pi-bars text-gray-700 text-sm" />
          </button>
          <div>
            <p class="text-xs uppercase tracking-[0.18em] text-gray-500">
              Ministerio de Cultura
            </p>
            <h1 class="text-lg font-semibold text-gray-900">
              Panel de Gestión del POA Institucional
            </h1>
          </div>
        </div>

        <div class="hidden md:flex items-center gap-4">
          <div class="text-right">
            <p class="text-[11px] text-gray-500 uppercase tracking-[0.16em]">Estado</p>
            <p class="text-sm text-emerald-600 font-medium flex items-center gap-1">
              <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse" />
              En línea
            </p>
          </div>
        </div>
      </header>

      <!-- CONTENT -->
      <main class="flex-1 overflow-y-auto px-4 lg:px-8 py-6 space-y-8">
        <!-- RESUMEN -->
        <section id="resumen" class="space-y-4">
          <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
              <p class="text-xs uppercase tracking-[0.18em] text-gray-500">
                Resumen ejecutivo
              </p>
              <h2 class="text-xl md:text-2xl font-semibold text-gray-900">
                Visión general del Plan Operativo Anual
              </h2>
              <p class="text-sm text-gray-600 mt-1 max-w-xl">
                Visualiza los periodos POA, su avance y los registros asociados (actividades,
                responsables, etc.) en tiempo real.
              </p>
            </div>

            <div
              class="flex items-center gap-3 px-4 py-3 rounded-2xl border border-green-300 bg-green-50"
            >
              <div
                class="w-9 h-9 rounded-full bg-green-100 border border-green-300 flex items-center justify-center"
              >
                <i class="pi pi-bell text-green-700" />
              </div>
              <div class="text-xs">
                <p class="text-green-700 font-semibold">
                  {{ procesosAbiertos }} periodo(s) POA abierto(s)
                </p>
                <p class="text-gray-600">
                  Revisa metas, actividades y ejecución.
                </p>
              </div>
            </div>
          </div>

          <!-- KPI CARDS -->
          <div
            class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 md:gap-6 mt-3"
          >
            <!-- Procesos / POA -->
            <div class="kpi-card">
              <div class="kpi-icon kpi-icon-blue">
                <i class="pi pi-calendar" />
              </div>
              <div>
                <p class="kpi-label">Total POA / periodos</p>
                <p class="kpi-value">{{ procesos.length }}</p>
              </div>
            </div>

            <!-- Procesos abiertos -->
            <div class="kpi-card">
              <div class="kpi-icon kpi-icon-emerald">
                <i class="pi pi-play" />
              </div>
              <div>
                <p class="kpi-label">POA activos</p>
                <p class="kpi-value">{{ procesosAbiertos }}</p>
              </div>
            </div>

            <!-- Registros (usando postulantes como entidad genérica del POA) -->
            <div class="kpi-card">
              <div class="kpi-icon kpi-icon-violet">
                <i class="pi pi-database" />
              </div>
              <div>
                <p class="kpi-label">Registros del POA</p>
                <p class="kpi-value">{{ postulantes.length }}</p>
              </div>
            </div>

            <!-- Avance global -->
            <div class="kpi-card">
              <div class="kpi-icon kpi-icon-amber">
                <i class="pi pi-chart-line" />
              </div>
              <div>
                <p class="kpi-label">Avance global estimado</p>
                <p class="kpi-value">
                  {{ participacion.porcentaje }}<span class="text-base">%</span>
                </p>
              </div>
            </div>
          </div>
        </section>

        <!-- BLOQUE CENTRAL: POA + AVANCE -->
        <section
          id="procesos"
          class="grid grid-cols-1 xl:grid-cols-[minmax(0,0.85fr)_minmax(0,1.15fr)] gap-6 mt-4"
        >
          <!-- Lista de POA / procesos -->
          <Card
            class="bg-white border border-gray-200 rounded-2xl shadow-sm"
          >
            <template #title>
              <div class="flex justify-between items-center">
                <div class="flex items-center gap-2">
                  <div
                    class="w-8 h-8 rounded-xl bg-blue-100 border border-blue-200 flex items-center justify-center"
                  >
                    <i class="pi pi-calendar text-blue-600 text-sm" />
                  </div>
                  <div>
                    <h3 class="text-sm font-semibold text-gray-900">
                      Periodos del Plan Operativo Anual
                    </h3>
                    <p class="text-xs text-gray-500">
                      Crea, edita y selecciona el periodo POA activo.
                    </p>
                  </div>
                </div>
                <Button
                  icon="pi pi-plus"
                  class="p-button-rounded p-button-sm bg-blue-600 border-0 hover:bg-blue-500"
                  @click="openProcesoModal()"
                  v-tooltip.left="'Crear nuevo periodo POA'"
                />
              </div>
            </template>

            <template #content>
              <div v-if="isLoading.procesos" class="flex flex-col items-center py-8 space-y-3">
                <ProgressSpinner style="width: 40px; height: 40px" />
                <p class="text-gray-500 text-sm">Cargando periodos POA...</p>
              </div>

              <div v-else class="space-y-3">
                <div
                  v-for="proceso in procesos"
                  :key="proceso.id"
                  @click="selectProceso(proceso)"
                  class="rounded-xl border transition-all duration-200 cursor-pointer group px-4 py-3 bg-white"
                  :class="selectedProceso?.id === proceso.id
                    ? 'border-blue-400 bg-blue-50 shadow-sm'
                    : 'border-gray-200 hover:border-gray-300 hover:bg-gray-50'"
                >
                  <div class="flex justify-between items-start">
                    <div class="flex-1">
                      <div class="flex items-center gap-2">
                        <p class="font-semibold text-gray-900">
                          POA {{ proceso.ano }}
                        </p>
                        <span
                          class="text-[10px] px-2 py-0.5 rounded-full border border-gray-300 text-gray-600 uppercase tracking-[0.18em]"
                        >
                          ID {{ proceso.id }}
                        </span>
                      </div>
                      <p class="text-xs text-gray-500 mt-0.5">
                        {{ proceso.desde }} — {{ proceso.hasta }}
                      </p>
                    </div>
                    <Tag
                      :value="proceso.estado"
                      :severity="({ Nuevo:'info', Abierto:'success', Cerrado:'warning', Concluido:'primary', Cancelado:'danger' }[proceso.estado]) || 'secondary'"
                      rounded
                      class="text-[10px]"
                    />
                  </div>
                  <div class="mt-2 flex justify-end">
                    <Button
                      icon="pi pi-pencil"
                      class="p-button-text p-button-sm text-gray-500 hover:text-blue-600"
                      @click.stop="openProcesoModal(proceso)"
                      v-tooltip.top="'Editar periodo POA'"
                    />
                  </div>
                </div>

                <div
                  v-if="!procesos?.length"
                  class="border border-dashed border-gray-300 rounded-xl py-8 text-center"
                >
                  <i class="pi pi-inbox text-3xl text-gray-400 mb-2" />
                  <p class="text-gray-600 text-sm">
                    No hay periodos POA registrados aún.
                  </p>
                  <p class="text-xs text-gray-500">
                    Crea el primero para iniciar la planificación.
                  </p>
                </div>
              </div>
            </template>
          </Card>

          <!-- AVANCE / PARTICIPACIÓN -->
          <section id="participacion" class="space-y-3">
            <Card
              class="bg-white border border-gray-200 rounded-2xl shadow-sm"
            >
              <template #title>
                <div class="flex items-center justify-between">
                  <div class="flex items-center gap-3">
                    <div
                      class="w-9 h-9 rounded-xl bg-green-100 border border-green-300 flex items-center justify-center"
                    >
                      <i class="pi pi-chart-pie text-green-700" />
                    </div>
                    <div>
                      <h3 class="text-sm font-semibold text-gray-900">
                        Avance del POA
                      </h3>
                      <p class="text-xs text-gray-500">
                        Seguimiento del periodo
                        <span v-if="selectedProceso"> {{ selectedProceso.ano }}</span>.
                      </p>
                    </div>
                  </div>
                  <div
                    class="flex items-center gap-2 px-3 py-1 rounded-full bg-green-50 border border-green-300"
                  >
                    <span class="w-2 h-2 rounded-full bg-green-500 animate-pulse" />
                    <span class="text-[11px] text-green-700 font-medium">Monitoreo activo</span>
                  </div>
                </div>
              </template>

              <template #content>
                <div v-if="isLoadingParticipacion" class="flex items-center justify-center py-10">
                  <ProgressSpinner />
                </div>

                <div v-else class="grid grid-cols-1 lg:grid-cols-2 gap-8 items-center">
                  <div class="flex justify-center">
                    <div class="relative">
                      <Chart
                        type="doughnut"
                        :data="participacionChartData"
                        :options="chartOptions"
                        class="w-72 h-72 md:w-80 md:h-80"
                      />
                      <div
                        class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none"
                      >
                        <div class="text-4xl font-extrabold text-green-600">
                          {{ participacion.porcentaje }}%
                        </div>
                        <div class="text-xs uppercase tracking-[0.18em] text-gray-500">
                          avance
                        </div>
                      </div>
                    </div>
                  </div>

                  <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                      <div class="stat-card">
                        <p class="stat-label">Metas definidas</p>
                        <p class="stat-value">{{ participacion.total_votantes }}</p>
                      </div>
                      <div class="stat-card">
                        <p class="stat-label">Metas cumplidas</p>
                        <p class="stat-value">{{ participacion.votos_emitidos }}</p>
                      </div>
                      <div class="stat-card">
                        <p class="stat-label">Metas pendientes</p>
                        <p class="stat-value">{{ participacion.pendientes }}</p>
                      </div>
                      <div class="stat-card">
                        <p class="stat-label">Avance global</p>
                        <p class="stat-value">
                          {{ participacion.porcentaje }}%
                        </p>
                      </div>
                    </div>

                    <div class="border border-green-200 rounded-xl p-3 bg-green-50">
                      <p class="text-[11px] uppercase tracking-[0.16em] text-green-700 mb-1">
                        Sugerencia
                      </p>
                      <p class="text-xs text-gray-700 leading-relaxed">
                        Si el avance del POA queda por debajo del objetivo institucional,
                        considera ajustar cronogramas, responsables o recursos para mejorar la ejecución.
                      </p>
                    </div>
                  </div>
                </div>
              </template>
            </Card>
          </section>
        </section>

        <!-- REGISTROS DEL POA (antes “postulantes”) -->
        <section id="postulantes" class="space-y-4">
          <div class="flex items-center justify-between gap-4">
            <div>
              <p class="text-xs uppercase tracking-[0.18em] text-gray-500">
                Detalle del POA
              </p>
              <h2 class="text-lg md:text-xl font-semibold text-gray-900">
                Registros asociados al periodo POA seleccionado
              </h2>
              <p class="text-sm text-gray-600 max-w-xl">
                Usa estos registros para representar actividades, responsables, unidades ejecutoras u otros elementos del POA.
              </p>
            </div>
            <Button
              icon="pi pi-plus"
              label="Agregar registro"
              class="p-button-sm bg-blue-600 border-0 hover:bg-blue-500"
              @click="openPostulanteModal()"
            />
          </div>

          <Card class="bg-white border border-gray-200 rounded-2xl shadow-sm">
            <template #content>
              <DataTable
                :value="postulantes"
                class="p-datatable-sm text-sm"
                responsiveLayout="scroll"
                stripedRows
                :paginator="postulantes.length > 6"
                :rows="6"
              >
                <Column header="Imagen" style="width: 90px">
                  <template #body="slotProps">
                    <div class="flex items-center justify-center">
                      <img
                        :src="slotProps.data.foto_url || '/img/avatar-placeholder.png'"
                        alt="Imagen"
                        class="w-11 h-11 object-cover rounded-lg border border-gray-300 bg-gray-100"
                      />
                    </div>
                  </template>
                </Column>

                <Column field="nombre_completo" header="Nombre / Actividad">
                  <template #body="slotProps">
                    <div class="flex flex-col">
                      <span class="font-medium text-gray-900">
                        {{ slotProps.data.nombre_completo }}
                      </span>
                      <span class="text-[11px] text-gray-500">
                        {{ slotProps.data.cargo || 'Sin detalle adicional' }}
                      </span>
                    </div>
                  </template>
                </Column>

                <Column field="grupo_ocupacional" header="Grupo" style="width: 120px">
                  <template #body="slotProps">
                    <Tag
                      :value="`Grupo ${slotProps.data.grupo_ocupacional}`"
                      severity="info"
                      class="text-[11px]"
                    />
                  </template>
                </Column>

                <Column field="valores" header="Etiquetas / Valores">
                  <template #body="slotProps">
                    <div class="flex flex-wrap gap-1">
                      <Tag
                        v-for="valor in (slotProps.data.valores || [])"
                        :key="valor"
                        :value="valor"
                        severity="secondary"
                        rounded
                        class="text-[10px]"
                      />
                      <span
                        v-if="!slotProps.data.valores?.length"
                        class="text-gray-400 text-xs"
                      >
                        —
                      </span>
                    </div>
                  </template>
                </Column>

                <Column header="Acciones" style="width: 210px">
                  <template #body="slotProps">
                    <div class="flex gap-2 justify-end">
                      <Button
                        icon="pi pi-pencil"
                        class="p-button-text p-button-sm text-gray-600 hover:text-blue-600"
                        v-tooltip="'Editar'"
                        @click="openPostulanteModal(slotProps.data)"
                      />
                      <Button
                        icon="pi pi-camera"
                        class="p-button-text p-button-sm text-gray-600 hover:text-emerald-600"
                        v-tooltip="'Actualizar imagen'"
                        @click="() => { openPostulanteModal(slotProps.data); }"
                      />
                      <Button
                        icon="pi pi-trash"
                        class="p-button-text p-button-sm text-red-500 hover:bg-red-50"
                        v-tooltip="'Eliminar'"
                        @click="handleDeletePostulante(slotProps.data.id)"
                      />
                    </div>
                  </template>
                </Column>

                <template #empty>
                  <div class="text-center py-10">
                    <i class="pi pi-folder-open text-4xl text-gray-300 mb-3" />
                    <p class="text-gray-600 text-sm">
                      No hay registros asociados al periodo POA seleccionado.
                    </p>
                    <p class="text-xs text-gray-500">
                      Agrega el primero para comenzar el seguimiento detallado.
                    </p>
                  </div>
                </template>
              </DataTable>
            </template>
          </Card>
        </section>
      </main>
    </div>

    <!-- MODAL PROCESO / POA -->
    <Dialog
      v-model:visible="showProcesoModal"
      :header="formProceso.id ? 'Editar periodo POA' : 'Nuevo periodo POA'"
      :modal="true"
      class="w-full max-w-md mx-4"
    >
      <div class="space-y-4 p-2">
        <div>
          <label for="ano" class="block text-sm font-medium text-gray-800 mb-2"
            >Año del periodo</label
          >
          <InputText
            id="ano"
            v-model.number="formProceso.ano"
            type="number"
            class="w-full"
          />
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label for="desde" class="block text-sm font-medium text-gray-800 mb-2"
              >Fecha de inicio</label
            >
            <Calendar
              id="desde"
              v-model="formProceso.desde"
              dateFormat="yy-mm-dd"
              class="w-full"
            />
          </div>
          <div>
            <label for="hasta" class="block text-sm font-medium text-gray-800 mb-2"
              >Fecha de cierre</label
            >
            <Calendar
              id="hasta"
              v-model="formProceso.hasta"
              dateFormat="yy-mm-dd"
              class="w-full"
            />
          </div>
        </div>
        <div>
          <label for="estado" class="block text-sm font-medium text-gray-800 mb-2"
            >Estado</label
          >
          <Dropdown
            id="estado"
            v-model="formProceso.estado"
            :options="['Cerrado', 'Abierto']"
            class="w-full"
          />
        </div>
      </div>
      <template #footer>
        <Button
          label="Cancelar"
          icon="pi pi-times"
          class="p-button-text"
          @click="showProcesoModal = false"
        />
        <Button
          label="Guardar"
          icon="pi pi-check"
          class="p-button-primary"
          @click="handleSaveProceso"
        />
      </template>
    </Dialog>

    <!-- MODAL REGISTRO POA (antes Postulante) -->
    <Dialog
      v-model:visible="showPostulanteModal"
      :header="formPostulante.id ? 'Editar registro del POA' : 'Nuevo registro del POA'"
      :modal="true"
      class="w-full max-w-2xl mx-4"
    >
      <div class="space-y-4 p-2">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <!-- Columna imagen -->
          <div class="md:col-span-1">
            <div class="flex flex-col items-center">
              <div
                class="w-32 h-32 rounded-lg border border-gray-300 overflow-hidden bg-gray-100 mb-3"
              >
                <img
                  v-if="fotoPreview"
                  :src="fotoPreview"
                  alt="Previsualización"
                  class="w-full h-full object-cover"
                />
                <div
                  v-else
                  class="w-full h-full flex items-center justify-center text-gray-400"
                >
                  <i class="pi pi-image text-3xl" />
                </div>
              </div>
              <label
                class="p-button p-button-outlined p-button-sm cursor-pointer !border-gray-400 !text-gray-700"
              >
                <i class="pi pi-upload mr-2" />
                <span>Seleccionar imagen</span>
                <input
                  type="file"
                  accept="image/png,image/jpeg,image/webp"
                  class="hidden"
                  @change="onFotoChange"
                />
              </label>
              <p class="text-xs text-gray-500 mt-2">JPG/PNG/WebP máx. 2MB</p>

              <Button
                icon="pi pi-cloud-upload"
                label="Actualizar imagen"
                class="mt-3 p-button-sm bg-emerald-600 border-0 hover:bg-emerald-500"
                :loading="isUploadingFoto"
                :disabled="!formPostulante.id || !fotoFile || isUploadingFoto"
                @click="uploadSoloFoto"
              />
            </div>
          </div>

          <!-- Columna formulario -->
          <div class="md:col-span-2 space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div class="md:col-span-2">
                <label
                  for="nombre"
                  class="block text-sm font-medium text-gray-800 mb-2"
                  >Nombre / Actividad</label
                >
                <InputText
                  id="nombre"
                  v-model="formPostulante.nombre_completo"
                  class="w-full"
                />
              </div>
              <div>
                <label
                  for="grupo"
                  class="block text-sm font-medium text-gray-800 mb-2"
                  >Grupo</label
                >
                <Dropdown
                  id="grupo"
                  v-model="formPostulante.grupo_ocupacional"
                  :options="grupoOcupacionalOptions"
                  class="w-full"
                />
              </div>
            </div>

            <div>
              <label
                for="cargo"
                class="block text-sm font-medium text-gray-800 mb-2"
                >Descripción / Detalle</label
              >
              <InputText id="cargo" v-model="formPostulante.cargo" class="w-full" />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label
                  for="email"
                  class="block text-sm font-medium text-gray-800 mb-2"
                  >Correo / contacto (opcional)</label
                >
                <InputText
                  id="email"
                  v-model="formPostulante.email"
                  type="email"
                  class="w-full"
                />
              </div>
              <div>
                <label
                  for="telefono"
                  class="block text-sm font-medium text-gray-800 mb-2"
                  >Teléfono (opcional)</label
                >
                <InputText
                  id="telefono"
                  v-model="formPostulante.telefono"
                  class="w-full"
                />
              </div>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-800 mb-3"
                >Etiquetas / Valores asociados</label
              >
              <div
                class="grid grid-cols-1 md:grid-cols-2 gap-3 max-h-48 overflow-y-auto pr-1"
              >
                <div
                  v-for="valor in valoresOptions"
                  :key="valor"
                  class="flex items-center gap-2"
                >
                  <Checkbox
                    v-model="formPostulante.valores"
                    :inputId="valor"
                    name="valor"
                    :value="valor"
                  />
                  <label :for="valor" class="text-xs text-gray-800">
                    {{ valor }}
                  </label>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <template #footer>
        <Button
          label="Cancelar"
          icon="pi pi-times"
          class="p-button-text"
          @click="showPostulanteModal = false"
        />
        <Button
          label="Guardar"
          icon="pi pi-check"
          class="p-button-primary"
          @click="handleSavePostulante"
        />
      </template>
    </Dialog>
  </div>
</template>

<style scoped>
.nav-item {
  @apply w-full flex items-center px-3 py-2.5 rounded-xl text-sm
    text-gray-700 hover:bg-gray-100 hover:text-gray-900 transition-colors;
}

.kpi-card {
  @apply flex items-center justify-between gap-3 px-4 py-4 rounded-2xl
    bg-white border border-gray-200 shadow-sm;
}

.kpi-icon {
  @apply w-10 h-10 rounded-xl flex items-center justify-center border;
}
.kpi-icon-blue {
  @apply bg-blue-50 border-blue-200 text-blue-600;
}
.kpi-icon-emerald {
  @apply bg-emerald-50 border-emerald-200 text-emerald-700;
}
.kpi-icon-violet {
  @apply bg-violet-50 border-violet-200 text-violet-700;
}
.kpi-icon-amber {
  @apply bg-amber-50 border-amber-200 text-amber-700;
}

.kpi-label {
  @apply text-xs text-gray-500 uppercase tracking-[0.16em];
}
.kpi-value {
  @apply text-2xl font-semibold text-gray-900 mt-1;
}

.stat-card {
  @apply rounded-xl border border-gray-200 bg-white px-3 py-3;
}
.stat-label {
  @apply text-xs text-gray-500;
}
.stat-value {
  @apply text-xl font-semibold text-gray-900 mt-1;
}
</style>
