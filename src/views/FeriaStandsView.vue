<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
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
const filters = reactive({ fair_id: null, pavilion_id: null, search: '' })
const form = reactive({ id: null, fair_id: null, pavilion_id: null, name: '', code: '', type: '', description: '', latitude: '', longitude: '' })

const fairOptions = computed(() => store.fairs.map(f => ({ label: `${f.name} (${f.code})`, value: f.id })))
const pavilionOptions = computed(() => store.pavilions.filter(p => !form.fair_id || Number(p.fair_id) === Number(form.fair_id)).map(p => ({ label: `${p.name} (${p.code})`, value: p.id })))
watch(() => form.fair_id, () => { if (form.pavilion_id && !pavilionOptions.value.some(p => p.value === form.pavilion_id)) form.pavilion_id = null })

function resetForm(){ Object.assign(form,{id:null,fair_id:filters.fair_id,pavilion_id:filters.pavilion_id,name:'',code:'',type:'',description:'',latitude:'',longitude:''}); localError.value='' }
function openCreate(){ if(!canManage.value) return; store.clearMessages(); mode.value='create'; resetForm(); visible.value=true }
function openEdit(row){ if(!canManage.value) return; store.clearMessages(); mode.value='edit'; resetForm(); Object.assign(form,{...row, latitude: row.latitude ?? '', longitude: row.longitude ?? ''}); visible.value=true }
async function load(){ try { await Promise.allSettled([store.fetchFairs(), store.fetchPavilions({ fair_id: filters.fair_id || undefined }), store.fetchStands({ fair_id: filters.fair_id || undefined, pavilion_id: filters.pavilion_id || undefined, search: filters.search || undefined })]) } catch {} }
async function save(){ if(!canManage.value){ localError.value='No tienes permiso para gestionar stands.'; return } localError.value=''; if(!form.fair_id||!form.name||!form.code){ localError.value='Feria, nombre y código son obligatorios.'; return } const payload={fair_id:Number(form.fair_id), pavilion_id: form.pavilion_id ? Number(form.pavilion_id) : null, name:form.name, code:form.code, type:form.type || null, description:form.description || null, latitude: form.latitude === '' ? null : Number(form.latitude), longitude: form.longitude === '' ? null : Number(form.longitude)}; try{ if(mode.value==='create') await store.createStand(payload); else await store.updateStand(form.id,payload); visible.value=false; await load(); }catch{} }
async function removeRow(row){ if(!canManage.value) return; if(!window.confirm(`Eliminar stand ${row.name}?`)) return; deletingId.value=row.id; try{ await store.deleteStand(row.id); await load(); }catch{} finally{ deletingId.value=null } }
onMounted(load)
</script>
<template>
  <div class="space-y-4">
    <Card class="view-shell">
      <template #title>Stands</template>
      <template #subtitle>Administra expositores, tipos de stand y relación con pabellones</template>
      <template #content>
        <div class="view-toolbar">
          <div>
            <p class="view-kicker">Ubicaciones</p>
            <h3 class="view-heading">Operación de stands</h3>
          </div>
          <Button v-if="canManage" label="Nuevo stand" icon="pi pi-plus" @click="openCreate" />
        </div>
        <div class="flex flex-col xl:flex-row gap-2 xl:items-center xl:justify-between mb-3">
          <div class="flex flex-wrap gap-2">
            <select v-model="filters.fair_id" class="border rounded px-3 py-2"><option :value="null">Todas las ferias</option><option v-for="f in store.fairs" :key="f.id" :value="f.id">{{ f.name }} ({{ f.code }})</option></select>
            <select v-model="filters.pavilion_id" class="border rounded px-3 py-2"><option :value="null">Todos los pabellones</option><option v-for="p in store.pavilions" :key="p.id" :value="p.id">{{ p.name }} ({{ p.code }})</option></select>
            <InputText v-model="filters.search" placeholder="Buscar stand" @keyup.enter="load" />
            <Button icon="pi pi-search" @click="load" :loading="store.loadingStands" />
          </div>
        </div>
        <Message v-if="store.error" severity="error" :closable="false" class="mb-3">{{ store.error }}</Message>
        <Message v-if="store.success" severity="success" :closable="false" class="mb-3">{{ store.success }}</Message>
        <DataTable :value="store.stands" paginator :rows="10" size="small" responsiveLayout="scroll">
          <Column field="id" header="ID" style="width:70px" />
          <Column header="Feria"><template #body="{data}">{{ data.fair?.code || data.fair_id }}</template></Column>
          <Column header="Pabellón"><template #body="{data}">{{ data.pavilion?.code || '—' }}</template></Column>
          <Column field="name" header="Stand" />
          <Column field="code" header="Código" />
          <Column field="type" header="Tipo" />
          <Column v-if="canManage" header="Acciones" style="width:220px"><template #body="{data}"><div class="flex gap-2"><Button size="small" outlined label="Editar" icon="pi pi-pencil" @click="openEdit(data)" /><Button size="small" outlined severity="danger" label="Eliminar" icon="pi pi-trash" :loading="deletingId===data.id" @click="removeRow(data)" /></div></template></Column>
        </DataTable>
      </template>
    </Card>
    <Dialog v-model:visible="visible" modal :header="mode==='create' ? 'Crear stand' : 'Editar stand'" :style="{ width:'52rem', maxWidth:'95vw' }">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div><label class="block text-sm mb-1">Feria</label><select v-model="form.fair_id" class="w-full border rounded px-3 py-2"><option :value="null" disabled>Selecciona una feria</option><option v-for="o in fairOptions" :key="o.value" :value="o.value">{{ o.label }}</option></select></div>
        <div><label class="block text-sm mb-1">Pabellón</label><select v-model="form.pavilion_id" class="w-full border rounded px-3 py-2"><option :value="null">Sin pabellón</option><option v-for="o in pavilionOptions" :key="o.value" :value="o.value">{{ o.label }}</option></select></div>
        <div><label class="block text-sm mb-1">Nombre</label><InputText v-model="form.name" class="w-full" /></div>
        <div><label class="block text-sm mb-1">Código</label><InputText v-model="form.code" class="w-full" /></div>
        <div><label class="block text-sm mb-1">Tipo</label><InputText v-model="form.type" class="w-full" placeholder="editorial, institución..." /></div>
        <div class="md:col-span-2"><label class="block text-sm mb-1">Descripción</label><InputText v-model="form.description" class="w-full" /></div>
        <div><label class="block text-sm mb-1">Latitud</label><InputText v-model="form.latitude" type="number" step="0.0000001" class="w-full" /></div>
        <div><label class="block text-sm mb-1">Longitud</label><InputText v-model="form.longitude" type="number" step="0.0000001" class="w-full" /></div>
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
  color: #1d4ed8;
}

.view-heading {
  margin: 0;
  font-size: 1.05rem;
  font-weight: 800;
  color: #0f172a;
}
</style>
