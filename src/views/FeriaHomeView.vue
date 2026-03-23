<script setup>
import { computed, onMounted, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/authStore'
import { useFeriaBonusStore } from '@/stores/feriaBonusStore'

import Card from 'primevue/card'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import InputNumber from 'primevue/inputnumber'
import Dropdown from 'primevue/dropdown'
import Message from 'primevue/message'
import DataTable from 'primevue/datatable'
import Column from 'primevue/column'
import Tag from 'primevue/tag'

const router = useRouter()
const authStore = useAuthStore()
const feriaStore = useFeriaBonusStore()

const form = reactive({
  user_id: feriaStore.selectedUserId,
  code: '',
  pointType: 'BONUS',
  activeOnly: true,
  search: '',
})

const pointTypeOptions = [
  { label: 'BONUS', value: 'BONUS' },
  { label: 'ENTRY', value: 'ENTRY' },
  { label: 'EVENT', value: 'EVENT' },
  { label: 'INFO', value: 'INFO' },
  { label: 'Todos', value: null },
]

const recentScans = computed(() => feriaStore.statusResponse?.user?.bonus_scans || [])
const participant = computed(() => feriaStore.statusResponse?.user || null)
const summary = computed(() => feriaStore.statusResponse?.summary || null)

function severityByStatus(status) {
  if (['APPROVED', 'ACCEPTED'].includes(status)) return 'success'
  if (['REJECTED', 'INACTIVE_POINT'].includes(status)) return 'danger'
  if (['IN_PROGRESS', 'DUPLICATE'].includes(status)) return 'warn'
  return 'info'
}

async function loadParticipants() {
  try {
    await feriaStore.fetchParticipants(form.search)
  } catch {}
}

async function loadPoints() {
  try {
    await feriaStore.fetchPoints({ type: form.pointType, active_only: form.activeOnly })
  } catch {}
}

async function loadStatus() {
  feriaStore.clearMessages()
  try {
    await feriaStore.fetchStatus(form.user_id)
  } catch {}
}

async function registerScan() {
  feriaStore.clearMessages()
  try {
    await feriaStore.submitScan({ user_id: form.user_id, code: form.code })
    form.code = ''
  } catch {}
}

function chooseParticipant(row) {
  form.user_id = row.id
  feriaStore.setSelectedUserId(row.id)
}

function usePointCode(row) {
  form.code = row.code
}

async function handleLogout() {
  await authStore.logout()
  router.replace({ name: 'FeriaLogin' })
}

onMounted(async () => {
  if (feriaStore.selectedUserId && !form.user_id) {
    form.user_id = feriaStore.selectedUserId
  }

  await Promise.allSettled([loadParticipants(), loadPoints()])

  if (form.user_id) {
    await loadStatus()
  }
})
</script>

<template>
  <div class="space-y-5">
    <Card>
      <template #content>
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
          <div>
            <p class="text-xs uppercase tracking-[0.18em] text-orange-600 font-semibold">Feria del Libro del Cibao</p>
            <h1 class="text-2xl font-bold text-slate-900">Panel de participantes y escaneo</h1>
            <p class="text-sm text-slate-500 mt-1">Usuario autenticado: {{ authStore.user?.name || authStore.user?.email }}</p>
          </div>
          <div class="flex flex-wrap gap-2">
            <Button v-if="authStore.hasFeriaPermission('feria.home.view')" label="Dashboard" severity="contrast" icon="pi pi-chart-bar" @click="router.push({ name: 'FeriaDashboard' })" />
            <Button v-if="authStore.hasFeriaPermission('feria.users.view')" label="Usuarios" icon="pi pi-users" @click="router.push({ name: 'FeriaUsuarios' })" />
            <Button v-if="authStore.hasFeriaPermission('feria.bonos.view')" label="Bonos" severity="secondary" outlined icon="pi pi-ticket" @click="router.push({ name: 'FeriaBonos' })" />
            <Button v-if="authStore.hasFeriaPermission('feria.roles.view')" label="Roles" severity="secondary" outlined icon="pi pi-shield" @click="router.push({ name: 'FeriaRoles' })" />
            <Button v-if="authStore.hasFeriaPermission('feria.map.view')" label="Mapa" severity="secondary" outlined icon="pi pi-map" @click="router.push({ name: 'FeriaMapa' })" />
            <Button label="Cerrar sesión" severity="secondary" outlined icon="pi pi-sign-out" @click="handleLogout" />
          </div>
        </div>
      </template>
    </Card>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
      <Card class="xl:col-span-1">
        <template #title>Consulta y escaneo</template>
        <template #content>
          <div class="space-y-4">
            <div>
              <label class="block text-sm font-medium mb-1">ID participante</label>
              <InputNumber v-model="form.user_id" class="w-full" inputClass="w-full" :min="1" />
            </div>
            <div class="flex gap-2">
              <Button label="Consultar estado" icon="pi pi-search" :loading="feriaStore.loadingStatus" @click="loadStatus" />
              <Button label="Recargar usuarios" severity="secondary" outlined icon="pi pi-refresh" :loading="feriaStore.loadingParticipants" @click="loadParticipants" />
            </div>

            <div class="pt-2 border-t border-slate-200">
              <label class="block text-sm font-medium mb-1">Código a escanear</label>
              <InputText v-model="form.code" class="w-full" placeholder="BONUS-001" />
              <Button class="mt-2" label="Registrar escaneo" icon="pi pi-qrcode" :loading="feriaStore.submittingScan" @click="registerScan" />
            </div>
          </div>

          <div class="mt-4 space-y-2">
            <Message v-if="feriaStore.error" severity="error" :closable="false">{{ feriaStore.error }}</Message>
            <Message v-if="feriaStore.success" severity="success" :closable="false">{{ feriaStore.success }}</Message>
          </div>
        </template>
      </Card>

      <Card class="xl:col-span-2">
        <template #title>Estado del participante</template>
        <template #content>
          <div v-if="participant" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="rounded-lg border border-slate-200 p-3 bg-white">
              <p class="text-xs uppercase text-slate-500">Nombre</p>
              <p class="font-semibold">{{ participant.name }}</p>
            </div>
            <div class="rounded-lg border border-slate-200 p-3 bg-white">
              <p class="text-xs uppercase text-slate-500">Email</p>
              <p class="font-semibold break-all">{{ participant.email }}</p>
            </div>
            <div class="rounded-lg border border-slate-200 p-3 bg-white">
              <p class="text-xs uppercase text-slate-500">Estado bono</p>
              <Tag :severity="severityByStatus(participant.bonus_status)" :value="participant.bonus_status || 'PENDING'" />
            </div>
            <div class="rounded-lg border border-slate-200 p-3 bg-white">
              <p class="text-xs uppercase text-slate-500">Escaneos aceptados</p>
              <p class="font-semibold">{{ summary?.accepted_scans ?? 0 }}</p>
            </div>
            <div class="rounded-lg border border-slate-200 p-3 bg-white md:col-span-2">
              <p class="text-xs uppercase text-slate-500">QR público</p>
              <p class="font-semibold tracking-wide">{{ participant.qr_public_code || 'Sin código' }}</p>
            </div>
          </div>
          <div v-else class="text-slate-500 text-sm">Selecciona un participante y consulta su estado.</div>
        </template>
      </Card>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
      <Card>
        <template #title>Participantes</template>
        <template #content>
          <div class="flex gap-2 mb-3">
            <InputText v-model="form.search" class="w-full" placeholder="Buscar por nombre, email, teléfono o QR" @keyup.enter="loadParticipants" />
            <Button icon="pi pi-search" @click="loadParticipants" :loading="feriaStore.loadingParticipants" />
          </div>

          <DataTable :value="feriaStore.participants" size="small" paginator :rows="8" responsiveLayout="scroll">
            <Column field="id" header="ID" style="width: 70px" />
            <Column field="name" header="Nombre" />
            <Column field="email" header="Email" />
            <Column header="Acción" style="width: 120px">
              <template #body="slotProps">
                <Button size="small" label="Usar" outlined @click="chooseParticipant(slotProps.data)" />
              </template>
            </Column>
          </DataTable>
        </template>
      </Card>

      <Card>
        <template #title>Puntos de escaneo</template>
        <template #content>
          <div class="grid grid-cols-1 md:grid-cols-3 gap-2 mb-3">
            <Dropdown v-model="form.pointType" :options="pointTypeOptions" optionLabel="label" optionValue="value" placeholder="Tipo" />
            <div class="flex items-center gap-2 text-sm border rounded px-3 py-2">
              <input id="onlyActive" v-model="form.activeOnly" type="checkbox" />
              <label for="onlyActive">Solo activos</label>
            </div>
            <Button label="Cargar puntos" icon="pi pi-refresh" severity="secondary" outlined :loading="feriaStore.loadingPoints" @click="loadPoints" />
          </div>

          <DataTable :value="feriaStore.points" size="small" paginator :rows="8" responsiveLayout="scroll">
            <Column field="code" header="Código" />
            <Column field="name" header="Nombre" />
            <Column field="type" header="Tipo" />
            <Column header="Estado">
              <template #body="slotProps">
                <Tag :severity="slotProps.data.is_active ? 'success' : 'danger'" :value="slotProps.data.is_active ? 'Activo' : 'Inactivo'" />
              </template>
            </Column>
            <Column header="Acción" style="width: 130px">
              <template #body="slotProps">
                <Button size="small" label="Usar código" outlined @click="usePointCode(slotProps.data)" />
              </template>
            </Column>
          </DataTable>
        </template>
      </Card>
    </div>

    <Card>
      <template #title>Últimos escaneos del participante</template>
      <template #content>
        <DataTable :value="recentScans" size="small" paginator :rows="8" responsiveLayout="scroll">
          <Column field="id" header="#" style="width: 70px" />
          <Column header="Punto">
            <template #body="slotProps">{{ slotProps.data.scan_point?.name || `Punto #${slotProps.data.scan_point_id}` }}</template>
          </Column>
          <Column header="Código">
            <template #body="slotProps">{{ slotProps.data.scan_point?.code || 'N/A' }}</template>
          </Column>
          <Column field="scanned_at" header="Fecha" />
          <Column header="Resultado">
            <template #body="slotProps">
              <Tag :severity="severityByStatus(slotProps.data.result)" :value="slotProps.data.result" />
            </template>
          </Column>
        </DataTable>
      </template>
    </Card>
  </div>
</template>
