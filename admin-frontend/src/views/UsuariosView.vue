<script setup>
import { ref, computed, onMounted } from 'vue';
import { useUsersStore }  from '../stores/usersStore';
import { useRolesStore }  from '../stores/rolesStore';
import { useToast }       from 'primevue/usetoast';
import { useConfirm }     from 'primevue/useconfirm';

// PrimeVue
import Card            from 'primevue/card';
import Toolbar         from 'primevue/toolbar';
import Button          from 'primevue/button';
import InputText       from 'primevue/inputtext';
import DataTable       from 'primevue/datatable';
import Column          from 'primevue/column';
import Dialog          from 'primevue/dialog';
import Tag             from 'primevue/tag';
import ProgressSpinner from 'primevue/progressspinner';
import MultiSelect     from 'primevue/multiselect';
import Password        from 'primevue/password';

const toast   = useToast();
const confirm = useConfirm();

const usersStore = useUsersStore();
const rolesStore = useRolesStore();

// ─── Estado de paginación ───────────────────────────────────────────────────
const search = ref('');
const rows   = ref(10);
const page   = ref(1);
const first  = ref(0);

// ─── Modal usuario ──────────────────────────────────────────────────────────
const showUserModal = ref(false);
const isEditing     = ref(false);
const userForm      = ref({ id: null, name: '', email: '', roles: [], password: '', password_confirmation: '' });

// ─── Modal contraseña ───────────────────────────────────────────────────────
const showPwdModal = ref(false);
const pwdForm      = ref({ id: null, password: '', password_confirmation: '' });

// ─── Helpers ────────────────────────────────────────────────────────────────
const roleSeverity = (slug) => {
  const map = { administrador: 'primary', basico: 'info' };
  return map[slug] ?? 'secondary';
};

const roleOptions = computed(() =>
  rolesStore.items.map(r => ({ label: r.name, value: r.id }))
);

// ─── Carga de datos ─────────────────────────────────────────────────────────
async function loadUsers() {
  try {
    await usersStore.fetchUsers({ page: page.value, perPage: rows.value, search: search.value });
  } catch (e) {
    toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudieron cargar los usuarios.', life: 3000 });
  }
}

// ─── CRUD ────────────────────────────────────────────────────────────────────
async function saveUsuario() {
  if (!userForm.value.name || !userForm.value.email) {
    toast.add({ severity: 'warn', summary: 'Datos incompletos', detail: 'Nombre y email son obligatorios.', life: 2500 });
    return;
  }
  if (userForm.value.roles.length === 0) {
    toast.add({ severity: 'warn', summary: 'Sin roles', detail: 'Debe asignar al menos un rol.', life: 2500 });
    return;
  }
  try {
    if (isEditing.value) {
      const payload = {
        name:  userForm.value.name,
        email: userForm.value.email,
        roles: userForm.value.roles,
      };
      await usersStore.updateUser(userForm.value.id, payload);
      toast.add({ severity: 'success', summary: 'Actualizado', detail: 'Usuario actualizado.', life: 2500 });
    } else {
      if (!userForm.value.password || userForm.value.password.length < 8) {
        toast.add({ severity: 'warn', summary: 'Contraseña inválida', detail: 'Mínimo 8 caracteres.', life: 2500 });
        return;
      }
      if (userForm.value.password !== userForm.value.password_confirmation) {
        toast.add({ severity: 'warn', summary: 'Contraseñas distintas', detail: 'Las contraseñas no coinciden.', life: 2500 });
        return;
      }
      await usersStore.createUser({
        name:                  userForm.value.name,
        email:                 userForm.value.email,
        password:              userForm.value.password,
        password_confirmation: userForm.value.password_confirmation,
        roles:                 userForm.value.roles,
      });
      toast.add({ severity: 'success', summary: 'Creado', detail: 'Usuario creado correctamente.', life: 2500 });
    }
    showUserModal.value = false;
    await loadUsers();
  } catch (e) {
    const msg = e?.response?.data?.errors
      ? Object.values(e.response.data.errors).flat().join(' ')
      : e?.response?.data?.message || 'Error al guardar el usuario.';
    toast.add({ severity: 'error', summary: 'Error de validación', detail: msg, life: 5000 });
  }
}

function openNewUser() {
  isEditing.value = false;
  userForm.value  = { id: null, name: '', email: '', roles: [], password: '', password_confirmation: '' };
  showUserModal.value = true;
}

function openEditUser(u) {
  isEditing.value = true;
  userForm.value  = {
    id:                    u.id,
    name:                  u.name,
    email:                 u.email,
    roles:                 (u.roles ?? []).map(r => r.id),
    password:              '',
    password_confirmation: '',
  };
  showUserModal.value = true;
}

function openPwdModal(u) {
  pwdForm.value = { id: u.id, password: '', password_confirmation: '' };
  showPwdModal.value = true;
}

async function changePassword() {
  if (!pwdForm.value.password || pwdForm.value.password.length < 8) {
    toast.add({ severity: 'warn', summary: 'Inválido', detail: 'Mínimo 8 caracteres.', life: 2500 });
    return;
  }
  if (pwdForm.value.password !== pwdForm.value.password_confirmation) {
    toast.add({ severity: 'warn', summary: 'Inválido', detail: 'Las contraseñas no coinciden.', life: 2500 });
    return;
  }
  try {
    await usersStore.changePassword(pwdForm.value.id, pwdForm.value.password, pwdForm.value.password_confirmation);
    toast.add({ severity: 'success', summary: 'Listo', detail: 'Contraseña actualizada.', life: 2500 });
    showPwdModal.value = false;
  } catch (e) {
    const msg = e?.response?.data?.message || 'No se pudo actualizar la contraseña.';
    toast.add({ severity: 'error', summary: 'Error', detail: msg, life: 5000 });
  }
}

function confirmDelete(u) {
  confirm.require({
    message:      `¿Eliminar al usuario "${u.name}"?`,
    header:       'Confirmación',
    icon:         'pi pi-exclamation-triangle',
    acceptClass:  'p-button-danger',
    acceptLabel:  'Sí, eliminar',
    rejectLabel:  'Cancelar',
    accept: async () => {
      try {
        await usersStore.deleteUser(u.id);
        toast.add({ severity: 'warn', summary: 'Eliminado', detail: 'Usuario eliminado.', life: 2500 });
        if (usersStore.items.length === 1 && page.value > 1) {
          page.value  -= 1;
          first.value  = (page.value - 1) * rows.value;
        }
        await loadUsers();
      } catch (e) {
        const msg = e?.response?.data?.message || 'No se pudo eliminar el usuario.';
        toast.add({ severity: 'error', summary: 'Error', detail: msg, life: 4000 });
      }
    },
  });
}

// ─── Paginación server-side ─────────────────────────────────────────────────
function onPageChange(evt) {
  first.value = evt.first;
  rows.value  = evt.rows;
  page.value  = Math.floor(evt.first / evt.rows) + 1;
  loadUsers();
}

function doSearch() {
  page.value  = 1;
  first.value = 0;
  loadUsers();
}

function clearSearch() {
  search.value = '';
  page.value   = 1;
  first.value  = 0;
  loadUsers();
}

onMounted(async () => {
  await Promise.all([
    rolesStore.fetchRoles(),
    loadUsers()
  ]);
});
</script>

<template>
  <Card class="bg-white shadow-sm border-0">
    <template #title>
      <h2 class="text-xl font-bold text-gray-900">Gestión de Usuarios</h2>
    </template>

    <template #content>
      <Toolbar class="mb-4 bg-gray-50 border-gray-200 rounded-lg">
        <template #start>
          <div class="flex items-center gap-2">
            <InputText v-model="search" placeholder="Buscar por nombre, email o rol" @keyup.enter="doSearch" />
            <Button icon="pi pi-search" label="Buscar"  class="p-button-secondary" @click="doSearch" />
            <Button icon="pi pi-times"  label="Limpiar" class="p-button-text"       @click="clearSearch" />
          </div>
        </template>
        <template #end>
          <Button label="Nuevo Usuario" icon="pi pi-user-plus" class="p-button-primary" @click="openNewUser" />
        </template>
      </Toolbar>

      <!-- Spinner de carga -->
      <div v-if="usersStore.isLoading" class="flex justify-center items-center py-10">
        <ProgressSpinner />
      </div>

      <DataTable
        v-else
        :value="usersStore.items"
        :paginator="true"
        :rows="rows"
        :first="first"
        :totalRecords="usersStore.totalRecords"
        lazy
        @page="onPageChange"
        responsiveLayout="scroll"
        class="p-datatable-sm"
        stripedRows
      >
        <Column field="id"    header="ID"     style="width: 70px" sortable />
        <Column field="name"  header="Nombre" sortable />
        <Column field="email" header="Email"  sortable />
        <Column header="Roles">
          <template #body="{ data }">
            <div class="flex flex-wrap gap-1">
              <Tag
                v-for="r in (data.roles ?? [])"
                :key="r.id"
                :value="r.name"
                :severity="roleSeverity(r.slug)"
                rounded
              />
              <span v-if="!data.roles?.length" class="text-gray-400 text-sm italic">Sin roles</span>
            </div>
          </template>
        </Column>
        <Column header="Acciones" style="width: 180px">
          <template #body="{ data }">
            <div class="flex gap-1">
              <Button icon="pi pi-pencil" class="p-button-text p-button-sm"
                      v-tooltip.top="'Editar'" @click="openEditUser(data)" />
              <Button icon="pi pi-key"    class="p-button-text p-button-sm p-button-secondary"
                      v-tooltip.top="'Cambiar contraseña'" @click="openPwdModal(data)" />
              <Button icon="pi pi-trash"  class="p-button-text p-button-sm p-button-danger"
                      v-tooltip.top="'Eliminar'" @click="confirmDelete(data)" />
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

  <!-- ── Modal Crear / Editar Usuario ─────────────────────────────────────── -->
  <Dialog v-model:visible="showUserModal"
          :header="isEditing ? 'Editar Usuario' : 'Nuevo Usuario'"
          modal class="w-full max-w-lg">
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
        <label class="block text-sm font-medium text-gray-700 mb-1">Roles</label>
        <MultiSelect
          v-model="userForm.roles"
          :options="roleOptions"
          optionLabel="label"
          optionValue="value"
          placeholder="Seleccionar roles..."
          class="w-full"
          display="chip"
        />
      </div>
      <!-- Contraseña sólo al crear -->
      <template v-if="!isEditing">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Contraseña</label>
          <Password v-model="userForm.password" class="w-full" toggleMask :feedback="false" inputClass="w-full" />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Confirmar contraseña</label>
          <Password v-model="userForm.password_confirmation" class="w-full" toggleMask :feedback="false" inputClass="w-full" />
        </div>
      </template>
    </div>
    <template #footer>
      <Button label="Cancelar" icon="pi pi-times" class="p-button-text"    @click="showUserModal = false" />
      <Button label="Guardar"  icon="pi pi-check" class="p-button-primary" @click="saveUsuario" />
    </template>
  </Dialog>

  <!-- ── Modal Cambiar Contraseña ─────────────────────────────────────────── -->
  <Dialog v-model:visible="showPwdModal" header="Cambiar Contraseña" modal class="w-full max-w-md">
    <div class="p-fluid space-y-4 pt-2">
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Nueva contraseña</label>
        <Password v-model="pwdForm.password" class="w-full" toggleMask :feedback="false" inputClass="w-full"
                  autocomplete="new-password" />
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Confirmar contraseña</label>
        <Password v-model="pwdForm.password_confirmation" class="w-full" toggleMask :feedback="false" inputClass="w-full"
                  autocomplete="new-password" />
      </div>
    </div>
    <template #footer>
      <Button label="Cancelar"   icon="pi pi-times" class="p-button-text"    @click="showPwdModal = false" />
      <Button label="Actualizar" icon="pi pi-check" class="p-button-primary" @click="changePassword" />
    </template>
  </Dialog>
</template>
