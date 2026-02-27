<script setup>
import { ref, onMounted } from 'vue';
import { useRolesStore } from '../stores/rolesStore';
import { useToast }      from 'primevue/usetoast';
import { useConfirm }    from 'primevue/useconfirm';

// PrimeVue
import Card            from 'primevue/card';
import Toolbar         from 'primevue/toolbar';
import Button          from 'primevue/button';
import InputText       from 'primevue/inputtext';
import Textarea        from 'primevue/textarea';
import DataTable       from 'primevue/datatable';
import Column          from 'primevue/column';
import Dialog          from 'primevue/dialog';
import Tag             from 'primevue/tag';
import ProgressSpinner from 'primevue/progressspinner';
import Badge           from 'primevue/badge';

const toast   = useToast();
const confirm = useConfirm();

const rolesStore = useRolesStore();

// ─── Estado del modal ────────────────────────────────────────────────────────
const showModal = ref(false);
const isEditing = ref(false);
const form      = ref({ id: null, name: '', slug: '', description: '' });

// ─── Badges de severidad ─────────────────────────────────────────────────────
const badgeSeverity = (slug) => {
  const map = { administrador: 'primary', basico: 'info' };
  return map[slug] ?? 'secondary';
};

const isSystemRole = (slug) => ['administrador', 'basico'].includes(slug);

// ─── CRUD ─────────────────────────────────────────────────────────────────────
async function loadRoles() {
  try {
    await rolesStore.fetchRoles();
  } catch {
    toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudieron cargar los roles.', life: 3000 });
  }
}

async function saveRole() {
  if (!form.value.name || !form.value.slug) {
    toast.add({ severity: 'warn', summary: 'Incompleto', detail: 'Nombre y slug son obligatorios.', life: 2500 });
    return;
  }
  try {
    if (isEditing.value) {
      await rolesStore.updateRole(form.value.id, {
        name:        form.value.name,
        slug:        form.value.slug,
        description: form.value.description,
      });
      toast.add({ severity: 'success', summary: 'Actualizado', detail: 'Rol actualizado.', life: 2500 });
    } else {
      await rolesStore.createRole({
        name:        form.value.name,
        slug:        form.value.slug,
        description: form.value.description,
      });
      toast.add({ severity: 'success', summary: 'Creado', detail: 'Rol creado correctamente.', life: 2500 });
    }
    showModal.value = false;
    await loadRoles();
  } catch (e) {
    const msg = e?.response?.data?.errors
      ? Object.values(e.response.data.errors).flat().join(' ')
      : e?.response?.data?.message || 'Error al guardar el rol.';
    toast.add({ severity: 'error', summary: 'Error', detail: msg, life: 5000 });
  }
}

function openNew() {
  isEditing.value = false;
  form.value = { id: null, name: '', slug: '', description: '' };
  showModal.value = true;
}

function openEdit(r) {
  isEditing.value = true;
  form.value = { id: r.id, name: r.name, slug: r.slug, description: r.description ?? '' };
  showModal.value = true;
}

function confirmDelete(r) {
  confirm.require({
    message:     `¿Eliminar el rol "${r.name}"?`,
    header:      'Confirmación',
    icon:        'pi pi-exclamation-triangle',
    acceptClass: 'p-button-danger',
    acceptLabel: 'Sí, eliminar',
    rejectLabel: 'Cancelar',
    accept: async () => {
      try {
        await rolesStore.deleteRole(r.id);
        toast.add({ severity: 'warn', summary: 'Eliminado', detail: 'Rol eliminado.', life: 2500 });
        await loadRoles();
      } catch (e) {
        const msg = e?.response?.data?.message || 'No se pudo eliminar el rol.';
        toast.add({ severity: 'error', summary: 'Error', detail: msg, life: 4000 });
      }
    },
  });
}

// ─── Auto-slug desde nombre ───────────────────────────────────────────────────
function onNameInput() {
  if (!isEditing.value) {
    form.value.slug = form.value.name
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-+|-+$/g, '');
  }
}

onMounted(loadRoles);
</script>

<template>
  <Card class="bg-white shadow-sm border-0">
    <template #title>
      <h2 class="text-xl font-bold text-gray-900">Gestión de Roles</h2>
    </template>

    <template #content>
      <Toolbar class="mb-4 bg-gray-50 border-gray-200 rounded-lg">
        <template #end>
          <Button label="Nuevo Rol" icon="pi pi-plus" class="p-button-primary" @click="openNew" />
        </template>
      </Toolbar>

      <div v-if="rolesStore.isLoading" class="flex justify-center items-center py-10">
        <ProgressSpinner />
      </div>

      <DataTable
        v-else
        :value="rolesStore.items"
        responsiveLayout="scroll"
        class="p-datatable-sm"
        stripedRows
      >
        <Column field="id"   header="ID"    style="width: 70px" />
        <Column field="name" header="Nombre" />
        <Column field="slug" header="Slug">
          <template #body="{ data }">
            <Tag :value="data.slug" :severity="badgeSeverity(data.slug)" rounded />
          </template>
        </Column>
        <Column field="description" header="Descripción" />
        <Column header="Usuarios">
          <template #body="{ data }">
            <Badge :value="String(data.users_count ?? 0)" severity="secondary" />
          </template>
        </Column>
        <Column header="Acciones" style="width: 140px">
          <template #body="{ data }">
            <div class="flex gap-1">
              <Button icon="pi pi-pencil" class="p-button-text p-button-sm"
                      v-tooltip.top="'Editar'" @click="openEdit(data)" />
              <Button icon="pi pi-trash"  class="p-button-text p-button-sm p-button-danger"
                      v-tooltip.top="isSystemRole(data.slug) ? 'Rol del sistema' : 'Eliminar'"
                      :disabled="isSystemRole(data.slug)"
                      @click="confirmDelete(data)" />
            </div>
          </template>
        </Column>

        <template #empty>
          <div class="text-center py-10">
            <i class="pi pi-tag text-4xl text-gray-300 mb-2"></i>
            <p class="text-gray-500">No hay roles definidos.</p>
          </div>
        </template>
      </DataTable>
    </template>
  </Card>

  <!-- Modal Crear/Editar Rol -->
  <Dialog v-model:visible="showModal"
          :header="isEditing ? 'Editar Rol' : 'Nuevo Rol'"
          modal class="w-full max-w-md">
    <div class="p-fluid space-y-4 pt-2">
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Nombre</label>
        <InputText v-model.trim="form.name" class="w-full" @input="onNameInput" />
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">
          Slug <span class="text-xs text-gray-400">(sólo minúsculas, números y guiones)</span>
        </label>
        <InputText v-model.trim="form.slug" class="w-full"
                   :disabled="isEditing && isSystemRole(form.slug)" />
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Descripción</label>
        <Textarea v-model.trim="form.description" rows="3" class="w-full" autoResize />
      </div>
    </div>
    <template #footer>
      <Button label="Cancelar" icon="pi pi-times" class="p-button-text"    @click="showModal = false" />
      <Button label="Guardar"  icon="pi pi-check" class="p-button-primary" @click="saveRole" />
    </template>
  </Dialog>
</template>
