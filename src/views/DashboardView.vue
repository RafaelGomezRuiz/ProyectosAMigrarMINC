<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useToast } from 'primevue/usetoast'
import apiClient from '../api/axios'
import apiSgrh from "../api/apiSgrhService";

// PrimeVue
import Button from 'primevue/button'
import Card from 'primevue/card'
import DataTable from 'primevue/datatable'
import Column from 'primevue/column'
import ProgressSpinner from 'primevue/progressspinner'
import Chart from 'primevue/chart'
import Tag from 'primevue/tag'
import Dropdown from 'primevue/dropdown'

const toast = useToast()

/* =========================
   Filtros
========================= */
const currentYear = new Date().getFullYear()
const selectedYear = ref(currentYear)

const yearOptions = computed(() => {
  const years = []
  for (let y = currentYear + 1; y >= currentYear - 5; y--) {
    years.push(y)
  }
  return years
})

/* =========================
   Estado: overview
========================= */
const overview = ref(null)
const loadingOverview = ref(false)

const fetchOverview = async () => {
  loadingOverview.value = true
  try {
    const { data } = await apiClient.get('/admin/dashboard/overview', {
      params: { year: selectedYear.value },
    })
    overview.value = data
  } catch (e) {
    console.error('Error overview', e)
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'No se pudo cargar el resumen del POA.',
      life: 4000,
    })
    overview.value = null
  } finally {
    loadingOverview.value = false
  }
}

const kpis = computed(() => {
  const totals = overview.value?.totals || {}
  return {
    strategic_axes: totals.strategic_axes ?? 0,
    strategic_objectives: totals.strategic_objectives ?? 0,
    poas: totals.poas ?? 0,
    products: totals.products ?? 0,
    activities: totals.activities ?? 0,
    indicators: totals.indicators ?? 0,
    progress_reports: totals.progress_reports ?? 0,
    evidences: totals.evidences ?? 0,
  }
})

const globalAdvance = computed(
  () => overview.value?.metrics?.global_physical_advance_avg ?? 0
)

/* =========================
   Estado: progress by axis
========================= */
const axesProgress = ref([])
const loadingAxesProgress = ref(false)

const fetchAxesProgress = async () => {
  loadingAxesProgress.value = true
  try {
    const { data } = await apiClient.get('/admin/dashboard/progress-by-axis', {
      params: { year: selectedYear.value },
    })
    axesProgress.value = data.data || []
  } catch (e) {
    console.error('Error progress-by-axis', e)
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'No se pudo cargar el avance por eje estratégico.',
      life: 4000,
    })
    axesProgress.value = []
  } finally {
    loadingAxesProgress.value = false
  }
}

/* =========================
   Estado: monthly progress
========================= */
const monthlyProgress = ref([])
const loadingMonthly = ref(false)

const fetchMonthlyProgress = async () => {
  loadingMonthly.value = true
  try {
    const { data } = await apiClient.get('/admin/dashboard/monthly-progress', {
      params: { year: selectedYear.value },
    })
    monthlyProgress.value = data.data || []
  } catch (e) {
    console.error('Error monthly-progress', e)
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'No se pudo cargar el avance mensual.',
      life: 4000,
    })
    monthlyProgress.value = []
  } finally {
    loadingMonthly.value = false
  }
}

const monthlyChartData = computed(() => {
  const labels = monthlyProgress.value.map((row) => row.month)
  const reports = monthlyProgress.value.map((row) => row.reports_count)
  const avgAdvances = monthlyProgress.value.map(
    (row) => row.physical_advance_avg
  )

  return {
    labels,
    datasets: [
      {
        type: 'bar',
        label: 'Reportes',
        data: reports,
        borderWidth: 1,
      },
      {
        type: 'line',
        label: 'Avance físico promedio (%)',
        data: avgAdvances,
        borderWidth: 2,
        tension: 0.3,
      },
    ],
  }
})

const monthlyChartOptions = ref({
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: {
      position: 'bottom',
    },
  },
  scales: {
    y: {
      beginAtZero: true,
      suggestedMax: 100,
    },
  },
})

/* =========================
   Estado: delayed activities
========================= */
const delayedActivities = ref([])
const loadingDelayed = ref(false)

const fetchDelayedActivities = async () => {
  loadingDelayed.value = true
  try {
    const { data } = await apiClient.get('/admin/dashboard/delayed-activities', {
      params: {
        year: selectedYear.value,
        min_gap: 10,
      },
    })
    delayedActivities.value = data.data || []
  } catch (e) {
    console.error('Error delayed-activities', e)
    toast.add({
      severity: 'error',
      summary: 'Error',
      detail: 'No se pudo cargar las actividades atrasadas.',
      life: 4000,
    })
    delayedActivities.value = []
  } finally {
    loadingDelayed.value = false
  }
}

/* =========================
   Gráfico doughnut avance global
========================= */
const globalAdvanceChartData = computed(() => {
  const done = Number(globalAdvance.value || 0)
  const remaining = Math.max(100 - done, 0)

  return {
    labels: ['Ejecutado', 'Pendiente'],
    datasets: [
      {
        data: [done, remaining],
        backgroundColor: ['#10B981', '#CBD5E1'],
        hoverBackgroundColor: ['#34D399', '#94A3B8'],
        borderWidth: 0,
      },
    ],
  }
})

const doughnutOptions = ref({
  plugins: {
    legend: {
      position: 'bottom',
      labels: { usePointStyle: true, color: '#333' },
    },
  },
  elements: { arc: { borderWidth: 0 } },
  cutout: '65%',
})

/* =========================
   Utils
========================= */
const scrollToSection = (id) => {
  const el = document.getElementById(id)
  if (el) {
    el.scrollIntoView({ behavior: 'smooth', block: 'start' })
  }
}
(async () => {
  try {
    const departments = await apiSgrh.getDepartments();
    console.log("Valores de los departamentosss ", departments.data);

    const department = await apiSgrh.getDepartmentById(1);
    console.log(department);
  } catch (err) {
    console.error('Error fetching departments:', err);
  }
})();

/* =========================
   Lifecycle
========================= */
const fetchAll = () => {
  fetchOverview()
  fetchAxesProgress()
  fetchMonthlyProgress()
  fetchDelayedActivities()
}

onMounted(fetchAll)

watch(selectedYear, () => {
  fetchAll()
})
</script>

<template>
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
          <p class="text-xs uppercase tracking-[0.2em] text-gray-500">
            Sistema POA
          </p>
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

        <button class="nav-item" @click="scrollToSection('avance-global')">
          <i class="pi pi-chart-pie mr-3" />
          Avance global
        </button>

        <button class="nav-item" @click="scrollToSection('por-eje')">
          <i class="pi pi-sitemap mr-3" />
          Avance por eje
        </button>

        <button class="nav-item" @click="scrollToSection('mensual')">
          <i class="pi pi-calendar mr-3" />
          Avance mensual
        </button>

        <button class="nav-item" @click="scrollToSection('atrasadas')">
          <i class="pi pi-exclamation-triangle mr-3" />
          Actividades atrasadas
        </button>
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

        <div class="flex items-center gap-4">
          <div class="text-right">
            <p class="text-[11px] text-gray-500 uppercase tracking-[0.16em]">
              Año de análisis
            </p>
            <Dropdown
              v-model="selectedYear"
              :options="yearOptions"
              class="w-28 text-sm"
            />
          </div>
          <div class="hidden md:flex items-center gap-4">
            <div class="text-right">
              <p class="text-[11px] text-gray-500 uppercase tracking-[0.16em]">
                Estado
              </p>
              <p class="text-sm text-emerald-600 font-medium flex items-center gap-1">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse" />
                En línea
              </p>
            </div>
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
                Visión general del Plan Operativo Anual {{ selectedYear }}
              </h2>
              <p class="text-sm text-gray-600 mt-1 max-w-xl">
                Indicadores agregados de ejes, objetivos, POA, productos, actividades y
                reportes de avance registrados en el sistema.
              </p>
            </div>
          </div>

          <Card class="bg-white border border-gray-200 rounded-2xl shadow-sm">
            <template #content>
              <div v-if="loadingOverview" class="flex flex-col items-center py-8 space-y-3">
                <ProgressSpinner style="width: 40px; height: 40px" />
                <p class="text-gray-500 text-sm">Cargando resumen del POA...</p>
              </div>

              <div
                v-else
                class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 md:gap-6"
              >
                <div class="kpi-card">
                  <div class="kpi-icon kpi-icon-blue">
                    <i class="pi pi-sitemap" />
                  </div>
                  <div>
                    <p class="kpi-label">Ejes estratégicos</p>
                    <p class="kpi-value">{{ kpis.strategic_axes }}</p>
                  </div>
                </div>

                <div class="kpi-card">
                  <div class="kpi-icon kpi-icon-emerald">
                    <i class="pi pi-bullseye" />
                  </div>
                  <div>
                    <p class="kpi-label">Objetivos estratégicos</p>
                    <p class="kpi-value">{{ kpis.strategic_objectives }}</p>
                  </div>
                </div>

                <div class="kpi-card">
                  <div class="kpi-icon kpi-icon-violet">
                    <i class="pi pi-calendar" />
                  </div>
                  <div>
                    <p class="kpi-label">POA registrados</p>
                    <p class="kpi-value">{{ kpis.poas }}</p>
                  </div>
                </div>

                <div class="kpi-card">
                  <div class="kpi-icon kpi-icon-amber">
                    <i class="pi pi-box" />
                  </div>
                  <div>
                    <p class="kpi-label">Productos</p>
                    <p class="kpi-value">{{ kpis.products }}</p>
                  </div>
                </div>

                <div class="kpi-card">
                  <div class="kpi-icon kpi-icon-emerald">
                    <i class="pi pi-list" />
                  </div>
                  <div>
                    <p class="kpi-label">Actividades</p>
                    <p class="kpi-value">{{ kpis.activities }}</p>
                  </div>
                </div>

                <div class="kpi-card">
                  <div class="kpi-icon kpi-icon-blue">
                    <i class="pi pi-chart-line" />
                  </div>
                  <div>
                    <p class="kpi-label">Indicadores</p>
                    <p class="kpi-value">{{ kpis.indicators }}</p>
                  </div>
                </div>

                <div class="kpi-card">
                  <div class="kpi-icon kpi-icon-violet">
                    <i class="pi pi-file" />
                  </div>
                  <div>
                    <p class="kpi-label">Reportes de avance</p>
                    <p class="kpi-value">{{ kpis.progress_reports }}</p>
                  </div>
                </div>

                <div class="kpi-card">
                  <div class="kpi-icon kpi-icon-amber">
                    <i class="pi pi-paperclip" />
                  </div>
                  <div>
                    <p class="kpi-label">Evidencias</p>
                    <p class="kpi-value">{{ kpis.evidences }}</p>
                  </div>
                </div>
              </div>
            </template>
          </Card>
        </section>

        <!-- AVANCE GLOBAL -->
        <section id="avance-global">
          <Card class="bg-white border border-gray-200 rounded-2xl shadow-sm">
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
                      Avance físico global del POA
                    </h3>
                    <p class="text-xs text-gray-500">
                      Promedio de avance físico reportado en las actividades registradas.
                    </p>
                  </div>
                </div>
              </div>
            </template>

            <template #content>
              <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 items-center">
                <div class="flex justify-center">
                  <div class="relative">
                    <Chart
                      type="doughnut"
                      :data="globalAdvanceChartData"
                      :options="doughnutOptions"
                      class="w-72 h-72 md:w-80 md:h-80"
                    />
                    <div
                      class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none"
                    >
                      <div class="text-4xl font-extrabold text-green-600">
                        {{ globalAdvance }}%
                      </div>
                      <div
                        class="text-xs uppercase tracking-[0.18em] text-gray-500"
                      >
                        avance global
                      </div>
                    </div>
                  </div>
                </div>

                <div class="space-y-4">
                  <div class="grid grid-cols-2 gap-3">
                    <div class="stat-card">
                      <p class="stat-label">Avance global</p>
                      <p class="stat-value">
                        {{ globalAdvance }}<span class="text-base">%</span>
                      </p>
                    </div>
                    <div class="stat-card">
                      <p class="stat-label">Brecha restante</p>
                      <p class="stat-value">
                        {{ Math.max(100 - globalAdvance, 0).toFixed(2) }}%
                      </p>
                    </div>
                  </div>

                  <div class="border border-green-200 rounded-xl p-3 bg-green-50">
                    <p
                      class="text-[11px] uppercase tracking-[0.16em] text-green-700 mb-1"
                    >
                      Lectura rápida
                    </p>
                    <p class="text-xs text-gray-700 leading-relaxed">
                      Este indicador resume el nivel de ejecución física reportado en el
                      POA. Si se mantiene por debajo de la meta institucional, es una
                      señal para revisar cronogramas, responsables y asignación de
                      recursos.
                    </p>
                  </div>
                </div>
              </div>
            </template>
          </Card>
        </section>

        <!-- AVANCE POR EJE -->
        <section id="por-eje" class="space-y-4">
          <div class="flex items-center justify-between gap-4">
            <div>
              <p class="text-xs uppercase tracking-[0.18em] text-gray-500">
                Análisis por eje
              </p>
              <h2 class="text-lg md:text-xl font-semibold text-gray-900">
                Avance del POA por eje estratégico
              </h2>
            </div>
          </div>

          <Card class="bg-white border border-gray-200 rounded-2xl shadow-sm">
            <template #content>
              <div v-if="loadingAxesProgress" class="flex justify-center py-8">
                <ProgressSpinner />
              </div>
              <div v-else>
                <DataTable
                  :value="axesProgress"
                  dataKey="axis_id"
                  responsiveLayout="scroll"
                  stripedRows
                  class="p-datatable-sm text-sm"
                >
                  <Column field="axis_name" header="Eje estratégico" />
                  <Column field="poas_count" header="POA" style="width: 80px" />
                  <Column field="products_count" header="Productos" style="width: 100px" />
                  <Column
                    field="activities_count"
                    header="Actividades"
                    style="width: 110px"
                  />
                  <Column
                    field="progress_reports_count"
                    header="Reportes"
                    style="width: 110px"
                  />
                  <Column header="Avance físico promedio">
                    <template #body="slotProps">
                      <Tag
                        :value="`${slotProps.data.physical_advance_avg}%`"
                        severity="success"
                        class="text-[11px]"
                      />
                    </template>
                  </Column>

                  <template #empty>
                    <div class="text-center py-6 text-sm text-gray-500">
                      No hay datos de avance por eje para el año seleccionado.
                    </div>
                  </template>
                </DataTable>
              </div>
            </template>
          </Card>
        </section>

        <!-- AVANCE MENSUAL -->
        <section id="mensual" class="space-y-4">
          <div class="flex items-center justify-between gap-4">
            <div>
              <p class="text-xs uppercase tracking-[0.18em] text-gray-500">
                Tendencia en el tiempo
              </p>
              <h2 class="text-lg md:text-xl font-semibold text-gray-900">
                Reportes y avance físico por mes
              </h2>
            </div>
          </div>

          <Card class="bg-white border border-gray-200 rounded-2xl shadow-sm">
            <template #content>
              <div v-if="loadingMonthly" class="flex justify-center py-8">
                <ProgressSpinner />
              </div>
              <div v-else class="h-80">
                <Chart
                  type="bar"
                  :data="monthlyChartData"
                  :options="monthlyChartOptions"
                />
              </div>
            </template>
          </Card>
        </section>

        <!-- ACTIVIDADES ATRASADAS -->
        <section id="atrasadas" class="space-y-4">
          <div class="flex items-center justify-between gap-4">
            <div>
              <p class="text-xs uppercase tracking-[0.18em] text-gray-500">
                Gestión del riesgo
              </p>
              <h2 class="text-lg md:text-xl font-semibold text-gray-900">
                Actividades vencidas con avance incompleto
              </h2>
            </div>
          </div>

          <Card class="bg-white border border-gray-200 rounded-2xl shadow-sm">
            <template #content>
              <div v-if="loadingDelayed" class="flex justify-center py-8">
                <ProgressSpinner />
              </div>
              <div v-else>
                <DataTable
                  :value="delayedActivities"
                  dataKey="activity_id"
                  responsiveLayout="scroll"
                  stripedRows
                  class="p-datatable-sm text-sm"
                  :paginator="delayedActivities.length > 10"
                  :rows="10"
                >
                  <Column field="activity_name" header="Actividad" />
                  <Column field="product_name" header="Producto" />
                  <Column field="poa_year" header="Año POA" style="width: 90px" />
                  <Column field="responsible_unit" header="Unidad responsable" />
                  <Column field="end_date" header="Fecha fin" style="width: 110px" />
                  <Column
                    field="last_physical_advance"
                    header="Último avance (%)"
                    style="width: 130px"
                  />
                  <Column field="gap_to_100" header="Brecha a 100%" style="width: 130px" />

                  <template #empty>
                    <div class="text-center py-6 text-sm text-gray-500">
                      No se encontraron actividades atrasadas para los filtros aplicados.
                    </div>
                  </template>
                </DataTable>
              </div>
            </template>
          </Card>
        </section>
      </main>
    </div>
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
