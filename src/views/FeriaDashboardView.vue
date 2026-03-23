<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { useFeriaLocationsStore } from '@/stores/feriaLocationsStore'
import { useFeriaDashboardStore } from '@/stores/feriaDashboardStore'

import Card from 'primevue/card'
import Button from 'primevue/button'
import Message from 'primevue/message'
import DataTable from 'primevue/datatable'
import Column from 'primevue/column'
import Tag from 'primevue/tag'

const dashboardStore = useFeriaDashboardStore()
const locationsStore = useFeriaLocationsStore()

const filters = reactive({
  fair_id: null,
  date: new Date().toISOString().slice(0, 10),
  autoRefresh: true,
})

const refreshMs = 15000
let timerId = null

const kpis = computed(() => dashboardStore.overview?.kpis || {})
const bonos = computed(() => dashboardStore.overview?.bonos || {})
const antiFraudSummary = computed(() => dashboardStore.antiFraud?.summary || {})
const hourlyMax = computed(() => Math.max(1, ...dashboardStore.hourly.map(r => Number(r.total || 0))))
const pavilionMax = computed(() => Math.max(1, ...dashboardStore.pavilionFlow.map(r => Number(r.visitors_unique || 0))))

function barWidth(value, max) {
  return `${Math.max(3, Math.round((Number(value || 0) / Math.max(max, 1)) * 100))}%`
}

function resultSeverity(result) {
  if (result === 'ACCEPTED') return 'success'
  if (result === 'DUPLICATE') return 'warn'
  if (result === 'REJECTED' || result === 'INACTIVE_POINT') return 'danger'
  return 'info'
}

async function load() {
  await Promise.allSettled([
    dashboardStore.load({ fair_id: filters.fair_id, date: filters.date }),
    locationsStore.fetchFairs({ active_only: false }),
  ])
}

function startAutoRefresh() {
  stopAutoRefresh()
  if (!filters.autoRefresh) return
  timerId = window.setInterval(() => {
    dashboardStore.load({ fair_id: filters.fair_id, date: filters.date }).catch(() => {})
  }, refreshMs)
}

function stopAutoRefresh() {
  if (timerId) {
    clearInterval(timerId)
    timerId = null
  }
}

onMounted(async () => {
  await load()
  startAutoRefresh()
})

onBeforeUnmount(stopAutoRefresh)
</script>

<template>
  <div class="space-y-4">
    <Card>
      <template #title>Dashboard Dirección</template>
      <template #subtitle>Feria del Libro del Cibao · Vista operativa en vivo</template>
      <template #content>
        <div class="flex flex-col xl:flex-row gap-3 xl:items-center xl:justify-between">
          <div class="flex flex-wrap gap-2 items-center">
            <select v-model="filters.fair_id" class="border rounded px-3 py-2">
              <option :value="null">Todas las ferias</option>
              <option v-for="f in locationsStore.fairs" :key="f.id" :value="f.id">{{ f.name }} ({{ f.code }})</option>
            </select>
            <input v-model="filters.date" type="date" class="border rounded px-3 py-2" />
            <Button label="Actualizar" icon="pi pi-refresh" :loading="dashboardStore.loading" @click="load" />
          </div>
          <div class="flex flex-wrap gap-3 items-center text-sm">
            <label class="flex items-center gap-2 border rounded px-3 py-2">
              <input v-model="filters.autoRefresh" type="checkbox" @change="startAutoRefresh" />
              Auto-refresh (15s)
            </label>
            <span class="text-slate-500">Última carga: {{ dashboardStore.lastLoadedAt ? new Date(dashboardStore.lastLoadedAt).toLocaleTimeString() : '—' }}</span>
          </div>
        </div>
        <Message v-if="dashboardStore.error" severity="error" :closable="false" class="mt-3">{{ dashboardStore.error }}</Message>
      </template>
    </Card>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
      <Card><template #content><p class="dash-kpi-label">Escaneos totales</p><p class="dash-kpi-value">{{ kpis.total_scans ?? 0 }}</p></template></Card>
      <Card><template #content><p class="dash-kpi-label">Visitantes únicos</p><p class="dash-kpi-value">{{ kpis.unique_visitors ?? 0 }}</p></template></Card>
      <Card><template #content><p class="dash-kpi-label">Escaneos aceptados</p><p class="dash-kpi-value text-green-600">{{ kpis.accepted_scans ?? 0 }}</p></template></Card>
      <Card><template #content><p class="dash-kpi-label">Duplicados (antifraude)</p><p class="dash-kpi-value text-amber-600">{{ kpis.duplicate_scans ?? 0 }}</p></template></Card>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
      <Card class="xl:col-span-2">
        <template #title>Comparativo por hora</template>
        <template #subtitle>Escaneos totales vs aceptados</template>
        <template #content>
          <div class="space-y-2">
            <div v-for="row in dashboardStore.hourly" :key="row.hour" class="hour-row">
              <div class="hour-label">{{ row.label }}</div>
              <div class="hour-bars">
                <div class="bar-track">
                  <div class="bar-fill total" :style="{ width: barWidth(row.total, hourlyMax) }"></div>
                </div>
                <div class="bar-track">
                  <div class="bar-fill accepted" :style="{ width: barWidth(row.accepted, hourlyMax) }"></div>
                </div>
              </div>
              <div class="hour-values">
                <span>{{ row.total }}</span>
                <span class="text-green-700">{{ row.accepted }}</span>
              </div>
            </div>
          </div>
        </template>
      </Card>

      <Card>
        <template #title>Bonos</template>
        <template #subtitle>Aprobados vs pendientes</template>
        <template #content>
          <div class="space-y-3">
            <div class="bonus-pill approved"><span>Aprobados</span><strong>{{ bonos.approved ?? 0 }}</strong></div>
            <div class="bonus-pill pending"><span>Pendientes / en progreso</span><strong>{{ bonos.pending ?? 0 }}</strong></div>
            <div class="bonus-pill rejected"><span>Rechazados</span><strong>{{ bonos.rejected ?? 0 }}</strong></div>
            <div class="mt-4 text-xs text-slate-500">
              Última actividad: {{ dashboardStore.overview?.last_activity_at ? new Date(dashboardStore.overview.last_activity_at).toLocaleString() : 'Sin actividad' }}
            </div>
          </div>
        </template>
      </Card>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
      <Card>
        <template #title>Flujo de visitantes por pabellón</template>
        <template #subtitle>Top zonas por visitantes únicos (día)</template>
        <template #content>
          <div class="space-y-3">
            <div v-for="row in dashboardStore.pavilionFlow" :key="`${row.pavilion_id}-${row.pavilion_code}`" class="flow-row">
              <div class="flex items-center justify-between gap-3">
                <div>
                  <div class="font-semibold text-sm">{{ row.pavilion_name }}</div>
                  <div class="text-xs text-slate-500">{{ row.pavilion_code }}</div>
                </div>
                <div class="text-right text-sm">
                  <div><b>{{ row.visitors_unique }}</b> visitantes</div>
                  <div class="text-xs text-slate-500">{{ row.scans_total }} scans · {{ row.accepted }} aceptados</div>
                </div>
              </div>
              <div class="bar-track mt-2">
                <div class="bar-fill visitors" :style="{ width: barWidth(row.visitors_unique, pavilionMax) }"></div>
              </div>
            </div>
            <div v-if="!dashboardStore.pavilionFlow.length" class="text-sm text-slate-500">Sin datos de flujo para el filtro seleccionado.</div>
          </div>
        </template>
      </Card>

      <Card>
        <template #title>Control Antifraude</template>
        <template #subtitle>Doble escaneo, puntos inactivos y rechazos</template>
        <template #content>
          <div class="grid grid-cols-2 gap-3 mb-4">
            <div class="fraud-card duplicate"><span>Duplicados</span><strong>{{ antiFraudSummary.duplicates ?? 0 }}</strong></div>
            <div class="fraud-card inactive"><span>Puntos inactivos</span><strong>{{ antiFraudSummary.inactive_points ?? 0 }}</strong></div>
            <div class="fraud-card rejected"><span>Rechazados</span><strong>{{ antiFraudSummary.rejected ?? 0 }}</strong></div>
            <div class="fraud-card cooldown"><span>Cooldown</span><strong>{{ antiFraudSummary.cooldown ?? 0 }}</strong></div>
          </div>

          <div class="text-sm font-semibold mb-2">Puntos con más duplicados</div>
          <div class="space-y-2">
            <div v-for="row in (dashboardStore.antiFraud?.duplicate_by_point || [])" :key="row.scan_point_id" class="flex items-center justify-between text-sm border rounded px-3 py-2">
              <div>{{ row.name }} <span class="text-xs text-slate-500">({{ row.code }})</span></div>
              <Tag severity="warn" :value="`${row.duplicate_count} dup.`" />
            </div>
            <div v-if="!(dashboardStore.antiFraud?.duplicate_by_point || []).length" class="text-sm text-slate-500">Sin duplicados destacados.</div>
          </div>
        </template>
      </Card>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
      <Card>
        <template #title>Incidentes recientes</template>
        <template #content>
          <DataTable :value="dashboardStore.antiFraud?.recent_incidents || []" size="small" paginator :rows="8" responsiveLayout="scroll">
            <Column field="scanned_at" header="Hora" />
            <Column header="Usuario"><template #body="{ data }">{{ data.user?.name || data.user?.email || `#${data.user_id}` }}</template></Column>
            <Column header="Punto"><template #body="{ data }">{{ data.scan_point?.code || data.scan_point?.name || `#${data.scan_point_id}` }}</template></Column>
            <Column header="Resultado"><template #body="{ data }"><Tag :severity="resultSeverity(data.result)" :value="data.result" /></template></Column>
          </DataTable>
        </template>
      </Card>

      <Card>
        <template #title>Actividad en vivo</template>
        <template #subtitle>Últimos escaneos registrados</template>
        <template #content>
          <DataTable :value="dashboardStore.live" size="small" paginator :rows="8" responsiveLayout="scroll">
            <Column field="scanned_at" header="Hora" />
            <Column header="Usuario"><template #body="{ data }">{{ data.user?.name || data.user?.email || `#${data.user_id}` }}</template></Column>
            <Column header="Pabellón"><template #body="{ data }">{{ data.scan_point?.pavilion?.code || '—' }}</template></Column>
            <Column header="Punto"><template #body="{ data }">{{ data.scan_point?.code || data.scan_point?.name || `#${data.scan_point_id}` }}</template></Column>
            <Column header="Resultado"><template #body="{ data }"><Tag :severity="resultSeverity(data.result)" :value="data.result" /></template></Column>
          </DataTable>
        </template>
      </Card>
    </div>
  </div>
</template>

<style scoped>
.dash-kpi-label { font-size: 12px; text-transform: uppercase; color: #64748b; letter-spacing: .08em; }
.dash-kpi-value { font-size: 2rem; font-weight: 800; color: #0f172a; line-height: 1.1; margin-top: 4px; }
.hour-row { display: grid; grid-template-columns: 64px 1fr 90px; gap: 10px; align-items: center; }
.hour-label { font-size: 12px; color: #475569; font-weight: 700; }
.hour-bars { display: grid; gap: 4px; }
.hour-values { display: grid; gap: 2px; justify-items: end; font-size: 12px; color: #334155; }
.bar-track { width: 100%; height: 10px; border-radius: 999px; background: #e2e8f0; overflow: hidden; }
.bar-fill { height: 100%; border-radius: 999px; }
.bar-fill.total { background: linear-gradient(90deg, #1d4ed8, #60a5fa); }
.bar-fill.accepted { background: linear-gradient(90deg, #15803d, #4ade80); }
.bar-fill.visitors { background: linear-gradient(90deg, #ea580c, #fdba74); }
.bonus-pill, .fraud-card { border-radius: 12px; padding: 12px; display: flex; justify-content: space-between; align-items: center; }
.bonus-pill strong, .fraud-card strong { font-size: 1.25rem; }
.bonus-pill.approved { background: #ecfdf5; color: #065f46; }
.bonus-pill.pending { background: #fffbeb; color: #92400e; }
.bonus-pill.rejected { background: #fef2f2; color: #991b1b; }
.fraud-card.duplicate { background: #fff7ed; color: #9a3412; }
.fraud-card.inactive { background: #eff6ff; color: #1d4ed8; }
.fraud-card.rejected { background: #fef2f2; color: #b91c1c; }
.fraud-card.cooldown { background: #f5f3ff; color: #6d28d9; }
.flow-row { border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px; background: #fff; }
</style>
