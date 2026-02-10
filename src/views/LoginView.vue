<script setup>
import { ref } from 'vue';
import { useAuthStore } from '../stores/authStore';
import { useRouter, useRoute } from 'vue-router';

import Button from 'primevue/button';
import Card from 'primevue/card';
import InputText from 'primevue/inputtext';
import Message from 'primevue/message';

import * as msal from "@azure/msal-browser";
import axios from "axios";

const authStore = useAuthStore();
const router = useRouter();
const route = useRoute();

const email = ref('');
const password = ref('');
const isLoading = ref(false);
const error = ref(null);

/* ============================================================
      LOGIN NORMAL
============================================================ */
const handleLogin = async () => {
  if (!email.value || !password.value) {
    error.value = 'Completa correo y contraseña.';
    return;
  }

  isLoading.value = true;
  error.value = null;

  try {
    const ok = await authStore.login({
      email: email.value,
      password: password.value,
    });

    if (ok) {
      const redirect = route.query.redirect || null;
      const target = redirect || { name: 'Dashboard' };
      router.replace(target);
    } else {
      error.value = 'Credenciales incorrectas.';
    }
  } catch (e) {
    error.value = e?.message ?? 'Error inesperado.';
  } finally {
    isLoading.value = false;
  }
};

/* ============================================================
      CONFIGURACIÓN MSAL (MICROSOFT 365)
============================================================ */
const msalInstance = new msal.PublicClientApplication({
  auth: {
    clientId: "750035be-9cbc-4c46-a816-e00c543d0923",
    authority: "https://login.microsoftonline.com/84fd0453-7058-46cc-aed5-d12b401aa79c",
    redirectUri: "http://localhost:5173",
  },
  cache: {
    cacheLocation: "localStorage",
  }
});

/* ============================================================
      LOGIN MICROSOFT 365
============================================================ */
const login365 = async () => {
  try {
    await msalInstance.initialize();

    const loginResponse = await msalInstance.loginPopup({
      scopes: ["openid", "email", "profile"],
      prompt: "select_account",
    });

    const idToken = loginResponse.idToken;

    const response = await axios.get(
      "http://127.0.0.1:8000/api/auth/microsoft/callback",
      {
        headers: { Authorization: `Bearer ${idToken}` },
      }
    );

    const { access_token, user } = response.data;

    sessionStorage.setItem("token", access_token);
    sessionStorage.setItem("token_type", "Bearer");
    sessionStorage.setItem("user", JSON.stringify(user));

    router.push({ name: "Dashboard" });

  } catch (err) {
    console.error("Error login Microsoft:", err);
    error.value = "Error iniciando sesión con Microsoft 365";
  }
};
</script>

<template>
  <div 
    class="
      min-h-screen flex items-center justify-center 
      bg-gradient-to-br from-[#0a1633] via-[#122a5e] to-[#020617]
      relative overflow-hidden
    "
  >

    <!-- DECORACIÓN SUPERIOR -->
    <div class="absolute top-0 left-0 w-96 h-96 bg-blue-700/20 rounded-full blur-3xl"></div>
    <div class="absolute bottom-0 right-0 w-[30rem] h-[30rem] bg-purple-700/20 rounded-full blur-3xl"></div>

    <!-- CARD PRINCIPAL -->
    <div 
      class="
        w-full max-w-md p-8 
        bg-white/10 backdrop-blur-2xl 
        border border-white/20 shadow-2xl 
        rounded-3xl relative z-10
        animate-[fadeIn_.8s_ease]
      "
    >
      <!-- Encabezado -->
      <div class="text-center mb-6">
        <h2 class="text-white text-3xl font-bold drop-shadow-lg tracking-wide">
          INTRANET CULTURAL
        </h2>
        <p class="text-indigo-200 font-medium text-sm">
          Ministerio de Cultura
        </p>
      </div>

      <!-- CARD INTERNO -->
      <Card class="bg-transparent border-0 shadow-none">
        <template #content>
          <form @submit.prevent="handleLogin" class="space-y-6">

            <!-- EMAIL -->
            <div class="p-float-label">
              <InputText
                id="email"
                v-model="email"
                type="email"
                class="
                  w-full text-white
                  bg-white/20 border-white/40 
                  backdrop-blur-xl
                  rounded-xl py-3
                  focus:ring-2 focus:ring-indigo-400
                "
              />
              <label class="text-indigo-200" for="email">Correo Electrónico</label>
            </div>

            <!-- PASSWORD -->
            <div class="p-float-label">
              <InputText
                id="password"
                v-model="password"
                type="password"
                class="
                  w-full text-white
                  bg-white/20 border-white/40 
                  backdrop-blur-xl
                  rounded-xl py-3
                  focus:ring-2 focus:ring-indigo-400
                "
              />
              <label class="text-indigo-200" for="password">Contraseña</label>
            </div>

            <!-- ERROR -->
            <Message 
              v-if="error" 
              severity="error" 
              :closable="false" 
              class="mt-2"
            >
              {{ error }}
            </Message>

            <!-- LOGIN NORMAL -->
            <Button
              type="submit"
              label="Iniciar Sesión"
              icon="pi pi-sign-in"
              class="
                w-full py-3 mt-2 text-white font-semibold
                !bg-gradient-to-r !from-indigo-600 !to-purple-600
                !border-0 rounded-xl
                hover:opacity-90 transition
              "
              :loading="isLoading"
            />

            <div class="text-center text-indigo-200 text-sm mt-3">o continuar con</div>

            <!-- MICROSOFT 365 -->
            <button
              type="button"
              @click="login365"
              class="
                w-full flex items-center justify-center gap-3
                bg-white text-gray-800 font-semibold py-3 rounded-xl
                shadow-lg hover:bg-gray-100 transition
              "
            >
              <img
                src="https://upload.wikimedia.org/wikipedia/commons/4/44/Microsoft_logo.svg"
                class="w-5 h-5"
              />
              Iniciar sesión con Microsoft 365
            </button>
          </form>
        </template>
      </Card>
    </div>
  </div>
</template>

<style scoped>
@keyframes fadeIn {
  from { opacity: 0; transform: translateY(20px); }
  to   { opacity: 1; transform: translateY(0); }
}
:deep(input[type="password"]) {
  color: #000000 !important;
  -webkit-text-security: disc !important; /* mantiene los • */
}

:deep(.p-inputtext) {
  color: rgb(0, 0, 0) !important;
  font-size: 16px;
}

:deep(.p-inputtext::placeholder) {
  color: #dedede !important;
}

:deep(.p-inputtext:focus) {
  border-color: #a78bfa !important;
}
</style>
