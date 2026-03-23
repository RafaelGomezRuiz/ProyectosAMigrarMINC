<script setup>
import { onMounted, ref } from 'vue'
import { useAuthStore } from '@/stores/authStore'
import { useRoute, useRouter } from 'vue-router'

import Card from 'primevue/card'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import Message from 'primevue/message'

const authStore = useAuthStore()
const router = useRouter()
const route = useRoute()

const email = ref('')
const password = ref('')
const loading = ref(false)
const error = ref('')

onMounted(() => {
  authStore.clearAuthError?.()
  if (typeof route.query.email === 'string') {
    email.value = route.query.email
  }
  try {
    const sessionMessage = sessionStorage.getItem('session_expired_message')
    if (sessionMessage) {
      error.value = sessionMessage
      sessionStorage.removeItem('session_expired_message')
    }
  } catch {}
})

async function handleLogin() {
  error.value = ''
  authStore.clearAuthError?.()

  if (!email.value || !password.value) {
    error.value = 'Ingresa correo y contraseña.'
    return
  }

  loading.value = true

  try {
    const ok = await authStore.login({
      email: String(email.value).trim(),
      password: String(password.value),
    })

    if (!ok) {
      error.value = authStore.authError || 'Credenciales inválidas.'
      return
    }

    const redirect = route.query.redirect
    if (typeof redirect === 'string' && redirect.startsWith('/')) {
      router.replace(redirect)
    } else {
      router.replace({ name: 'FeriaHome' })
    }
  } catch {
    error.value = authStore.authError || 'No se pudo iniciar sesión.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-amber-50 via-white to-orange-50 px-4 py-8">
    <div class="w-full max-w-xl">
      <Card class="rounded-2xl shadow-2xl border border-amber-100">
        <template #content>
          <div class="text-center mb-8">
            <p class="text-xs tracking-[0.2em] uppercase text-amber-600 font-semibold">Feria del Libro del Cibao</p>
            <h1 class="text-3xl font-bold text-slate-900 mt-2">Inicio de sesión del personal</h1>
            <p class="text-sm text-slate-500 mt-2">Usa tu cuenta del sistema para registrar participantes y escanear puntos.</p>
          </div>

          <form class="space-y-5" @submit.prevent="handleLogin">
            <div>
              <label class="block text-sm font-semibold text-slate-700 mb-1">Correo</label>
              <InputText v-model="email" type="email" class="w-full" placeholder="usuario@dominio.com" autocomplete="email" />
            </div>

            <div>
              <label class="block text-sm font-semibold text-slate-700 mb-1">Contraseña</label>
              <InputText v-model="password" type="password" class="w-full" placeholder="••••••••" autocomplete="current-password" />
            </div>

            <Message v-if="error" severity="error" :closable="false">{{ error }}</Message>
            <Message v-else-if="authStore.authError" severity="warn" :closable="false">{{ authStore.authError }}</Message>

            <Button type="submit" :loading="loading" label="Entrar al panel de la feria" icon="pi pi-sign-in" class="w-full" />
          </form>

          <div class="mt-6 pt-4 border-t border-slate-200 text-sm text-slate-600 space-y-2">
            <p><b>Nota:</b> este acceso usa autenticación JWT del sistema administrativo.</p>
            <p class="text-xs text-slate-500 text-center">El registro de participantes se realiza dentro del panel, después de iniciar sesión.</p>
            <div class="flex flex-wrap gap-2 justify-center">
            </div>
          </div>
        </template>
      </Card>
    </div>
  </div>
</template>
