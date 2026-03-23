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
import Tag from 'primevue/tag'

const authStore = useAuthStore()
const feriaStore = useFeriaBonusStore()

const search = ref('')
const savingId = ref(null)
const selectedRole = ref('ejecutor')
const permissionDraft = reactive({})

const roleOptions = [
  { label: 'Administrador', value: 'admin', summary: 'Control total del sistema de feria.' },
  { label: 'Supervisor', value: 'supervisor', summary: 'Supervisa operación y puede editar módulos autorizados.' },
  { label: 'Ejecutor', value: 'ejecutor', summary: 'Opera tareas del día a día con alcance limitado.' },
]

const moduleMatrix = [
  {
    key: 'home',
    label: 'Inicio',
    description: 'Dashboard y panel principal de feria.',
    read: ['feria.home.view'],
    write: [],
  },
  {
    key: 'map',
    label: 'Mapa',
    description: 'Ver el plano interactivo del recinto.',
    read: ['feria.map.view'],
    write: [],
  },
  {
    key: 'users',
    label: 'Usuarios',
    description: 'Consultar, registrar, editar y eliminar usuarios.',
    read: ['feria.users.view'],
    write: ['feria.users.create', 'feria.users.update', 'feria.users.delete'],
  },
  {
    key: 'security',
    label: 'Seguridad',
    description: 'Ver roles y asignar permisos o roles de feria.',
    read: ['feria.roles.view'],
    write: ['feria.users.roles.manage'],
  },
  {
    key: 'bonos',
    label: 'Bonos',
    description: 'Estado, historial, escaneo y puntos del bono libro.',
    read: ['feria.bonos.view', 'feria.bonos.status', 'feria.bonos.scans.view', 'feria.bonos.points.view'],
    write: ['feria.bonos.scan', 'feria.bonos.points.manage'],
  },
  {
    key: 'locations',
    label: 'Ubicaciones',
    description: 'Ferias, pabellones, stands y configuración espacial.',
    read: ['feria.locations.view'],
    write: ['feria.locations.manage'],
  },
]

const canManageRoles = computed(() => authStore.hasFeriaPermission('feria.users.roles.manage'))

async function load() {
  try {
    await Promise.all([feriaStore.fetchParticipants(search.value), feriaStore.fetchRolePermissions()])
    hydratePermissionDraft()
  } catch {}
}

function roleLabel(role) {
  return roleOptions.find((r) => r.value === role)?.label || role || 'ejecutor'
}

function rolePermissions(role) {
  return feriaStore.rolePermissions?.[role] || []
}

function hydratePermissionDraft() {
  for (const role of roleOptions.map((r) => r.value)) {
    permissionDraft[role] = [...rolePermissions(role)]
  }
}

function normalizePermissions(list) {
  return Array.from(new Set(list)).sort()
}

function hasAllPermissions(role, permissions) {
  const current = new Set(permissionDraft[role] || [])
  return permissions.every((permission) => current.has(permission))
}

function togglePermissions(role, permissions, checked) {
  const current = new Set(permissionDraft[role] || [])
  for (const permission of permissions) {
    if (checked) current.add(permission)
    else current.delete(permission)
  }
  permissionDraft[role] = normalizePermissions(Array.from(current))
}

function isReadChecked(role, module) {
  return hasAllPermissions(role, module.read)
}

function isWriteChecked(role, module) {
  return module.write.length > 0 && hasAllPermissions(role, module.write)
}

function onReadToggle(role, module, checked) {
  togglePermissions(role, module.read, checked)
  if (!checked && module.write.length) {
    togglePermissions(role, module.write, false)
  }
}

function onWriteToggle(role, module, checked) {
  if (checked) {
    togglePermissions(role, module.read, true)
  }
  togglePermissions(role, module.write, checked)
}

function activeModuleCount(role) {
  return moduleMatrix.filter((module) => isReadChecked(role, module) || isWriteChecked(role, module)).length
}

function editableModuleCount(role) {
  return moduleMatrix.filter((module) => isWriteChecked(role, module)).length
}

async function saveRolePermissions() {
  if (!canManageRoles.value) return
  try {
    await feriaStore.updateRolePermissions(selectedRole.value, permissionDraft[selectedRole.value] || [])
    hydratePermissionDraft()
  } catch {}
}

function roleSeverity(role) {
  if (role === 'admin') return 'danger'
  if (role === 'supervisor') return 'warn'
  return 'info'
}

async function changeRole(row, event) {
  const nextRole = event.target.value
  if (!nextRole || nextRole === (row.role || row.feria_role)) return
  savingId.value = row.id
  try {
    await feriaStore.updateParticipantRole(row.id, nextRole)
    await load()
  } catch {
    event.target.value = row.role || row.feria_role || 'ejecutor'
  } finally {
    savingId.value = null
  }
}

onMounted(load)
</script>

<template>
  <div class="space-y-4">
    <Card>
      <template #title>Roles y Accesos</template>
      <template #subtitle>Configura qué puede ver cada rol y si entra como lectura o editor</template>
      <template #content>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-3 mb-4">
          <div v-for="role in roleOptions" :key="role.value" class="rounded-xl border p-4 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-3">
              <strong>{{ role.label }}</strong>
              <Tag :value="role.value" :severity="roleSeverity(role.value)" />
            </div>
            <div class="mt-2 text-sm text-slate-600">{{ role.summary }}</div>
            <div class="mt-3 grid grid-cols-2 gap-2 text-xs">
              <div class="rounded-lg bg-slate-50 p-2">
                <div class="font-semibold text-slate-500">Lectura</div>
                <div class="text-slate-900">{{ activeModuleCount(role.value) }} módulos</div>
              </div>
              <div class="rounded-lg bg-slate-50 p-2">
                <div class="font-semibold text-slate-500">Editor</div>
                <div class="text-slate-900">{{ editableModuleCount(role.value) }} módulos</div>
              </div>
            </div>
            <Button class="mt-3" size="small" text :label="selectedRole === role.value ? 'Editando' : 'Editar acceso'" @click="selectedRole = role.value" />
          </div>
        </div>

        <Card class="mb-4">
          <template #title>Matriz de Acceso por Rol</template>
          <template #subtitle>Rol seleccionado: {{ roleLabel(selectedRole) }}</template>
          <template #content>
            <div v-if="!feriaStore.availablePermissions.length && !feriaStore.loadingRolePermissions" class="text-sm text-slate-500">
              No hay permisos cargados. Ejecuta migraciones y seeder de permisos de feria.
            </div>
            <div v-else class="overflow-x-auto">
              <table class="w-full border-collapse role-matrix">
                <thead>
                  <tr>
                    <th>Módulo</th>
                    <th>Acceso</th>
                    <th>Lectura</th>
                    <th>Editor</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="module in moduleMatrix" :key="module.key">
                    <td>
                      <div class="font-semibold text-slate-900">{{ module.label }}</div>
                      <div class="text-xs text-slate-500">{{ module.description }}</div>
                    </td>
                    <td class="text-sm text-slate-600">
                      {{ isWriteChecked(selectedRole, module) ? 'Editor' : isReadChecked(selectedRole, module) ? 'Lectura' : 'Sin acceso' }}
                    </td>
                    <td class="text-center">
                      <input
                        type="checkbox"
                        :checked="isReadChecked(selectedRole, module)"
                        :disabled="!canManageRoles || feriaStore.savingRolePermissions"
                        @change="onReadToggle(selectedRole, module, $event.target.checked)"
                      />
                    </td>
                    <td class="text-center">
                      <input
                        type="checkbox"
                        :checked="isWriteChecked(selectedRole, module)"
                        :disabled="!canManageRoles || feriaStore.savingRolePermissions || module.write.length === 0"
                        @change="onWriteToggle(selectedRole, module, $event.target.checked)"
                      />
                    </td>
                  </tr>
                </tbody>
              </table>
              <div class="mt-4 flex justify-end">
                <Button
                  label="Guardar acceso del rol"
                  icon="pi pi-save"
                  :disabled="!canManageRoles"
                  :loading="feriaStore.savingRolePermissions"
                  @click="saveRolePermissions"
                />
              </div>
            </div>
          </template>
        </Card>

        <div class="flex flex-col md:flex-row gap-2 md:items-center md:justify-between mb-3">
          <div class="flex gap-2 w-full md:max-w-2xl">
            <InputText v-model="search" class="w-full" placeholder="Buscar por nombre o email" @keyup.enter="load" />
            <Button icon="pi pi-search" :loading="feriaStore.loadingParticipants || feriaStore.loadingRolePermissions" @click="load" />
          </div>
          <Tag :value="canManageRoles ? 'Puede asignar roles' : 'Solo lectura'" :severity="canManageRoles ? 'success' : 'warn'" />
        </div>

        <Message v-if="feriaStore.error" severity="error" :closable="false" class="mb-3">{{ feriaStore.error }}</Message>
        <Message v-if="feriaStore.success" severity="success" :closable="false" class="mb-3">{{ feriaStore.success }}</Message>

        <DataTable :value="feriaStore.participants" paginator :rows="10" size="small" responsiveLayout="scroll">
          <Column field="id" header="ID" style="width: 70px" />
          <Column field="name" header="Nombre" />
          <Column field="email" header="Email" />
          <Column header="Rol actual" style="width: 160px">
            <template #body="{ data }">
              <Tag :value="data.feria_role || data.role || 'ejecutor'" :severity="roleSeverity(data.feria_role || data.role)" />
            </template>
          </Column>
          <Column header="Asignar rol" style="width: 220px">
            <template #body="{ data }">
              <div class="flex items-center gap-2">
                <select
                  class="w-full border rounded px-2 py-1"
                  :value="data.role || data.feria_role || 'ejecutor'"
                  :disabled="!canManageRoles || savingId === data.id || Number(authStore.user?.id) === Number(data.id)"
                  @change="changeRole(data, $event)"
                >
                  <option v-for="opt in roleOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                </select>
                <i v-if="savingId === data.id" class="pi pi-spin pi-spinner text-slate-500" />
              </div>
            </template>
          </Column>
          <Column header="Acceso efectivo">
            <template #body="{ data }">
              <div class="text-xs text-slate-600">
                {{ moduleMatrix.filter(module => (data.feria_permissions || []).some(permission => [...module.read, ...module.write].includes(permission))).map(module => module.label).slice(0, 4).join(', ') || 'Sin acceso' }}
                <span v-if="moduleMatrix.filter(module => (data.feria_permissions || []).some(permission => [...module.read, ...module.write].includes(permission))).length > 4">...</span>
              </div>
            </template>
          </Column>
        </DataTable>
      </template>
    </Card>
  </div>
</template>

<style scoped>
.role-matrix th,
.role-matrix td {
  border-bottom: 1px solid #e5e7eb;
  padding: 0.85rem 0.75rem;
  text-align: left;
  vertical-align: middle;
}

.role-matrix th {
  font-size: 0.78rem;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  color: #64748b;
  background: #f8fafc;
}
</style>
