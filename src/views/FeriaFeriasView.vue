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
import Tag from 'primevue/tag'

const authStore = useAuthStore()
const store = useFeriaLocationsStore()
const canManage = computed(() => authStore.hasFeriaPermission('feria.locations.manage'))
const visible = ref(false)
const mode = ref('create')
const localError = ref('')
const deletingId = ref(null)
const form = reactive({ id: null, name: '', code: '', starts_on: '', ends_on: '', is_active: true })

function resetForm() { Object.assign(form, { id: null, name: '', code: '', starts_on: '', ends_on: '', is_active: true }); localError.value = '' }
function openCreate(){ if(!canManage.value) return; store.clearMessages(); mode.value='create'; resetForm(); visible.value=true }
function openEdit(row){ if(!canManage.value) return; store.clearMessages(); mode.value='edit'; resetForm(); Object.assign(form,{...row, starts_on:String(row.starts_on||'').slice(0,10), ends_on:String(row.ends_on||'').slice(0,10), is_active:!!row.is_active}); visible.value=true }
async function load(){ try { await store.fetchFairs() } catch {} }
async function save(){ if(!canManage.value){ localError.value='No tienes permiso para gestionar ferias.'; return } localError.value=''; if(!form.name||!form.code||!form.starts_on||!form.ends_on){ localError.value='Completa nombre, código y fechas.'; return } if(form.ends_on < form.starts_on){ localError.value='La fecha final no puede ser menor a la inicial.'; return } const payload={name:form.name,code:form.code,starts_on:form.starts_on,ends_on:form.ends_on,is_active:!!form.is_active}; try { if(mode.value==='create') await store.createFair(payload); else await store.updateFair(form.id,payload); visible.value=false; await load(); } catch {} }
async function removeRow(row){ if(!canManage.value) return; if(!window.confirm(`Eliminar feria ${row.name}?`)) return; deletingId.value=row.id; try{ await store.deleteFair(row.id); await load(); }catch{} finally{ deletingId.value=null } }
onMounted(load)
</script>
<template>
  <div class="space-y-4">
    <Card class="view-shell">
      <template #title>Ferias</template>
      <template #subtitle>Configura temporadas, fechas activas y base operativa del recinto</template>
      <template #content>
        <div class="view-toolbar">
          <div>
            <p class="view-kicker">Ubicaciones</p>
            <h3 class="view-heading">Administración de ferias</h3>
          </div>
          <Button v-if="canManage" label="Nueva feria" icon="pi pi-plus" @click="openCreate" />
        </div>
        <Message v-if="store.error" severity="error" :closable="false" class="mb-3">{{ store.error }}</Message>
        <Message v-if="store.success" severity="success" :closable="false" class="mb-3">{{ store.success }}</Message>
        <DataTable :value="store.fairs" paginator :rows="10" size="small" responsiveLayout="scroll">
          <Column field="id" header="ID" style="width:70px" />
          <Column field="name" header="Nombre" />
          <Column field="code" header="Código" />
          <Column field="starts_on" header="Inicio" />
          <Column field="ends_on" header="Fin" />
          <Column header="Estado" style="width:120px"><template #body="{data}"><Tag :severity="data.is_active ? 'success':'danger'" :value="data.is_active ? 'Activa':'Inactiva'" /></template></Column>
          <Column v-if="canManage" header="Acciones" style="width:220px"><template #body="{data}"><div class="flex gap-2"><Button size="small" outlined label="Editar" icon="pi pi-pencil" @click="openEdit(data)" /><Button size="small" outlined severity="danger" label="Eliminar" icon="pi pi-trash" :loading="deletingId===data.id" @click="removeRow(data)" /></div></template></Column>
        </DataTable>
      </template>
    </Card>
    <Dialog v-model:visible="visible" modal :header="mode==='create' ? 'Crear feria' : 'Editar feria'" :style="{ width:'42rem', maxWidth:'95vw' }">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="md:col-span-2"><label class="block text-sm mb-1">Nombre</label><InputText v-model="form.name" class="w-full" /></div>
        <div><label class="block text-sm mb-1">Código</label><InputText v-model="form.code" class="w-full" /></div>
        <label class="flex items-center gap-2 border rounded px-3 py-2 text-sm"><input v-model="form.is_active" type="checkbox" /> Activa</label>
        <div><label class="block text-sm mb-1">Fecha inicio</label><InputText v-model="form.starts_on" type="date" class="w-full" /></div>
        <div><label class="block text-sm mb-1">Fecha fin</label><InputText v-model="form.ends_on" type="date" class="w-full" /></div>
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
  color: #b45309;
}

.view-heading {
  margin: 0;
  font-size: 1.05rem;
  font-weight: 800;
  color: #0f172a;
}
</style>
