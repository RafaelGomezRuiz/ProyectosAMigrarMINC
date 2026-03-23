<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useAuthStore } from '@/stores/authStore'
import { useFeriaBonusStore } from '@/stores/feriaBonusStore'
import { useFeriaLocationsStore } from '@/stores/feriaLocationsStore'

import Card from 'primevue/card'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Message from 'primevue/message'
import DataTable from 'primevue/datatable'
import Column from 'primevue/column'
import Dialog from 'primevue/dialog'
import Tag from 'primevue/tag'
import TabView from 'primevue/tabview'
import TabPanel from 'primevue/tabpanel'

const authStore = useAuthStore()
const feriaStore = useFeriaBonusStore()
const locationsStore = useFeriaLocationsStore()
const canPointsManage = computed(() => authStore.hasFeriaPermission('feria.bonos.points.manage'))
const canStatus = computed(() => authStore.hasFeriaPermission('feria.bonos.status'))
const canScan = computed(() => authStore.hasFeriaPermission('feria.bonos.scan'))

const deletingPointId = ref(null)
const savingPoint = ref(false)
const pointDialog = ref(false)
const pointMode = ref('create')
const pointError = ref('')

const pointsFilter = reactive({
  fair_id: null,
  pavilion_id: null,
  stand_id: null,
  type: null,
  active_only: false,
})

const statusForm = reactive({ user_id: feriaStore.selectedUserId || null, code: '' })

const pointForm = reactive({
  id: null,
  fair_id: null,
  pavilion_id: null,
  stand_id: null,
  code: '',
  name: '',
  type: 'BONUS',
  is_active: true,
  latitude: '',
  longitude: '',
})

const recentScans = computed(() => feriaStore.statusResponse?.user?.bonus_scans || [])
const participant = computed(() => feriaStore.statusResponse?.user || null)

const pavilionOptionsForFilter = computed(() =>
  locationsStore.pavilions.filter((p) => !pointsFilter.fair_id || Number(p.fair_id) === Number(pointsFilter.fair_id))
)

const standOptionsForFilter = computed(() =>
  locationsStore.stands.filter((s) => {
    if (pointsFilter.fair_id && Number(s.fair_id) !== Number(pointsFilter.fair_id)) return false
    if (pointsFilter.pavilion_id && Number(s.pavilion_id) !== Number(pointsFilter.pavilion_id)) return false
    return true
  })
)

const pavilionOptionsForForm = computed(() =>
  locationsStore.pavilions.filter((p) => !pointForm.fair_id || Number(p.fair_id) === Number(pointForm.fair_id))
)

const standOptionsForForm = computed(() =>
  locationsStore.stands.filter((s) => {
    if (pointForm.fair_id && Number(s.fair_id) !== Number(pointForm.fair_id)) return false
    if (pointForm.pavilion_id && Number(s.pavilion_id) !== Number(pointForm.pavilion_id)) return false
    return true
  })
)

watch(() => pointsFilter.fair_id, async () => {
  pointsFilter.pavilion_id = null
  pointsFilter.stand_id = null
  try {
    await Promise.all([
      locationsStore.fetchPavilions({ fair_id: pointsFilter.fair_id || undefined }),
      locationsStore.fetchStands({ fair_id: pointsFilter.fair_id || undefined }),
    ])
  } catch {}
})

watch(() => pointsFilter.pavilion_id, () => {
  if (pointsFilter.stand_id && !standOptionsForFilter.value.some(s => s.id === pointsFilter.stand_id)) {
    pointsFilter.stand_id = null
  }
})

watch(() => pointForm.fair_id, async () => {
  pointForm.pavilion_id = null
  pointForm.stand_id = null
  try {
    await Promise.all([
      locationsStore.fetchPavilions({ fair_id: pointForm.fair_id || undefined }),
      locationsStore.fetchStands({ fair_id: pointForm.fair_id || undefined }),
    ])
  } catch {}
})

watch(() => pointForm.pavilion_id, () => {
  if (pointForm.stand_id && !standOptionsForForm.value.some(s => s.id === pointForm.stand_id)) {
    pointForm.stand_id = null
  }
})

function severityByStatus(status) {
  if (['APPROVED', 'ACCEPTED'].includes(status)) return 'success'
  if (['REJECTED', 'INACTIVE_POINT'].includes(status)) return 'danger'
  if (['IN_PROGRESS', 'DUPLICATE'].includes(status)) return 'warn'
  return 'info'
}

function resetPointForm() {
  Object.assign(pointForm, {
    id: null,
    fair_id: pointsFilter.fair_id,
    pavilion_id: null,
    stand_id: null,
    code: '',
    name: '',
    type: 'BONUS',
    is_active: true,
    latitude: '',
    longitude: '',
  })
  pointError.value = ''
}

function openPointCreate() {
  if (!canPointsManage.value) return
  pointMode.value = 'create'
  resetPointForm()
  pointDialog.value = true
  feriaStore.clearMessages()
}

async function openPointEdit(row) {
  if (!canPointsManage.value) return
  pointMode.value = 'edit'
  resetPointForm()
  if (row.fair_id) {
    pointForm.fair_id = row.fair_id
    try {
      await Promise.all([
        locationsStore.fetchPavilions({ fair_id: row.fair_id }),
        locationsStore.fetchStands({ fair_id: row.fair_id }),
      ])
    } catch {}
  }
  Object.assign(pointForm, {
    id: row.id,
    fair_id: row.fair_id ?? null,
    pavilion_id: row.pavilion_id ?? null,
    stand_id: row.stand_id ?? null,
    code: row.code,
    name: row.name,
    type: row.type,
    is_active: !!row.is_active,
    latitude: row.latitude ?? '',
    longitude: row.longitude ?? '',
  })
  pointDialog.value = true
  feriaStore.clearMessages()
}

async function loadPoints() {
  try { await feriaStore.fetchPoints(pointsFilter) } catch {}
}

async function loadParticipants() {
  try { await feriaStore.fetchParticipants('') } catch {}
}

async function loadStatus() {
  if (!canStatus.value) return
  feriaStore.clearMessages()
  try { await feriaStore.fetchStatus(statusForm.user_id) } catch {}
}

async function scanNow() {
  if (!canScan.value) return
  feriaStore.clearMessages()
  try { await feriaStore.submitScan(statusForm); statusForm.code = '' } catch {}
}

async function savePoint() {
  if (!canPointsManage.value) {
    pointError.value = 'No tienes permiso para gestionar puntos.'
    return
  }
  pointError.value = ''
  feriaStore.clearMessages()

  if (!pointForm.code || !pointForm.name) {
    pointError.value = 'Código y nombre son obligatorios.'
    return
  }

  savingPoint.value = true
  try {
    const payload = {
      fair_id: pointForm.fair_id || null,
      pavilion_id: pointForm.pavilion_id || null,
      stand_id: pointForm.stand_id || null,
      code: pointForm.code.trim(),
      name: pointForm.name.trim(),
      type: pointForm.type,
      is_active: !!pointForm.is_active,
      latitude: pointForm.latitude === '' ? null : Number(pointForm.latitude),
      longitude: pointForm.longitude === '' ? null : Number(pointForm.longitude),
    }

    if (pointMode.value === 'create') await feriaStore.createScanPoint(payload)
    else await feriaStore.updateScanPoint(pointForm.id, payload)

    pointDialog.value = false
    await loadPoints()
  } catch {}
  finally { savingPoint.value = false }
}

async function removePoint(row) {
  if (!canPointsManage.value) return
  if (!window.confirm(`Eliminar punto ${row.code}?`)) return
  deletingPointId.value = row.id
  try { await feriaStore.deleteScanPoint(row.id); await loadPoints() } catch {}
  finally { deletingPointId.value = null }
}

onMounted(async () => {
  await Promise.allSettled([
    loadPoints(),
    loadParticipants(),
    locationsStore.fetchFairs(),
    locationsStore.fetchPavilions(),
    locationsStore.fetchStands(),
  ])
})
</script>

<template>
  <div class="space-y-4">
    <Card>
      <template #title>Bonos</template>
      <template #subtitle>Feria del Libro del Cibao</template>
      <template #content>
        <Message v-if="feriaStore.error" severity="error" :closable="false" class="mb-3">{{ feriaStore.error }}</Message>
        <Message v-if="feriaStore.success" severity="success" :closable="false" class="mb-3">{{ feriaStore.success }}</Message>

        <TabView>
          <TabPanel header="Puntos">
            <div class="flex flex-col gap-3 mb-3">
              <div class="flex flex-wrap gap-2 items-center">
                <select v-model="pointsFilter.fair_id" class="border rounded px-3 py-2 min-w-52">
                  <option :value="null">Todas las ferias</option>
                  <option v-for="f in locationsStore.fairs" :key="f.id" :value="f.id">{{ f.name }} ({{ f.code }})</option>
                </select>
                <select v-model="pointsFilter.pavilion_id" class="border rounded px-3 py-2 min-w-52">
                  <option :value="null">Todos los pabellones</option>
                  <option v-for="p in pavilionOptionsForFilter" :key="p.id" :value="p.id">{{ p.name }} ({{ p.code }})</option>
                </select>
                <select v-model="pointsFilter.stand_id" class="border rounded px-3 py-2 min-w-52">
                  <option :value="null">Todos los stands</option>
                  <option v-for="s in standOptionsForFilter" :key="s.id" :value="s.id">{{ s.name }} ({{ s.code }})</option>
                </select>
              </div>

              <div class="flex flex-wrap gap-2 items-center justify-between">
                <div class="flex gap-2 items-center">
                  <select v-model="pointsFilter.type" class="border rounded px-3 py-2">
                    <option :value="null">Todos los tipos</option>
                    <option value="BONUS">BONUS</option>
                    <option value="ENTRY">ENTRY</option>
                    <option value="EVENT">EVENT</option>
                    <option value="INFO">INFO</option>
                  </select>
                  <label class="flex items-center gap-2 border rounded px-3 py-2 text-sm">
                    <input v-model="pointsFilter.active_only" type="checkbox" /> Solo activos
                  </label>
                  <Button icon="pi pi-refresh" severity="secondary" outlined @click="loadPoints" :loading="feriaStore.loadingPoints" />
                </div>
                <Button v-if="canPointsManage" label="Nuevo punto" icon="pi pi-plus" @click="openPointCreate" />
              </div>
            </div>

            <DataTable :value="feriaStore.points" paginator :rows="10" size="small" responsiveLayout="scroll">
              <Column field="id" header="ID" style="width:70px" />
              <Column field="code" header="Código" />
              <Column field="name" header="Nombre" />
              <Column field="type" header="Tipo" style="width:110px" />
              <Column header="Ubicación">
                <template #body="{ data }">
                  <div class="text-xs leading-5">
                    <div><b>Feria:</b> {{ data.fair?.code || '—' }}</div>
                    <div><b>Pabellón:</b> {{ data.pavilion?.code || '—' }}</div>
                    <div><b>Stand:</b> {{ data.stand?.code || '—' }}</div>
                  </div>
                </template>
              </Column>
              <Column header="Estado" style="width:120px"><template #body="{ data }"><Tag :severity="data.is_active ? 'success' : 'danger'" :value="data.is_active ? 'Activo' : 'Inactivo'" /></template></Column>
              <Column v-if="canPointsManage" header="Acciones" style="width:220px"><template #body="{ data }"><div class="flex gap-2"><Button size="small" outlined label="Editar" icon="pi pi-pencil" @click="openPointEdit(data)" /><Button size="small" outlined severity="danger" label="Eliminar" icon="pi pi-trash" :loading="deletingPointId===data.id" @click="removePoint(data)" /></div></template></Column>
            </DataTable>
          </TabPanel>

          <TabPanel header="Escaneos / Estado">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
              <Card>
                <template #title>Consulta y escaneo</template>
                <template #content>
                  <div class="space-y-3">
                    <div><label class="block text-sm mb-1">ID usuario</label><InputText v-model="statusForm.user_id" type="number" class="w-full" /></div>
                    <div class="flex gap-2"><Button label="Consultar estado" icon="pi pi-search" :disabled="!canStatus" :loading="feriaStore.loadingStatus" @click="loadStatus" /><Button label="Usuarios" outlined severity="secondary" icon="pi pi-users" :loading="feriaStore.loadingParticipants" @click="loadParticipants" /></div>
                    <div class="pt-2 border-t"><label class="block text-sm mb-1">Código</label><InputText v-model="statusForm.code" class="w-full" :disabled="!canScan" /><Button class="mt-2" label="Registrar escaneo" icon="pi pi-qrcode" :disabled="!canScan" :loading="feriaStore.submittingScan" @click="scanNow" /></div>
                  </div>
                </template>
              </Card>
              <Card>
                <template #title>Estado del usuario</template>
                <template #content>
                  <div v-if="participant" class="space-y-2 text-sm">
                    <p><b>Nombre:</b> {{ participant.name }}</p>
                    <p><b>Email:</b> {{ participant.email }}</p>
                    <p><b>QR:</b> {{ participant.qr_public_code || 'N/A' }}</p>
                    <p><b>Estado:</b> <Tag :severity="severityByStatus(participant.bonus_status)" :value="participant.bonus_status || 'PENDING'" /></p>
                    <p><b>Contador:</b> {{ participant.bonus_scan_count }}</p>
                  </div>
                  <div v-else class="text-slate-500 text-sm">Consulta un usuario para ver su estado.</div>
                </template>
              </Card>
            </div>

            <Card class="mt-4">
              <template #title>Últimos escaneos</template>
              <template #content>
                <DataTable :value="recentScans" size="small" paginator :rows="8" responsiveLayout="scroll">
                  <Column field="id" header="#" style="width:70px" />
                  <Column header="Punto"><template #body="{ data }">{{ data.scan_point?.name || `Punto #${data.scan_point_id}` }}</template></Column>
                  <Column header="Código"><template #body="{ data }">{{ data.scan_point?.code || 'N/A' }}</template></Column>
                  <Column field="scanned_at" header="Fecha" />
                  <Column header="Resultado"><template #body="{ data }"><Tag :severity="severityByStatus(data.result)" :value="data.result" /></template></Column>
                </DataTable>
              </template>
            </Card>
          </TabPanel>
        </TabView>
      </template>
    </Card>

    <Dialog v-model:visible="pointDialog" modal :header="pointMode === 'create' ? 'Crear punto' : 'Editar punto'" :style="{ width: '56rem', maxWidth: '95vw' }">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="md:col-span-2">
          <label class="block text-sm mb-1">Feria</label>
          <select v-model="pointForm.fair_id" class="w-full border rounded px-3 py-2">
            <option :value="null">Sin feria (temporal)</option>
            <option v-for="f in locationsStore.fairs" :key="f.id" :value="f.id">{{ f.name }} ({{ f.code }})</option>
          </select>
        </div>
        <div>
          <label class="block text-sm mb-1">Pabellón</label>
          <select v-model="pointForm.pavilion_id" class="w-full border rounded px-3 py-2">
            <option :value="null">Sin pabellón</option>
            <option v-for="p in pavilionOptionsForForm" :key="p.id" :value="p.id">{{ p.name }} ({{ p.code }})</option>
          </select>
        </div>
        <div>
          <label class="block text-sm mb-1">Stand</label>
          <select v-model="pointForm.stand_id" class="w-full border rounded px-3 py-2">
            <option :value="null">Sin stand</option>
            <option v-for="s in standOptionsForForm" :key="s.id" :value="s.id">{{ s.name }} ({{ s.code }})</option>
          </select>
        </div>
        <div><label class="block text-sm mb-1">Código</label><InputText v-model="pointForm.code" class="w-full" /></div>
        <div><label class="block text-sm mb-1">Tipo</label><select v-model="pointForm.type" class="w-full border rounded px-3 py-2"><option value="BONUS">BONUS</option><option value="ENTRY">ENTRY</option><option value="EVENT">EVENT</option><option value="INFO">INFO</option></select></div>
        <div class="md:col-span-2"><label class="block text-sm mb-1">Nombre</label><InputText v-model="pointForm.name" class="w-full" /></div>
        <div><label class="block text-sm mb-1">Latitud</label><InputText v-model="pointForm.latitude" type="number" step="0.0000001" class="w-full" /></div>
        <div><label class="block text-sm mb-1">Longitud</label><InputText v-model="pointForm.longitude" type="number" step="0.0000001" class="w-full" /></div>
        <label class="md:col-span-2 flex items-center gap-2 border rounded px-3 py-2 text-sm"><input v-model="pointForm.is_active" type="checkbox" /> Punto activo</label>
      </div>
      <div class="mt-4 space-y-2"><Message v-if="pointError" severity="error" :closable="false">{{ pointError }}</Message><Message v-if="feriaStore.error" severity="error" :closable="false">{{ feriaStore.error }}</Message></div>
      <template #footer><Button label="Cancelar" severity="secondary" text @click="pointDialog = false" /><Button v-if="canPointsManage" :label="pointMode === 'create' ? 'Crear' : 'Guardar'" icon="pi pi-save" :loading="savingPoint" @click="savePoint" /></template>
    </Dialog>
  </div>
</template>
