<!-- components/poa/progress/TaskProgressView.vue -->
<template>
  <div class="min-h-screen bg-white">
    <!-- Header -->
    <div class="border-b border-gray-100">
      <div class="max-w-6xl mx-auto px-4 py-4">
        <div class="flex items-center gap-3">
          <button @click="router.back()" class="p-2 hover:bg-gray-50 rounded-lg transition-colors">
            <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
          </button>
          <div>
            <h1 class="text-xl font-semibold text-gray-900">{{ currentTask?.name || 'Cargando...' }}</h1>
            <p class="text-sm text-gray-500 mt-0.5">Gestión de progresos</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Content -->
    <div class="max-w-6xl mx-auto px-4 py-6">
      <!-- Loading -->
      <div v-if="progressStore.isLoading && !progressStore.sortedProgresses.length" class="flex flex-col items-center justify-center py-16">
        <div class="w-8 h-8 border-2 border-gray-200 border-t-gray-900 rounded-full animate-spin"></div>
        <p class="mt-3 text-sm text-gray-500">Cargando progresos...</p>
      </div>

      <!-- Error -->
      <div v-else-if="progressStore.error" class="flex flex-col items-center justify-center py-16">
        <svg class="w-12 h-12 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <p class="mt-3 text-sm text-gray-600">{{ progressStore.error }}</p>
      </div>

      <!-- Main Content -->
      <div v-else class="space-y-6">
        <!-- Stats -->
        <div class="bg-gradient-to-br from-gray-900 to-gray-800 rounded-xl p-6 text-white">
          <div class="flex items-center justify-between">
            <div class="flex-1">
              <p class="text-sm text-gray-300">Avance acumulado aprobado</p>
              <p class="text-4xl font-bold mt-1">{{ progressStore.accumulatedPhysicalAdvance.toFixed(2) }}%</p>
            </div>
            <div class="w-14 h-14 bg-white/10 rounded-lg flex items-center justify-center">
              <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
              </svg>
            </div>
          </div>
          <div class="mt-4 bg-white/20 rounded-full h-2 overflow-hidden">
            <div class="bg-white h-full rounded-full transition-all duration-300" :style="{ width: Math.min(progressStore.accumulatedPhysicalAdvance, 100) + '%' }"></div>
          </div>
        </div>

        <!-- Form -->
        <div class="border border-gray-200 rounded-xl overflow-hidden">
          <div class="px-5 py-3 border-b border-gray-200 bg-gray-50">
            <h3 class="text-sm font-semibold text-gray-900">Reportar nuevo avance</h3>
          </div>
          <div class="p-5">
            <form @submit.prevent="submitProgress" class="space-y-4">
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Period Type -->
                <div>
                  <label class="block text-xs font-medium text-gray-700 mb-1.5">Período</label>
                  <select v-model="progressStore.form.period_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent">
                    <option value="monthly">Mensual</option>
                    <option value="quarterly">Trimestral</option>
                    <option value="annual">Anual</option>
                  </select>
                </div>

                <!-- Period Value -->
                <div>
                  <label class="block text-xs font-medium text-gray-700 mb-1.5">Valor del período</label>
                  <input 
                    v-model="progressStore.form.period_value" 
                    type="text" 
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent"
                    placeholder="2025-06, 2025-Q2"
                    required 
                  />
                </div>

                <!-- Physical Advance -->
                <div>
                  <label class="block text-xs font-medium text-gray-700 mb-1.5">Avance físico (%)</label>
                  <input 
                    v-model.number="progressStore.form.physical_advance" 
                    type="number" 
                    step="0.01" 
                    min="0" 
                    max="100"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent"
                    placeholder="0.00"
                    required 
                  />
                </div>

                <!-- Financial Spent -->
                <div>
                  <label class="block text-xs font-medium text-gray-700 mb-1.5">Gasto financiero</label>
                  <input 
                    v-model.number="progressStore.form.financial_spent" 
                    type="number" 
                    step="0.01" 
                    min="0"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent"
                    placeholder="0.00"
                  />
                </div>

                <!-- Comments -->
                <div class="md:col-span-2">
                  <label class="block text-xs font-medium text-gray-700 mb-1.5">Comentarios</label>
                  <textarea 
                    v-model="progressStore.form.comments" 
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent resize-none"
                    rows="3"
                    placeholder="Describe los detalles del avance..."
                  ></textarea>
                </div>

                <!-- File Upload -->
                <div class="md:col-span-2">
                  <label class="block text-xs font-medium text-gray-700 mb-1.5">Evidencias</label>
                  <div class="border-2 border-dashed border-gray-300 rounded-lg p-4 hover:border-gray-400 transition-colors">
                    <input 
                      type="file" 
                      multiple 
                      @change="handleFileChange" 
                      class="hidden" 
                      accept=".pdf,.jpg,.jpeg,.png,.docx"
                      id="file-upload"
                    />
                    <label for="file-upload" class="cursor-pointer flex flex-col items-center">
                      <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                      </svg>
                      <span class="mt-2 text-sm text-gray-600">Seleccionar archivos</span>
                      <span class="mt-0.5 text-xs text-gray-500">PDF, JPG, PNG, DOCX</span>
                    </label>
                    
                    <!-- Selected Files -->
                    <div v-if="progressStore.form.evidences.length > 0" class="mt-3 pt-3 border-t border-gray-200 space-y-2">
                      <div v-for="(file, idx) in progressStore.form.evidences" :key="idx" class="flex items-center justify-between p-2 bg-gray-50 rounded text-sm">
                        <div class="flex items-center gap-2 flex-1 min-w-0">
                          <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                          </svg>
                          <span class="text-gray-700 truncate">{{ file.name }}</span>
                        </div>
                        <button type="button" @click="removeFile(idx)" class="ml-2 text-gray-400 hover:text-red-500 flex-shrink-0">
                          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                          </svg>
                        </button>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Actions -->
              <div class="flex gap-2 pt-2">
                <button type="button" @click="resetForm" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                  Cancelar
                </button>
                <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-gray-900 rounded-lg hover:bg-gray-800 transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-2" :disabled="progressStore.isLoading">
                  <div v-if="progressStore.isLoading" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
                  <span>{{ progressStore.isLoading ? 'Guardando...' : 'Guardar Avance' }}</span>
                </button>
              </div>
            </form>
          </div>
        </div>

        <!-- History -->
        <div class="border border-gray-200 rounded-xl overflow-hidden">
          <div class="px-5 py-3 border-b border-gray-200 bg-gray-50 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-gray-900">Historial de avances</h3>
            <span class="text-xs font-medium text-gray-500 bg-gray-200 px-2 py-1 rounded">{{ progressStore.sortedProgresses.length }}</span>
          </div>
          <div class="p-5">
            <!-- Empty State -->
            <div v-if="progressStore.sortedProgresses.length === 0" class="text-center py-12">
              <svg class="w-12 h-12 text-gray-300 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
              </svg>
              <p class="mt-2 text-sm text-gray-600">No hay avances reportados</p>
              <p class="text-xs text-gray-500 mt-1">Comienza creando tu primer reporte arriba</p>
            </div>

            <!-- Progress List -->
            <div v-else class="space-y-3">
              <div v-for="progress in progressStore.sortedProgresses" :key="progress.id" class="border border-gray-200 rounded-lg p-4 hover:border-gray-300 transition-colors">
                <div class="flex items-start justify-between mb-3">
                  <div class="flex-1">
                    <h4 class="text-sm font-semibold text-gray-900">{{ progress.period_value }}</h4>
                    <div class="flex items-center gap-3 mt-1.5">
                      <span class="text-xs text-gray-600 flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                        </svg>
                        {{ progress.physical_advance }}%
                      </span>
                      <span v-if="progress.financial_spent" class="text-xs text-gray-600 flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        ${{ progress.financial_spent.toLocaleString() }}
                      </span>
                    </div>
                  </div>
                  <div class="flex items-center gap-2">
                    <span :class="[
                      'text-xs font-medium px-2 py-1 rounded',
                      progress.status === 'approved' ? 'bg-green-100 text-green-700' :
                      progress.status === 'rejected' ? 'bg-red-100 text-red-700' :
                      'bg-yellow-100 text-yellow-700'
                    ]">
                      {{ getStatusLabel(progress.status) }}
                    </span>
                    <button 
                      v-if="canApprove(progress)" 
                      @click="approveProgress(progress.id)" 
                      class="px-3 py-1 text-xs font-medium text-white bg-green-600 rounded hover:bg-green-700 transition-colors disabled:opacity-50"
                      :disabled="progressStore.isLoading"
                    >
                      Aprobar
                    </button>
                  </div>
                </div>

                <!-- Comments -->
                <div v-if="progress.comments" class="mt-3 p-3 bg-gray-50 rounded text-xs text-gray-600 leading-relaxed">
                  {{ progress.comments }}
                </div>

                <!-- Evidences -->
                <div v-if="progress.evidences?.length > 0" class="mt-3 pt-3 border-t border-gray-100">
                  <p class="text-xs font-medium text-gray-700 mb-2">Evidencias ({{ progress.evidences.length }})</p>
                  <div class="space-y-1.5">
                    <a 
                      v-for="ev in progress.evidences" 
                      :key="ev.id"
                      :href="ev.url" 
                      target="_blank" 
                      class="flex items-center gap-2 p-2 bg-gray-50 rounded hover:bg-gray-100 transition-colors group text-xs"
                    >
                      <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                      </svg>
                      <div class="flex-1 min-w-0">
                        <p class="text-gray-700 truncate">{{ ev.original_name || ev.file_name }}</p>
                        <p class="text-gray-500">{{ ev.human_size || '—' }}</p>
                      </div>
                      <svg class="w-4 h-4 text-gray-400 group-hover:text-gray-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                      </svg>
                    </a>
                  </div>
                </div>
              </div>
            </div>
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
    currentTask.value = tasksStore.tasks.find(t => t.id === Number(taskId))
    await progressStore.fetchProgressesByTask(taskId)
  }
})

const handleFileChange = (e) => {
  const files = Array.from(e.target.files)
  progressStore.form.evidences = [...progressStore.form.evidences, ...files]
}

const removeFile = (index) => {
  progressStore.form.evidences.splice(index, 1)
}

const resetForm = () => {
  if (confirm('¿Estás seguro de cancelar? Se perderán los datos ingresados.')) {
    progressStore.form = {
      period_type: 'monthly',
      period_value: '',
      physical_advance: 0,
      financial_spent: 0,
      comments: '',
      evidences: []
    }
  }
}

const submitProgress = async () => {
  try {
    await progressStore.createProgress(route.params.taskId)
    alert('✅ Avance guardado correctamente')
    resetForm()
  } catch (err) {
    alert('❌ Error al guardar: ' + (err.message || 'Revisa la consola'))
  }
}

const canApprove = (progress) => {
  return (authStore.isAdmin || authStore.user?.role === 'supervisor') && 
         progress.status !== 'approved'
}

const approveProgress = async (progressId) => {
  if (!confirm('¿Aprobar este avance?')) return
  try {
    await progressStore.approveProgress(progressId)
    alert('✅ Avance aprobado correctamente')
  } catch (err) {
    alert('❌ No se pudo aprobar el avance')
  }
}

const getStatusLabel = (status) => {
  const labels = {
    approved: 'Aprobado',
    rejected: 'Rechazado',
    pending: 'Pendiente',
    draft: 'Borrador'
  }
  return labels[status] || 'Pendiente'
}
</script>