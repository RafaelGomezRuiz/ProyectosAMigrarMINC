<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useAuthStore } from '@/stores/authStore'
import { useFeriaBonusStore } from '@/stores/feriaBonusStore'

import Card from 'primevue/card'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Message from 'primevue/message'
import DataTable from 'primevue/datatable'
import Column from 'primevue/column'
import Dialog from 'primevue/dialog'
import Tag from 'primevue/tag'

const authStore = useAuthStore()
const feriaStore = useFeriaBonusStore()
const search = ref('')
const visible = ref(false)
const saving = ref(false)
const deletingId = ref(null)
const mode = ref('create')
const localError = ref('')

const form = reactive({
  id: null,
  first_name: '',
  last_name: '',
  name: '',
  email: '',
  phone: '',
  avatar_url: '',
  bonus_status: 'PENDING',
  bonus_scan_count: 0,
  password: '',
  password_confirmation: '',
})

const statusOptions = ['PENDING', 'IN_PROGRESS', 'APPROVED', 'REJECTED']
const canCreate = computed(() => authStore.hasFeriaPermission('feria.users.create'))
const canUpdate = computed(() => authStore.hasFeriaPermission('feria.users.update'))
const canDelete = computed(() => authStore.hasFeriaPermission('feria.users.delete'))

function resetForm() {
  Object.assign(form, {
    id: null, first_name: '', last_name: '', name: '', email: '', phone: '', avatar_url: '',
    bonus_status: 'PENDING', bonus_scan_count: 0, password: '', password_confirmation: '',
  })
  localError.value = ''
}

function openCreate() {
  if (!canCreate.value) return
  feriaStore.clearMessages()
  mode.value = 'create'
  resetForm()
  visible.value = true
}

function openEdit(row) {
  if (!canUpdate.value) return
  feriaStore.clearMessages()
  mode.value = 'edit'
  resetForm()
  Object.assign(form, {
    id: row.id,
    first_name: row.first_name || '',
    last_name: row.last_name || '',
    name: row.name || '',
    email: row.email || '',
    phone: row.phone || '',
    avatar_url: row.avatar_url || '',
    bonus_status: row.bonus_status || 'PENDING',
    bonus_scan_count: Number(row.bonus_scan_count || 0),
  })
  visible.value = true
}

async function load() {
  try { await feriaStore.fetchParticipants(search.value) } catch {}
}

async function save() {
  if ((mode.value === 'create' && !canCreate.value) || (mode.value === 'edit' && !canUpdate.value)) {
    localError.value = 'No tienes permiso para guardar usuarios.'
    return
  }
  localError.value = ''
  feriaStore.clearMessages()

  if (!form.email) {
    localError.value = 'El email es obligatorio.'
    return
  }

  if (mode.value === 'create') {
    if (!form.password || !form.password_confirmation) {
      localError.value = 'Contraseña y confirmación son obligatorias.'
      return
    }
  }

  if ((mode.value === 'create' || form.password) && form.password !== form.password_confirmation) {
    localError.value = 'La confirmación de contraseña no coincide.'
    return
  }

  saving.value = true
  try {
    const payload = {
      first_name: form.first_name,
      last_name: form.last_name,
      name: form.name,
      email: form.email,
      phone: form.phone,
      avatar_url: form.avatar_url,
      bonus_status: form.bonus_status,
      bonus_scan_count: Number(form.bonus_scan_count || 0),
    }
    if (mode.value === 'create' || form.password) {
      payload.password = form.password
      payload.password_confirmation = form.password_confirmation
    }

    if (mode.value === 'create') await feriaStore.createParticipant(payload)
    else await feriaStore.updateParticipant(form.id, payload)

    visible.value = false
    await load()
  } catch {}
  finally { saving.value = false }
}

async function removeUser(row) {
  if (!canDelete.value) return
  if (!window.confirm(`Eliminar usuario ${row.name || row.email}?`)) return
  deletingId.value = row.id
  try {
    await feriaStore.deleteParticipant(row.id)
    await load()
  } catch {}
  finally { deletingId.value = null }
}

onMounted(load)
</script>

<template>
  <div class="space-y-4">
    <Card>
      <template #title>Usuarios</template>
      <template #subtitle>Feria del Libro del Cibao</template>
      <template #content>
        <div class="flex flex-col md:flex-row gap-2 md:items-center md:justify-between mb-3">
          <div class="flex gap-2 w-full md:max-w-2xl">
            <InputText v-model="search" class="w-full" placeholder="Buscar usuario por nombre, email, teléfono o QR" @keyup.enter="load" />
            <Button icon="pi pi-search" @click="load" :loading="feriaStore.loadingParticipants" />
          </div>
          <Button v-if="canCreate" label="Nuevo usuario" icon="pi pi-user-plus" @click="openCreate" />
        </div>

        <Message v-if="feriaStore.error" severity="error" :closable="false" class="mb-3">{{ feriaStore.error }}</Message>
        <Message v-if="feriaStore.success" severity="success" :closable="false" class="mb-3">{{ feriaStore.success }}</Message>

        <DataTable :value="feriaStore.participants" paginator :rows="10" size="small" responsiveLayout="scroll">
          <Column field="id" header="ID" style="width:70px" />
          <Column field="name" header="Nombre" />
          <Column field="email" header="Email" />
          <Column field="phone" header="Teléfono" />
          <Column header="Bono" style="width:150px">
            <template #body="{ data }"><Tag :value="data.bonus_status || 'PENDING'" /></template>
          </Column>
          <Column field="bonus_scan_count" header="Scans" style="width:90px" />
          <Column header="Acciones" style="width:220px">
            <template #body="{ data }">
              <div class="flex gap-2">
                <Button v-if="canUpdate" size="small" outlined label="Editar" icon="pi pi-pencil" @click="openEdit(data)" />
                <Button v-if="canDelete" size="small" outlined severity="danger" label="Eliminar" icon="pi pi-trash" :loading="deletingId === data.id" @click="removeUser(data)" />
              </div>
            </template>
          </Column>
        </DataTable>
      </template>
    </Card>

    <Dialog v-model:visible="visible" modal :header="mode === 'create' ? 'Crear usuario' : 'Editar usuario'" :style="{ width: '56rem', maxWidth: '95vw' }">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div><label class="block text-sm mb-1">Nombre</label><InputText v-model="form.first_name" class="w-full" /></div>
        <div><label class="block text-sm mb-1">Apellido</label><InputText v-model="form.last_name" class="w-full" /></div>
        <div class="md:col-span-2"><label class="block text-sm mb-1">Nombre completo</label><InputText v-model="form.name" class="w-full" /></div>
        <div><label class="block text-sm mb-1">Email</label><InputText v-model="form.email" type="email" class="w-full" /></div>
        <div><label class="block text-sm mb-1">Teléfono</label><InputText v-model="form.phone" class="w-full" /></div>
        <div class="md:col-span-2"><label class="block text-sm mb-1">Avatar URL</label><InputText v-model="form.avatar_url" class="w-full" /></div>
        <div><label class="block text-sm mb-1">Estado bono</label><select v-model="form.bonus_status" class="w-full border rounded px-3 py-2" :disabled="mode === 'edit' && !canUpdate"><option v-for="s in statusOptions" :key="s" :value="s">{{ s }}</option></select></div>
        <div><label class="block text-sm mb-1">Contador scans</label><InputText v-model="form.bonus_scan_count" type="number" min="0" max="255" class="w-full" :disabled="mode === 'edit' && !canUpdate" /></div>
        <div><label class="block text-sm mb-1">Contraseña {{ mode === 'edit' ? '(opcional)' : '' }}</label><InputText v-model="form.password" type="password" class="w-full" /></div>
        <div><label class="block text-sm mb-1">Confirmación contraseña</label><InputText v-model="form.password_confirmation" type="password" class="w-full" /></div>
      </div>
      <div class="mt-4 space-y-2">
        <Message v-if="localError" severity="error" :closable="false">{{ localError }}</Message>
        <Message v-if="feriaStore.error" severity="error" :closable="false">{{ feriaStore.error }}</Message>
      </div>
      <template #footer>
        <Button label="Cancelar" severity="secondary" text @click="visible = false" />
        <Button v-if="(mode === 'create' && canCreate) || (mode === 'edit' && canUpdate)" :label="mode === 'create' ? 'Crear' : 'Guardar'" icon="pi pi-save" :loading="saving" @click="save" />
      </template>
    </Dialog>
  </div>
</template>
