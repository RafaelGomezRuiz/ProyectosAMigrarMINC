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
const filters = reactive({ fair_id: null, date: '', search: '' })
const form = reactive({ id: null, fair_id: null, pavilion_id: null, stand_id: null, title: '', type: '', slot_id: '', place_label: '', description: '', starts_at: '', ends_at: '', is_active: true })

const fairOptions = computed(() => store.fairs.map(f => ({ label: `${f.name} (${f.code})`, value: f.id })))
const pavilionOptions = computed(() => store.pavilions.filter(p => !form.fair_id || Number(p.fair_id) === Number(form.fair_id)))

function resetForm(){ Object.assign(form,{ id:null, fair_id:filters.fair_id, pavilion_id:null, stand_id:null, title:'', type:'', slot_id:'', place_label:'', description:'', starts_at:'', ends_at:'', is_active:true }); localError.value='' }
function openCreate(){ if(!canManage.value) return; store.clearMessages(); mode.value='create'; resetForm(); visible.value=true }
function openEdit(row){ if(!canManage.value) return; store.clearMessages(); mode.value='edit'; resetForm(); Object.assign(form,{...row, starts_at:String(row.starts_at||'').slice(0,16), ends_at:String(row.ends_at||'').slice(0,16), is_active:!!row.is_active}); visible.value=true }
async function load(){ try { await Promise.allSettled([store.fetchFairs(), store.fetchPavilions({ fair_id: filters.fair_id || undefined }), store.fetchMapEvents({ fair_id: filters.fair_id || undefined, date: filters.date || undefined, search: filters.search || undefined })]) } catch {} }
async function save(){ if(!canManage.value){ localError.value='No tienes permiso para gestionar agenda.'; return } localError.value=''; if(!form.fair_id||!form.title||!form.type||!form.starts_at){ localError.value='Completa feria, título, tipo y hora de inicio.'; return } const payload={ fair_id:Number(form.fair_id), pavilion_id: form.pavilion_id ? Number(form.pavilion_id) : null, stand_id: form.stand_id ? Number(form.stand_id) : null, title:form.title, type:form.type, slot_id:form.slot_id||null, place_label:form.place_label||null, description:form.description||null, starts_at:form.starts_at, ends_at:form.ends_at||null, is_active:!!form.is_active }; try{ if(mode.value==='create') await store.createMapEvent(payload); else await store.updateMapEvent(form.id,payload); visible.value=false; await load() }catch{} }
async function removeRow(row){ if(!canManage.value) return; if(!window.confirm(`Eliminar evento ${row.title}?`)) return; deletingId.value=row.id; try{ await store.deleteMapEvent(row.id); await load() }catch{} finally{ deletingId.value=null } }
onMounted(load)
</script>
<template>
  <div class="space-y-4">
    <Card class="view-shell">
      <template #title>Agenda del Mapa</template>
      <template #subtitle>Eventos, actividades y contenido que debe resaltarse sobre el plano</template>
      <template #content>
        <div class="view-toolbar">
          <div>
            <p class="view-kicker">Mapa</p>
            <h3 class="view-heading">Programación visible en el plano</h3>
          </div>
          <Button v-if="canManage" label="Nuevo evento" icon="pi pi-plus" @click="openCreate" />
        </div>
        <div class="flex flex-col lg:flex-row gap-2 lg:items-center lg:justify-between mb-3">
          <div class="flex flex-wrap gap-2">
            <select v-model="filters.fair_id" class="border rounded px-3 py-2 min-w-52"><option :value="null">Todas las ferias</option><option v-for="f in store.fairs" :key="f.id" :value="f.id">{{ f.name }} ({{ f.code }})</option></select>
            <InputText v-model="filters.date" type="date" />
            <InputText v-model="filters.search" placeholder="Buscar por título/lugar" @keyup.enter="load" />
            <Button icon="pi pi-search" @click="load" :loading="store.loadingMapEvents" />
          </div>
        </div>
        <Message v-if="store.error" severity="error" :closable="false" class="mb-3">{{ store.error }}</Message>
        <Message v-if="store.success" severity="success" :closable="false" class="mb-3">{{ store.success }}</Message>
        <DataTable :value="store.mapEvents" paginator :rows="10" size="small" responsiveLayout="scroll">
          <Column field="title" header="Título" />
          <Column field="type" header="Tipo" />
          <Column field="place_label" header="Lugar" />
          <Column field="slot_id" header="Slot" />
          <Column field="starts_at" header="Inicio" />
          <Column field="ends_at" header="Fin" />
          <Column v-if="canManage" header="Acciones" style="width:220px"><template #body="{data}"><div class="flex gap-2"><Button size="small" outlined label="Editar" icon="pi pi-pencil" @click="openEdit(data)" /><Button size="small" outlined severity="danger" label="Eliminar" icon="pi pi-trash" :loading="deletingId===data.id" @click="removeRow(data)" /></div></template></Column>
        </DataTable>
      </template>
    </Card>
    <Dialog v-model:visible="visible" modal :header="mode==='create' ? 'Crear evento del mapa' : 'Editar evento del mapa'" :style="{ width:'56rem', maxWidth:'95vw' }">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div><label class="block text-sm mb-1">Feria</label><select v-model="form.fair_id" class="w-full border rounded px-3 py-2"><option :value="null" disabled>Selecciona una feria</option><option v-for="opt in fairOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option></select></div>
        <div><label class="block text-sm mb-1">Pabellón</label><select v-model="form.pavilion_id" class="w-full border rounded px-3 py-2"><option :value="null">Sin pabellón</option><option v-for="p in pavilionOptions" :key="p.id" :value="p.id">{{ p.name }} ({{ p.code }})</option></select></div>
        <div><label class="block text-sm mb-1">Título</label><InputText v-model="form.title" class="w-full" /></div>
        <div><label class="block text-sm mb-1">Tipo</label><InputText v-model="form.type" class="w-full" /></div>
        <div><label class="block text-sm mb-1">Slot ID</label><InputText v-model="form.slot_id" class="w-full" /></div>
        <div><label class="block text-sm mb-1">Lugar</label><InputText v-model="form.place_label" class="w-full" /></div>
        <div><label class="block text-sm mb-1">Inicio</label><InputText v-model="form.starts_at" type="datetime-local" class="w-full" /></div>
        <div><label class="block text-sm mb-1">Fin</label><InputText v-model="form.ends_at" type="datetime-local" class="w-full" /></div>
        <div class="md:col-span-2"><label class="block text-sm mb-1">Descripción</label><InputText v-model="form.description" class="w-full" /></div>
        <label class="flex items-center gap-2 border rounded px-3 py-2 text-sm"><input v-model="form.is_active" type="checkbox" /> Activo</label>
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
  color: #dc2626;
}

.view-heading {
  margin: 0;
  font-size: 1.05rem;
  font-weight: 800;
  color: #0f172a;
}
</style>
