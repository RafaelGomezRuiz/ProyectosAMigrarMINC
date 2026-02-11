<!-- components/poa/progress/TaskProgressView.vue -->
<template>
  <div class="task-progress-view">
    <h2>Progresos de la Tarea: {{ currentTask?.name || 'Cargando...' }}</h2>

    <div v-if="progressStore.isLoading" class="text-center p-4">
      Cargando progresos...
    </div>

    <div v-else-if="progressStore.error" class="alert alert-danger">
      {{ progressStore.error }}
    </div>

    <div v-else>
      <!-- Resumen -->
      <div class="card mb-4">
        <div class="card-body">
          <h5>Avance acumulado aprobado</h5>
          <p class="display-6">{{ progressStore.accumulatedPhysicalAdvance.toFixed(2) }} %</p>
        </div>
      </div>

      <!-- Formulario nuevo progreso -->
      <div class="card mb-4">
        <div class="card-header">Reportar nuevo avance</div>
        <div class="card-body">
          <form @submit.prevent="submitProgress">
            <div class="row g-3">
              <div class="col-md-6">
                <label>Período</label>
                <select v-model="progressStore.form.period_type" class="form-select">
                  <option value="monthly">Mensual</option>
                  <option value="quarterly">Trimestral</option>
                  <option value="annual">Anual</option>
                </select>
              </div>
              <div class="col-md-6">
                <label>Valor del período (ej: 2025-06, 2025-Q2)</label>
                <input v-model="progressStore.form.period_value" type="text" class="form-control" required />
              </div>

              <div class="col-md-6">
                <label>Avance físico</label>
                <input v-model.number="progressStore.form.physical_advance" type="number" step="0.01" min="0" class="form-control" required />
              </div>

              <div class="col-md-6">
                <label>Gasto financiero</label>
                <input v-model.number="progressStore.form.financial_spent" type="number" step="0.01" min="0" class="form-control" />
              </div>

              <div class="col-12">
                <label>Comentarios / Observaciones</label>
                <textarea v-model="progressStore.form.comments" class="form-control" rows="3"></textarea>
              </div>

              <div class="col-12">
                <label>Evidencias (puedes subir varios archivos)</label>
                <input type="file" multiple @change="handleFileChange" class="form-control" accept=".pdf,.jpg,.png,.docx" />
                <small v-if="progressStore.form.evidences.length > 0">
                  {{ progressStore.form.evidences.length }} archivo(s) seleccionado(s)
                </small>
              </div>
            </div>

            <button type="submit" class="btn btn-primary mt-3" :disabled="progressStore.isLoading">
              <span v-if="progressStore.isLoading">Guardando...</span>
              <span v-else>Guardar Avance</span>
            </button>
          </form>
        </div>
      </div>

      <!-- Lista de progresos -->
      <h4>Historial de avances</h4>
      <div v-if="progressStore.sortedProgresses.length === 0" class="alert alert-info">
        Aún no hay avances reportados para esta tarea.
      </div>

      <div v-else class="list-group">
        <div v-for="progress in progressStore.sortedProgresses" :key="progress.id" class="list-group-item">
          <div class="d-flex justify-content-between">
            <div>
              <strong>{{ progress.period_value }}</strong> —
              Avance físico: <strong>{{ progress.physical_advance }}%</strong>
              <span v-if="progress.status === 'approved'" class="badge bg-success ms-2">Aprobado</span>
              <span v-else-if="progress.status === 'rejected'" class="badge bg-danger ms-2">Rechazado</span>
              <span v-else class="badge bg-warning ms-2">Borrador / Pendiente</span>
            </div>
            <div>
              <button v-if="canApprove(progress)" @click="approveProgress(progress.id)" class="btn btn-sm btn-success me-2">
                Aprobar
              </button>
            </div>
          </div>
          <div v-if="progress.comments" class="text-muted small mt-1">
            {{ progress.comments }}
          </div>

          <!-- Evidencias -->
          <div v-if="progress.evidences?.length > 0" class="mt-2">
            <strong>Evidencias:</strong>
            <ul class="list-unstyled">
              <li v-for="ev in progress.evidences" :key="ev.id">
                <a :href="ev.url" target="_blank" class="text-primary">
                  {{ ev.original_name || ev.file_name }} ({{ ev.human_size || '—' }})
                </a>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useProgressStore } from '@/stores/progressStore'
import { useTasksStore } from '@/stores/tasksStore'
import { useAuthStore } from '@/stores/authStore'

const route = useRoute()
const router = useRouter()
const progressStore = useProgressStore()
const tasksStore = useTasksStore()
const authStore = useAuthStore()

const currentTask = ref(null)

onMounted(async () => {
  const taskId = route.params.taskId
  if (taskId) {
    progressStore.setCurrentTask(taskId)

    // Opcional: cargar info de la tarea si no la tienes
    // Si ya tienes tasksStore.tasks, búscala ahí
    currentTask.value = tasksStore.tasks.find(t => t.id === Number(taskId))

    await progressStore.fetchProgressesByTask(taskId)
  }
})

const handleFileChange = (e) => {
  const files = Array.from(e.target.files)
  progressStore.form.evidences = [...progressStore.form.evidences, ...files]
}

const submitProgress = async () => {
  try {
    await progressStore.createProgress(route.params.taskId)
    alert('Avance guardado correctamente')
  } catch (err) {
    alert('Error al guardar: ' + (err.message || 'Revisa la consola'))
  }
}

const canApprove = (progress) => {
  // Lógica de autorización (ejemplo simple)
  return authStore.isAdmin || authStore.user?.role === 'supervisor'
}

const approveProgress = async (progressId) => {
  if (!confirm('¿Aprobar este avance?')) return
  try {
    await progressStore.approveProgress(progressId)
    alert('Avance aprobado')
  } catch (err) {
    alert('No se pudo aprobar')
  }
}
</script>