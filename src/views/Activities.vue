  <script setup>
  import { ref, onMounted, watch } from 'vue';
  import apiClient from '../api/axios';
  import { useGeographyStore } from '../stores/geographyStore';

  import { useToast } from 'primevue/usetoast';
  import { useConfirm } from 'primevue/useconfirm';

  /* PrimeVue Components */
  import Button from 'primevue/button';
  import Card from 'primevue/card';
  import DataTable from 'primevue/datatable';
  import Column from 'primevue/column';
  import Dialog from 'primevue/dialog';
  import InputText from 'primevue/inputtext';
  import Dropdown from 'primevue/dropdown';
  import Calendar from 'primevue/calendar';
  import ProgressSpinner from 'primevue/progressspinner';
  import Toolbar from 'primevue/toolbar';

  const toast = useToast();
  const confirm = useConfirm();
  const geography = useGeographyStore();

  /* ===============================
            STATE
  =============================== */
  const activities = ref([]);
  const products = ref([]);

  const selectedRegionId = ref(null);
  const selectedProvinceId = ref(null);
  const isHydratingLocation = ref(false);

  const search = ref('');
  const filterProduct = ref('');

  const isLoading = ref(true);

  const showModal = ref(false);
  const isEditing = ref(false);

  const form = ref({
    id: null,
    product_id: '',
    municipality_id: null,
    name: '',
    responsible_unit: '',
    start_date: '',
    end_date: ''
  });

  /* ===============================
        LOADERS
  =============================== */
  const normalizeArray = (payload) => {
    if (Array.isArray(payload)) return payload;
    if (Array.isArray(payload?.data)) return payload.data;
    if (Array.isArray(payload?.data?.data)) return payload.data.data;
    return [];
  };

  const fetchActivities = async () => {
    isLoading.value = true;

    try {
      const params = {
        search: search.value || undefined,
        product_id: filterProduct.value || undefined
      };

      const { data } = await apiClient.get('/admin/activities', { params });
      activities.value = normalizeArray(data);

    } catch (err) {
      toast.add({
        severity: 'error',
        summary: 'Error',
        detail: 'No se pudieron cargar las actividades.',
        life: 3000
      });
    } finally {
      isLoading.value = false;
    }
  };

  const fetchProducts = async () => {
    try {
      const { data } = await apiClient.get('/admin/products');
      products.value = normalizeArray(data);
    } catch {
      toast.add({
        severity: 'error',
        summary: 'Error',
        detail: 'No se pudieron cargar los productos.',
      });
    }
  };

  /* ===============================
            CRUD
  =============================== */
  const saveActivity = async () => {

    if (!form.value.product_id || !form.value.municipality_id || !form.value.name.trim()) {
      toast.add({
        severity: 'warn',
        summary: 'Validación',
        detail: 'Debe completar los campos obligatorios.',
        life: 3000
      });
      return;
    }

    isLoading.value = true;

    try {
      if (isEditing.value) {
        await apiClient.put(`/admin/activities/${form.value.id}`, form.value);
        toast.add({ severity: 'success', summary: 'Actualizado', detail: 'Actividad actualizada correctamente.' });
      } else {
        await apiClient.post('/admin/activities', form.value);
        toast.add({ severity: 'success', summary: 'Guardado', detail: 'Actividad creada correctamente.' });
      }

      showModal.value = false;
      await fetchActivities();

    } catch (err) {
      toast.add({ severity: 'error', summary: 'Error', detail: 'Ocurrió un problema al guardar.', life: 3000 });
    } finally {
      isLoading.value = false;
    }

  };

  const deleteActivity = (activity) => {
    confirm.require({
      message: `¿Seguro deseas eliminar la actividad "${activity.name}"?`,
      header: 'Confirmación',
      icon: 'pi pi-exclamation-triangle',
      acceptClass: 'p-button-danger',
      acceptLabel: 'Sí, eliminar',
      rejectLabel: 'Cancelar',
      accept: async () => {
        try {
          await apiClient.delete(`/admin/activities/${activity.id}`);
          toast.add({ severity: 'warn', summary: 'Eliminado', detail: 'Actividad eliminada correctamente.' });
          await fetchActivities();
        } catch {
          toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo eliminar la actividad.' });
        }
      }
    });
  };

  /* ===============================
          UI ACTIONS
  =============================== */
  const openNewModal = () => {
    isEditing.value = false;
    form.value = {
      id: null,
      product_id: '',
      municipality_id: null,
      name: '',
      responsible_unit: '',
      start_date: '',
      end_date: ''
    };
    selectedRegionId.value = null;
    selectedProvinceId.value = null;
    showModal.value = true;
  };

  const openEditModal = async (a) => {
    isEditing.value = true;

    isHydratingLocation.value = true;
    const regionId = a.municipality?.province?.region_id ?? a.municipality?.province?.region?.id ?? null;
    const provinceId = a.municipality?.province_id ?? a.municipality?.province?.id ?? null;

    selectedRegionId.value = regionId;
    await geography.fetchProvinces(regionId);
    selectedProvinceId.value = provinceId;
    await geography.fetchMunicipalities(provinceId);

    form.value = { ...a };
    showModal.value = true;
    isHydratingLocation.value = false;
  };

  function doSearch() {
    fetchActivities();
  }

  function clearSearch() {
    search.value = '';
    filterProduct.value = '';
    fetchActivities();
  }

  onMounted(() => {
    geography.fetchRegions();
    fetchProducts();
    fetchActivities();
  });

  watch(selectedRegionId, async (newVal) => {
    if (isHydratingLocation.value) return;
    selectedProvinceId.value = null;
    form.value.municipality_id = null;
    await geography.fetchProvinces(newVal);
  });

  watch(selectedProvinceId, async (newVal) => {
    if (isHydratingLocation.value) return;
    form.value.municipality_id = null;
    await geography.fetchMunicipalities(newVal);
  });
  </script>



  <template>
    <div class="space-y-6">

      <Card class="bg-white shadow-sm border-0">

        <template #title>
          <h2 class="text-xl font-bold text-gray-900">Actividades</h2>
        </template>

        <template #content>

          <!-- TOOLBAR -->
          <Toolbar class="mb-4 bg-gray-50 border-gray-200 rounded-lg">

            <template #start>
              <div class="flex items-center gap-2">

                <InputText v-model="search"
                          placeholder="Buscar actividad..."
                          @keyup.enter="doSearch" />

                <Dropdown
                  v-model="filterProduct"
                  :options="products"
                  optionLabel="name"
                  optionValue="id"
                  placeholder="Filtrar por producto"
                  class="w-56"
                  @change="doSearch"
                />

                <Button icon="pi pi-search"
                        label="Buscar"
                        class="p-button-secondary"
                        @click="doSearch" />

                <Button icon="pi pi-times"
                        label="Limpiar"
                        class="p-button-text"
                        @click="clearSearch" />

              </div>
            </template>

            <template #end>
              <Button icon="pi pi-plus"
                      label="Nueva Actividad"
                      class="p-button-primary"
                      @click="openNewModal" />
            </template>

          </Toolbar>

          <!-- LOADING -->
          <div v-if="isLoading" class="flex justify-center py-8">
            <ProgressSpinner />
          </div>

          <!-- TABLA -->
          <DataTable
            v-else
            :value="activities"
            responsiveLayout="scroll"
            stripedRows
            class="p-datatable-sm"
          >

            <Column field="product.name" header="Producto" sortable />

            <Column field="name" header="Actividad" sortable />

            <Column field="responsible_unit" header="Unidad Responsable" sortable />

            <Column field="start_date" header="Fecha Inicio" sortable />

            <Column field="end_date" header="Fecha Fin" sortable />

            <Column header="Acciones" style="width: 160px">
              <template #body="slotProps">
                <div class="flex space-x-2">

                  <Button icon="pi pi-pencil"
                          class="p-button-text p-button-sm"
                          @click="openEditModal(slotProps.data)" />

                  <Button icon="pi pi-trash"
                          class="p-button-text p-button-sm p-button-danger"
                          @click="deleteActivity(slotProps.data)" />

                </div>
              </template>
            </Column>

            <template #empty>
              <div class="text-center py-8 text-gray-500">
                No hay actividades registradas.
              </div>
            </template>

          </DataTable>

        </template>
      </Card>

      <!-- MODAL -->
      <Dialog v-model:visible="showModal"
              :header="isEditing ? 'Editar Actividad' : 'Nueva Actividad'"
              :modal="true"
              class="w-full max-w-2xl mx-4">

        <div class="space-y-4">

          <!-- PRODUCT -->
          <div>
            <label class="block text-sm font-medium mb-2">Producto</label>
            <Dropdown
              v-model="form.product_id"
              :options="products"
              optionValue="id"
              optionLabel="name"
              placeholder="Seleccione un producto"
              class="w-full"
            />
          </div>

          <div>
            <label class="block text-sm font-medium mb-2">Región</label>
            <Dropdown
              v-model="selectedRegionId"
              :options="geography.regions"
              optionValue="id"
              optionLabel="label"
              placeholder="Seleccione una región"
              class="w-full"
            />
          </div>

          <div>
            <label class="block text-sm font-medium mb-2">Provincia</label>
            <Dropdown
              v-model="selectedProvinceId"
              :options="geography.provincesByRegion[selectedRegionId] || []"
              optionValue="id"
              optionLabel="label"
              :disabled="!selectedRegionId"
              placeholder="Seleccione una provincia"
              class="w-full"
            />
          </div>

          <div>
            <label class="block text-sm font-medium mb-2">Municipio</label>
            <Dropdown
              v-model="form.municipality_id"
              :options="geography.municipalitiesByProvince[selectedProvinceId] || []"
              optionValue="id"
              optionLabel="label"
              :disabled="!selectedProvinceId"
              placeholder="Seleccione un municipio"
              class="w-full"
            />
          </div>

          <!-- NAME -->
          <div>
            <label class="block text-sm font-medium mb-2">Nombre de la Actividad</label>
            <InputText v-model="form.name" class="w-full" />
          </div>

          <!-- RESPONSIBLE -->
          <div>
            <label class="block text-sm font-medium mb-2">Unidad Responsable</label>
            <InputText v-model="form.responsible_unit" class="w-full" />
          </div>

          <!-- START DATE -->
          <div>
            <label class="block text-sm font-medium mb-2">Fecha Inicio</label>
            <Calendar v-model="form.start_date"
                      dateFormat="yy-mm-dd"
                      class="w-full" />
          </div>

          <!-- END DATE -->
          <div>
            <label class="block text-sm font-medium mb-2">Fecha Fin</label>
            <Calendar v-model="form.end_date"
                      dateFormat="yy-mm-dd"
                      class="w-full" />
          </div>

        </div>

        <template #footer>
          <div class="flex justify-end space-x-3 pt-4">
            <Button label="Cancelar"
                    icon="pi pi-times"
                    class="p-button-text"
                    @click="showModal = false" />

            <Button label="Guardar"
                    icon="pi pi-check"
                    class="p-button-primary"
                    @click="saveActivity" />
          </div>
        </template>

      </Dialog>
    </div>
  </template>
