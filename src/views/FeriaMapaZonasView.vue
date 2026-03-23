<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useAuthStore } from '@/stores/authStore'
import { useFeriaLocationsStore } from '@/stores/feriaLocationsStore'
import Card from 'primevue/card'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Message from 'primevue/message'
import DataTable from 'primevue/datatable'
import Column from 'primevue/column'
import Dialog from 'primevue/dialog'

const authStore = useAuthStore()
const store = useFeriaLocationsStore()
const canManage = computed(() => authStore.hasFeriaPermission('feria.locations.manage'))
const visible = ref(false)
const mode = ref('create')
const localError = ref('')
const deletingId = ref(null)
const filters = reactive({ fair_id: null, type: '', search: '' })
const form = reactive({
  id: null, fair_id: null, pavilion_id: null, stand_id: null, name: '', code: '', type: '', icon: '', anchor: '', tone: '',
  description: '', x_percent: '', y_percent: '', is_active: true,
})

const fairOptions = computed(() => store.fairs.map(f => ({ label: `${f.name} (${f.code})`, value: f.id })))
const pavilionOptions = computed(() => store.pavilions.filter(p => !form.fair_id || Number(p.fair_id) === Number(form.fair_id)))

function resetForm() {
  Object.assign(form, { id: null, fair_id: filters.fair_id, pavilion_id: null, stand_id: null, name: '', code: '', type: '', icon: '', anchor: '', tone: '', description: '', x_percent: '', y_percent: '', is_active: true })
  localError.value = ''
}
function openCreate(){ if(!canManage.value) return; store.clearMessages(); mode.value='create'; resetForm(); visible.value=true }
function openEdit(row){ if(!canManage.value) return; store.clearMessages(); mode.value='edit'; resetForm(); Object.assign(form,{...row, fair_id: row.fair_id, pavilion_id: row.pavilion_id ?? null, stand_id: row.stand_id ?? null, x_percent: row.x_percent ?? '', y_percent: row.y_percent ?? '', is_active: !!row.is_active}); visible.value=true }
async function load(){ try { await Promise.allSettled([store.fetchFairs(), store.fetchPavilions({ fair_id: filters.fair_id || undefined }), store.fetchMapZones({ fair_id: filters.fair_id || undefined, type: filters.type || undefined, search: filters.search || undefined })]) } catch {} }
async function save(){
  if(!canManage.value){ localError.value='No tienes permiso para gestionar zonas.'; return }
  localError.value=''
  if(!form.fair_id||!form.name||!form.code||!form.type||form.x_percent===''||form.y_percent===''){ localError.value='Completa feria, nombre, código, tipo y posición.'; return }
  const payload={ fair_id:Number(form.fair_id), pavilion_id: form.pavilion_id ? Number(form.pavilion_id) : null, stand_id: form.stand_id ? Number(form.stand_id) : null, name:form.name, code:form.code, type:form.type, icon:form.icon||null, anchor:form.anchor||null, tone:form.tone||null, description:form.description||null, x_percent:Number(form.x_percent), y_percent:Number(form.y_percent), is_active:!!form.is_active }
  try{ if(mode.value==='create') await store.createMapZone(payload); else await store.updateMapZone(form.id,payload); visible.value=false; await load() }catch{}
}
async function removeRow(row){ if(!canManage.value) return; if(!window.confirm(`Eliminar zona ${row.name}?`)) return; deletingId.value=row.id; try{ await store.deleteMapZone(row.id); await load() }catch{} finally{ deletingId.value=null } }
onMounted(load)
</script>
<template>
  <div class="space-y-4">
    <Card class="view-shell">
      <template #title>Zonas del Mapa</template>
      <template #subtitle>Accesos, baños, comida, información y puntos visuales del plano</template>
      <template #content>
        <div class="view-toolbar">
          <div>
            <p class="view-kicker">Mapa</p>
            <h3 class="view-heading">Configuración de zonas visuales</h3>
          </div>
          <Button v-if="canManage" label="Nueva zona" icon="pi pi-plus" @click="openCreate" />
        </div>
        <div class="flex flex-col lg:flex-row gap-2 lg:items-center lg:justify-between mb-3">
          <div class="flex flex-wrap gap-2">
            <select v-model="filters.fair_id" class="border rounded px-3 py-2 min-w-52"><option :value="null">Todas las ferias</option><option v-for="f in store.fairs" :key="f.id" :value="f.id">{{ f.name }} ({{ f.code }})</option></select>
            <InputText v-model="filters.type" placeholder="Tipo: food, info, bathrooms..." />
            <InputText v-model="filters.search" placeholder="Buscar por nombre/código" @keyup.enter="load" />
            <Button icon="pi pi-search" @click="load" :loading="store.loadingMapZones" />
          </div>
        </div>
        <Message v-if="store.error" severity="error" :closable="false" class="mb-3">{{ store.error }}</Message>
        <Message v-if="store.success" severity="success" :closable="false" class="mb-3">{{ store.success }}</Message>
        <DataTable :value="store.mapZones" paginator :rows="10" size="small" responsiveLayout="scroll">
          <Column field="id" header="ID" style="width:70px" />
          <Column field="name" header="Nombre" />
          <Column field="code" header="Código" />
          <Column field="type" header="Tipo" />
          <Column header="Posición"><template #body="{data}">{{ data.x_percent }}, {{ data.y_percent }}</template></Column>
          <Column header="Estado"><template #body="{data}">{{ data.is_active ? 'Activa' : 'Inactiva' }}</template></Column>
          <Column v-if="canManage" header="Acciones" style="width:220px"><template #body="{data}"><div class="flex gap-2"><Button size="small" outlined label="Editar" icon="pi pi-pencil" @click="openEdit(data)" /><Button size="small" outlined severity="danger" label="Eliminar" icon="pi pi-trash" :loading="deletingId===data.id" @click="removeRow(data)" /></div></template></Column>
        </DataTable>
      </template>
    </Card>
    <Dialog v-model:visible="visible" modal :header="mode==='create' ? 'Crear zona del mapa' : 'Editar zona del mapa'" :style="{ width:'56rem', maxWidth:'95vw' }">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div><label class="block text-sm mb-1">Feria</label><select v-model="form.fair_id" class="w-full border rounded px-3 py-2"><option :value="null" disabled>Selecciona una feria</option><option v-for="opt in fairOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option></select></div>
        <div><label class="block text-sm mb-1">Pabellón</label><select v-model="form.pavilion_id" class="w-full border rounded px-3 py-2"><option :value="null">Sin pabellón</option><option v-for="p in pavilionOptions" :key="p.id" :value="p.id">{{ p.name }} ({{ p.code }})</option></select></div>
        <div><label class="block text-sm mb-1">Nombre</label><InputText v-model="form.name" class="w-full" /></div>
        <div><label class="block text-sm mb-1">Código</label><InputText v-model="form.code" class="w-full" /></div>
        <div><label class="block text-sm mb-1">Tipo</label><InputText v-model="form.type" class="w-full" /></div>
        <div><label class="block text-sm mb-1">Icono</label><InputText v-model="form.icon" class="w-full" /></div>
        <div><label class="block text-sm mb-1">Anchor</label><InputText v-model="form.anchor" class="w-full" /></div>
        <div><label class="block text-sm mb-1">Tono</label><InputText v-model="form.tone" class="w-full" /></div>
        <div><label class="block text-sm mb-1">X %</label><InputText v-model="form.x_percent" type="number" step="0.01" class="w-full" /></div>
        <div><label class="block text-sm mb-1">Y %</label><InputText v-model="form.y_percent" type="number" step="0.01" class="w-full" /></div>
        <div class="md:col-span-2"><label class="block text-sm mb-1">Descripción</label><InputText v-model="form.description" class="w-full" /></div>
        <label class="flex items-center gap-2 border rounded px-3 py-2 text-sm"><input v-model="form.is_active" type="checkbox" /> Activa</label>
      </div>
      <div class="mt-4"><Message v-if="localError" severity="error" :closable="false">{{ localError }}</Message></div>
      <template #footer><Button label="Cancelar" severity="secondary" text @click="visible=false" /><Button v-if="canManage" label="Guardar" icon="pi pi-save" :loading="store.saving" @click="save" /></template>
    </Dialog>
  </div>
</template>

<style scoped>
.view-shell :deep(.p-card) {
  border: 1px solid rgba(148, 163, 184, 0.18);
  box-shadow: 0 14px 34px rgba(15, 23, 42, 0.06);
}

.view-toolbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  margin-bottom: 1rem;
  padding: 1rem 1.1rem;
  border-radius: 1rem;
  background: linear-gradient(135deg, rgba(248, 250, 252, 0.96), rgba(241, 245, 249, 0.92));
  border: 1px solid rgba(148, 163, 184, 0.16);
}

.view-kicker {
  margin: 0 0 0.15rem;
  font-size: 0.72rem;
  font-weight: 800;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: #7c3aed;
}

.view-heading {
  margin: 0;
  font-size: 1.05rem;
  font-weight: 800;
  color: #0f172a;
}
</style>
