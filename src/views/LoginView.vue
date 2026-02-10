<script setup>
import { ref } from 'vue'
import { useAuthStore } from '../stores/authStore'
import { useRouter, useRoute } from 'vue-router'

import Button from 'primevue/button'
import Card from 'primevue/card'
import InputText from 'primevue/inputtext'
import Message from 'primevue/message'

import * as msal from "@azure/msal-browser"
import axios from "axios"

const authStore = useAuthStore()
const router = useRouter()
const route = useRoute()

const email = ref('')
const password = ref('')
const isLoading = ref(false)
const error = ref(null)

/* ================= LOGIN LOCAL ================= */
const handleLogin = async () => {
  if (!email.value || !password.value) {
    error.value = 'Debe completar todos los campos'
    return
  }

  isLoading.value = true
  error.value = null

  try {
    const ok = await authStore.login({
      email: email.value,
      password: password.value,
    })

    if (ok) {
      router.replace(route.query.redirect || { name: 'Dashboard' })
    } else {
      error.value = 'Credenciales incorrectas'
    }
  } catch {
    error.value = 'Error al iniciar sesión'
  } finally {
    isLoading.value = false
  }
}

/* ================= MSAL ================= */
const msalInstance = new msal.PublicClientApplication({
  auth: {
    clientId: "750035be-9cbc-4c46-a816-e00c543d0923",
    authority: "https://login.microsoftonline.com/84fd0453-7058-46cc-aed5-d12b401aa79c",
    redirectUri: "http://localhost:5173",
  },
  cache: { cacheLocation: "localStorage" }
})

const login365 = async () => {
  try {
    await msalInstance.initialize()
    const loginResponse = await msalInstance.loginPopup({
      scopes: ["openid", "profile", "email"],
      prompt: "select_account",
    })

    const response = await axios.get(
      "http://127.0.0.1:8000/api/auth/microsoft/callback",
      { headers: { Authorization: `Bearer ${loginResponse.idToken}` } }
    )

    localStorage.setItem("token", response.data.access_token)
    localStorage.setItem("user", JSON.stringify(response.data.user))
    router.push({ name: "Dashboard" })
  } catch {
    error.value = 'Error con Microsoft 365'
  }
}
</script>
<template>
  <div class="min-h-screen flex items-center justify-center bg-slate-100">

    <!-- CONTENEDOR PRINCIPAL -->
    <div class="w-full max-w-xl px-4">
      <Card class="rounded-2xl shadow-2xl border border-slate-200">

        <template #content>
          <!-- LOGO -->
          <div class="flex justify-center mb-8">
            <img
              src="@/assets/poa-logo.png"
              alt="POA"
              class="h-24 object-contain"
            />
          </div>

          <!-- TITULO -->
          <div class="text-center mb-10">
            <h1 class="text-3xl font-bold text-slate-800 tracking-wide">
              Plan Operativo Anual
            </h1>
            <p class="text-sm text-slate-500 mt-2">
              Ministerio de Cultura · República Dominicana
            </p>
          </div>

          <!-- FORMULARIO -->
          <form @submit.prevent="handleLogin" class="space-y-6">

            <div>
              <label class="block text-sm font-semibold text-slate-700 mb-1">
                Correo institucional
              </label>
              <InputText
                v-model="email"
                type="email"
                class="w-full"
                placeholder="usuario@cultura.gob.do"
              />
            </div>

            <div>
              <label class="block text-sm font-semibold text-slate-700 mb-1">
                Contraseña
              </label>
              <InputText
                v-model="password"
                type="password"
                class="w-full"
                placeholder="••••••••"
              />
            </div>

            <Message
              v-if="error"
              severity="error"
              :closable="false"
            >
              {{ error }}
            </Message>

            <!-- BOTÓN PRINCIPAL -->
            <Button
              type="submit"
              label="Ingresar al sistema"
              icon="pi pi-sign-in"
              class="w-full text-base"
              :loading="isLoading"
            />

            <!-- SEPARADOR -->
            <div class="flex items-center gap-4 my-6">
              <div class="flex-1 h-px bg-slate-300"></div>
              <span class="text-xs text-slate-500 font-medium uppercase">
                Acceso institucional
              </span>
              <div class="flex-1 h-px bg-slate-300"></div>
            </div>

            <!-- BOTÓN MICROSOFT 365 (DIFERENCIADO) -->
            <button
              type="button"
              @click="login365"
              class="
                w-full flex items-center justify-center gap-4
                py-3 rounded-lg
                border-2 border-blue-600
                bg-white
                text-blue-700 font-semibold
                hover:bg-blue-50
                transition
              "
            >
              <img
                src="https://upload.wikimedia.org/wikipedia/commons/4/44/Microsoft_logo.svg"
                class="w-6 h-6"
                alt="Microsoft"
              />
              Acceder con Microsoft 365
            </button>

          </form>

          <!-- FOOTER -->
          <div class="mt-10 text-center text-xs text-slate-400">
            © Ministerio de Cultura · Dirección de Tecnología (DTIC)
          </div>
        </template>

      </Card>
    </div>
  </div>
</template>
