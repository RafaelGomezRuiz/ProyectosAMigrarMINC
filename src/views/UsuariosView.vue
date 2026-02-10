<script setup>
import { ref, onMounted, computed } from 'vue'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'

import { useUsersStore } from '../stores/usersStore'
import { useDepartmentsStore } from '../stores/departmentsStore'
import { useAuthStore } from '../stores/authStore'

// PrimeVue
import Card from 'primevue/card'
import Toolbar from 'primevue/toolbar'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import DataTable from 'primevue/datatable'
import Column from 'primevue/column'
import Dialog from 'primevue/dialog'
import Tag from 'primevue/tag'
import ProgressSpinner from 'primevue/progressspinner'
import Dropdown from 'primevue/dropdown'
import InputSwitch from 'primevue/inputswitch'

const toast = useToast()
const confirm = useConfirm()

const usersStore = useUsersStore()
const deptStore = useDepartmentsStore()
const authStore = useAuthStore()

// ✅ Permiso real para ver/agregar/editar usuarios
const canManageUsersUI = computed(() => authStore.isAdmin || authStore.canAddUsers)

// --- UI modal ---
const showUserModal = ref(false)
const isEditing = ref(false)

const showPwdModal = ref(false)
const pwdForm = ref({
  id: null,
  password: '',
  password_confirmation: '',
})

// Form (ya con nuevos campos)
const userForm = ref({
  id: null,
  name: '',
  email: '',
  role: 'supervisor',
  department_id: null,
  is_head: false,
  can_view_general_poa: false,
})

const roles = [
  { label: 'Administrador', value: 'admin' },
  { label: 'Supervisor', value: 'supervisor' },
]

// Departments options
const departmentOptions = computed(() =>
  (deptStore.departments || []).map((d) => ({
    label: `${d.name} (${d.code})`,
    value: d.id,
    raw: d,
  }))
)

const roleSeverity = (role) => (role === 'admin' ? 'primary' : 'info')

// ✅ Solo admin puede cambiar: role/department/is_head/can_view_general_poa
const canEditAdminFields = computed(() => authStore.isAdmin)

function openNewUser() {
  if (!canManageUsersUI.value) return

  isEditing.value = false
  userForm.value = {
    id: null,
    name: '',
    email: '',
    role: 'supervisor',

    // admin elige dept; titular queda fijo al suyo
    department_id: authStore.isAdmin ? null : (authStore.user?.department_id ?? null),

    is_head: false,
    can_view_general_poa: false,
  }
  showUserModal.value = true
}

function openEditUser(u) {
  if (!canManageUsersUI.value) return

  isEditing.value = true
  userForm.value = {
    id: u.id,
    name: u.name,
    email: u.email,
    role: u.role ?? 'supervisor',
    department_id: u.department_id ?? null,
    is_head: !!u.is_head,
    can_view_general_poa: !!u.can_view_general_poa,
  }
  showUserModal.value = true
}

function openPwdModal(u) {
  if (!canManageUsersUI.value) return
  pwdForm.value = { id: u.id, password: '', password_confirmation: '' }
  showPwdModal.value = true
}

// --- DataTable events ---
function onPageChange(evt) {
  usersStore.setPagingFromEvent(evt)
  usersStore.fetchUsuarios().catch(() => {
    toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudieron cargar los usuarios.', life: 3000 })
  })
}

function doSearch() {
  usersStore.resetPaging()
  usersStore.fetchUsuarios().catch(() => {
    toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudieron cargar los usuarios.', life: 3000 })
  })
}

function clearSearch() {
  usersStore.search = ''
  usersStore.resetPaging()
  usersStore.fetchUsuarios().catch(() => {
    toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudieron cargar los usuarios.', life: 3000 })
  })
}

async function saveUsuario() {
  try {
    const payload = {
      name: userForm.value.name,
      email: userForm.value.email,

      // backend espera role + department_id + flags
      role: userForm.value.role,
      department_id: userForm.value.department_id,
      is_head: userForm.value.is_head,
      can_view_general_poa: userForm.value.can_view_general_poa,
    }

    if (isEditing.value) {
      await usersStore.updateUsuario(userForm.value.id, payload)
      toast.add({ severity: 'success', summary: 'Actualizado', detail: 'Usuario actualizado correctamente.', life: 2500 })
    } else {
      const pwd = prompt('Asigne una contraseña inicial (mínimo 8 caracteres):')
      if (!pwd || pwd.length < 8) {
        toast.add({ severity: 'warn', summary: 'Cancelado', detail: 'No se creó el usuario (contraseña inválida).', life: 2500 })
        return
      }
      await usersStore.createUsuario({
        ...payload,
        password: pwd,
        password_confirmation: pwd,
      })
      toast.add({ severity: 'success', summary: 'Creado', detail: 'Usuario creado correctamente.', life: 2500 })
    }

    showUserModal.value = false
    await usersStore.fetchUsuarios()
  } catch (e) {
    const msg =
      e?.response?.data?.errors
        ? Object.values(e.response.data.errors).flat().join(' ')
        : e?.response?.data?.message || 'Error al guardar el usuario.'
    toast.add({ severity: 'error', summary: 'Error', detail: msg, life: 5000 })
  }
}

async function changePassword() {
  try {
    if (!pwdForm.value.password || pwdForm.value.password.length < 8) {
      toast.add({ severity: 'warn', summary: 'Inválido', detail: 'La contraseña debe tener al menos 8 caracteres.', life: 2500 })
      return
    }
    if (pwdForm.value.password !== pwdForm.value.password_confirmation) {
      toast.add({ severity: 'warn', summary: 'Inválido', detail: 'Las contraseñas no coinciden.', life: 2500 })
      return
    }

    await usersStore.changePassword(pwdForm.value.id, {
      password: pwdForm.value.password,
      password_confirmation: pwdForm.value.password_confirmation,
    })

    toast.add({ severity: 'success', summary: 'Listo', detail: 'Contraseña actualizada.', life: 2500 })
    showPwdModal.value = false
  } catch (e) {
    const msg =
      e?.response?.data?.errors
        ? Object.values(e.response.data.errors).flat().join(' ')
        : e?.response?.data?.message || 'No se pudo actualizar la contraseña.'
    toast.add({ severity: 'error', summary: 'Error', detail: msg, life: 5000 })
  }
}

function confirmDelete(u) {
  confirm.require({
    message: `¿Eliminar al usuario "${u.name}"?`,
    header: 'Confirmación',
    icon: 'pi pi-exclamation-triangle',
    acceptClass: 'p-button-danger',
    acceptLabel: 'Sí, eliminar',
    rejectLabel: 'Cancelar',
    accept: async () => {
      try {
        await usersStore.deleteUsuario(u.id)
        toast.add({ severity: 'warn', summary: 'Eliminado', detail: 'Usuario eliminado.', life: 2500 })

        if (usersStore.usuarios.length === 1 && usersStore.page > 1) {
          usersStore.page -= 1
          usersStore.first = (usersStore.page - 1) * usersStore.rows
        }

        await usersStore.fetchUsuarios()
      } catch (e) {
        const msg = e?.response?.data?.message || 'No se pudo eliminar el usuario.'
        toast.add({ severity: 'error', summary: 'Error', detail: msg, life: 4000 })
      }
    },
  })
}

onMounted(async () => {
  try {
    // ✅ departamentos solo si puede gestionar usuarios (admin o titular)
    if (canManageUsersUI.value) await deptStore.fetchDepartments()
    await usersStore.fetchUsuarios()
  } catch (e) {
    toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo inicializar la pantalla.', life: 4000 })
  }
})
</script>

<template>
  <Card class="bg-white shadow-sm border-0">
    <template #title>
      <div class="flex items-center justify-between">
        <h2 class="text-xl font-bold text-gray-900">Gestión de Usuarios</h2>
        <div v-if="!canManageUsersUI" class="text-xs text-gray-500">
          Solo el titular o administrador puede gestionar usuarios.
        </div>
      </div>
    </template>

    <template #content>
      <Toolbar class="mb-4 bg-gray-50 border-gray-200 rounded-lg">
        <template #start>
          <div class="flex items-center gap-2">
            <InputText v-model="usersStore.search" placeholder="Buscar por nombre, email o rol" @keyup.enter="doSearch" />
            <Button icon="pi pi-search" label="Buscar" class="p-button-secondary" @click="doSearch" />
            <Button icon="pi pi-times" label="Limpiar" class="p-button-text" @click="clearSearch" />
          </div>
        </template>

        <template #end>
          <Button
            v-if="canManageUsersUI"
            label="Nuevo Usuario"
            icon="pi pi-user-plus"
            class="p-button-primary"
            @click="openNewUser"
          />
        </template>
      </Toolbar>

      <div v-if="usersStore.isLoading" class="flex justify-center items-center py-10">
        <ProgressSpinner />
      </div>

      <DataTable
        v-else
        :value="usersStore.usuarios"
        :paginator="true"
        :rows="usersStore.rows"
        :first="usersStore.first"
        :totalRecords="usersStore.totalRecords"
        lazy
        @page="onPageChange"
        responsiveLayout="scroll"
        class="p-datatable-sm"
        stripedRows
      >
        <Column field="id" header="ID" style="width: 80px" sortable />
        <Column field="name" header="Nombre" sortable />
        <Column field="email" header="Email" sortable />

        <Column header="Departamento" sortable>
          <template #body="{ data }">
            <span class="text-sm">{{ data.department?.name || '—' }}</span>
          </template>
        </Column>

        <Column field="role" header="Rol" sortable>
          <template #body="{ data }">
            <Tag :value="data.role" :severity="roleSeverity(data.role)" rounded />
          </template>
        </Column>

        <Column header="Titular" style="width: 110px">
          <template #body="{ data }">
            <Tag :value="data.is_head ? 'Sí' : 'No'" :severity="data.is_head ? 'success' : 'secondary'" rounded />
          </template>
        </Column>

        <Column header="POA General" style="width: 130px">
          <template #body="{ data }">
            <Tag
              :value="data.can_view_general_poa ? 'Sí' : 'No'"
              :severity="data.can_view_general_poa ? 'success' : 'secondary'"
              rounded
            />
          </template>
        </Column>

        <!-- ✅ ACCIONES: mostrar si puede gestionar -->
        <Column v-if="canManageUsersUI" header="Acciones" style="width: 260px">
          <template #body="{ data }">
            <div class="flex gap-2">
              <Button icon="pi pi-pencil" class="p-button-text p-button-sm" v-tooltip.top="'Editar'" @click="openEditUser(data)" />
              <Button
                icon="pi pi-key"
                class="p-button-text p-button-sm p-button-secondary"
                v-tooltip.top="'Cambiar contraseña'"
                @click="openPwdModal(data)"
              />
              <!-- ✅ eliminar solo admin -->
              <Button
                v-if="authStore.isAdmin"
                icon="pi pi-trash"
                class="p-button-text p-button-sm p-button-danger"
                v-tooltip.top="'Eliminar'"
                @click="confirmDelete(data)"
              />
            </div>
          </template>
        </Column>

        <template #empty>
          <div class="text-center py-10">
            <i class="pi pi-users text-4xl text-gray-300 mb-2"></i>
            <p class="text-gray-500">No hay usuarios registrados.</p>
          </div>
        </template>
      </DataTable>
    </template>
  </Card>

  <!-- Modal Crear/Editar Usuario -->
  <Dialog v-model:visible="showUserModal" :header="isEditing ? 'Editar Usuario' : 'Nuevo Usuario'" modal class="w-full max-w-lg">
    <div class="p-fluid space-y-4 pt-2">
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Nombre</label>
        <InputText v-model.trim="userForm.name" class="w-full" />
      </div>

      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
        <InputText v-model.trim="userForm.email" type="email" class="w-full" />
      </div>

      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Departamento</label>
        <Dropdown
          v-model="userForm.department_id"
          :options="departmentOptions"
          optionLabel="label"
          optionValue="value"
          class="w-full"
          :disabled="!canEditAdminFields"
          placeholder="Seleccione un departamento"
          showClear
        />
        <small v-if="!canEditAdminFields" class="text-gray-500">
          El titular solo puede crear/editar usuarios dentro de su departamento (controlado por el backend).
        </small>
      </div>

      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Rol</label>
        <Dropdown
          v-model="userForm.role"
          :options="roles"
          optionLabel="label"
          optionValue="value"
          class="w-full"
          :disabled="!canEditAdminFields"
        />
      </div>

      <div class="flex items-center justify-between border rounded-lg p-3">
        <div>
          <div class="font-medium">Titular (firma)</div>
          <div class="text-xs text-gray-500">Solo puede existir 1 titular por departamento.</div>
        </div>
        <InputSwitch v-model="userForm.is_head" :disabled="!canEditAdminFields || !userForm.department_id" />
      </div>

      <div class="flex items-center justify-between border rounded-lg p-3">
        <div>
          <div class="font-medium">Ver POA General</div>
          <div class="text-xs text-gray-500">Solo algunos usuarios de Planificación y Desarrollo.</div>
        </div>
        <InputSwitch v-model="userForm.can_view_general_poa" :disabled="!canEditAdminFields || !userForm.department_id" />
      </div>
    </div>

    <template #footer>
      <Button label="Cancelar" icon="pi pi-times" class="p-button-text" @click="showUserModal = false" />
      <Button label="Guardar" icon="pi pi-check" class="p-button-primary" @click="saveUsuario" />
    </template>
  </Dialog>

  <!-- Modal Cambiar Contraseña -->
  <Dialog v-model:visible="showPwdModal" header="Cambiar Contraseña" modal class="w-full max-w-md">
    <div class="p-fluid space-y-4 pt-2">
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Nueva contraseña</label>
        <InputText v-model.trim="pwdForm.password" type="password" class="w-full" autocomplete="new-password" />
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Confirmar contraseña</label>
        <InputText v-model.trim="pwdForm.password_confirmation" type="password" class="w-full" autocomplete="new-password" />
      </div>
    </div>
    <template #footer>
      <Button label="Cancelar" icon="pi pi-times" class="p-button-text" @click="showPwdModal = false" />
      <Button label="Actualizar" icon="pi pi-check" class="p-button-primary" @click="changePassword" />
    </template>
  </Dialog>
</template>
