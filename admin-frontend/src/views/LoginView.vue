<script setup>
import { ref, onMounted } from 'vue';
import { useAuthStore } from '../stores/authStore';
import { useRouter, useRoute } from 'vue-router';

import InputText from 'primevue/inputtext';
import Message from 'primevue/message';

const authStore = useAuthStore();
const router = useRouter();
const route = useRoute();

const email = ref('');
const password = ref('');
const isLoading = ref(false);
const error = ref(null);
const mounted = ref(false);

onMounted(() => {
  setTimeout(() => { mounted.value = true; }, 100);
});

const handleLogin = async () => {
  if (!email.value || !password.value) {
    error.value = 'Completa correo y contraseña.';
    return;
  }
  isLoading.value = true;
  error.value = null;
  try {
    const ok = await authStore.login({ email: email.value, password: password.value });
    if (ok) {
      const redirect = (route.query.redirect && String(route.query.redirect)) || null;
      const target = redirect || (router.hasRoute('Dashboard') ? { name: 'Dashboard' } : '/');
      await router.replace(target);
    } else {
      error.value = 'Las credenciales son incorrectas. Por favor, inténtelo de nuevo.';
    }
  } catch (e) {
    error.value = e?.message ?? 'Error inesperado al iniciar sesión.';
  } finally {
    isLoading.value = false;
  }
};
</script>

<template>
  <div class="login-root">
    <!-- Animated background blobs -->
    <div class="blob blob-1"></div>
    <div class="blob blob-2"></div>
    <div class="blob blob-3"></div>

    <!-- Floating photo frames decoration -->
    <div class="floating-frames">
      <div class="frame frame-1">
        <svg viewBox="0 0 80 80" fill="none"><rect x="4" y="4" width="72" height="72" rx="8" stroke="rgba(255,255,255,0.15)" stroke-width="2"/><circle cx="28" cy="30" r="8" fill="rgba(255,255,255,0.1)"/><path d="M4 52 L22 36 L36 48 L52 32 L76 56 L76 76 L4 76Z" fill="rgba(255,255,255,0.07)"/></svg>
      </div>
      <div class="frame frame-2">
        <svg viewBox="0 0 60 60" fill="none"><rect x="3" y="3" width="54" height="54" rx="6" stroke="rgba(255,255,255,0.1)" stroke-width="1.5"/><circle cx="21" cy="22" r="6" fill="rgba(255,255,255,0.08)"/><path d="M3 40 L17 28 L28 38 L40 24 L57 44 L57 57 L3 57Z" fill="rgba(255,255,255,0.05)"/></svg>
      </div>
      <div class="frame frame-3">
        <svg viewBox="0 0 100 100" fill="none"><rect x="5" y="5" width="90" height="90" rx="10" stroke="rgba(255,255,255,0.12)" stroke-width="2"/><circle cx="35" cy="38" r="11" fill="rgba(255,255,255,0.08)"/><path d="M5 68 L28 46 L46 60 L64 40 L95 68 L95 95 L5 95Z" fill="rgba(255,255,255,0.06)"/></svg>
      </div>
      <div class="frame frame-4">
        <svg viewBox="0 0 70 70" fill="none"><rect x="4" y="4" width="62" height="62" rx="7" stroke="rgba(255,255,255,0.08)" stroke-width="1.5"/><circle cx="25" cy="27" r="9" fill="rgba(255,255,255,0.06)"/><path d="M4 50 L20 34 L34 44 L50 28 L66 50 L66 66 L4 66Z" fill="rgba(255,255,255,0.04)"/></svg>
      </div>
    </div>

    <!-- Main card -->
    <div :class="['login-card', mounted ? 'card-visible' : '']">
      <!-- Left panel -->
      <div class="left-panel">
        <div class="left-content">
          <div class="brand-tag">Panel de Administración</div>
          <h1 class="brand-title">
            <span class="brand-word">Mulditmedia</span>
            <span class="brand-word accent">Cultural</span>
          </h1>
          <p class="brand-sub">Gestiona, organiza y comparte<br/>tus recuerdos visuales.</p>

          <!-- Decorative camera/photo grid -->
          <div class="photo-grid">
            <div class="photo-cell cell-1">
              <svg viewBox="0 0 40 40" fill="none">
                <rect width="40" height="40" rx="6" fill="rgba(255,255,255,0.15)"/>
                <path d="M8 14h4l2-3h12l2 3h4a2 2 0 012 2v14a2 2 0 01-2 2H8a2 2 0 01-2-2V16a2 2 0 012-2z" stroke="white" stroke-width="1.5" fill="none"/>
                <circle cx="20" cy="22" r="5" stroke="white" stroke-width="1.5" fill="none"/>
                <circle cx="20" cy="22" r="2" fill="white"/>
              </svg>
            </div>
            <div class="photo-cell cell-2">
              <svg viewBox="0 0 40 40" fill="none">
                <rect width="40" height="40" rx="6" fill="rgba(255,255,255,0.1)"/>
                <rect x="8" y="10" width="24" height="20" rx="3" stroke="white" stroke-width="1.5" fill="none"/>
                <circle cx="16" cy="17" r="3" fill="rgba(255,255,255,0.6)"/>
                <path d="M8 26 L16 18 L22 24 L28 18 L32 22" stroke="white" stroke-width="1.5" fill="none"/>
              </svg>
            </div>
            <div class="photo-cell cell-3">
              <svg viewBox="0 0 40 40" fill="none">
                <rect width="40" height="40" rx="6" fill="rgba(255,255,255,0.08)"/>
                <path d="M20 8L22.5 15h7.5l-6 4.5 2.5 7.5L20 23l-6.5 4 2.5-7.5L10 15h7.5z" stroke="white" stroke-width="1.5" fill="none"/>
              </svg>
            </div>
            <div class="photo-cell cell-4">
              <svg viewBox="0 0 40 40" fill="none">
                <rect width="40" height="40" rx="6" fill="rgba(255,255,255,0.12)"/>
                <circle cx="20" cy="18" r="6" stroke="white" stroke-width="1.5" fill="none"/>
                <path d="M12 30c0-4.4 3.6-8 8-8s8 3.6 8 8" stroke="white" stroke-width="1.5" fill="none" stroke-linecap="round"/>
              </svg>
            </div>
            <div class="photo-cell cell-5">
              <svg viewBox="0 0 40 40" fill="none">
                <rect width="40" height="40" rx="6" fill="rgba(255,255,255,0.07)"/>
                <path d="M10 30V14l10-6 10 6v16" stroke="white" stroke-width="1.5" fill="none"/>
                <rect x="16" y="22" width="8" height="8" stroke="white" stroke-width="1.5" fill="none"/>
              </svg>
            </div>
            <div class="photo-cell cell-6">
              <svg viewBox="0 0 40 40" fill="none">
                <rect width="40" height="40" rx="6" fill="rgba(255,255,255,0.09)"/>
                <path d="M14 20h12M20 14v12" stroke="white" stroke-width="2" stroke-linecap="round"/>
              </svg>
            </div>
          </div>

          <div class="left-footer">
            <div class="dot active"></div>
            <div class="dot"></div>
            <div class="dot"></div>
          </div>
        </div>
      </div>

      <!-- Right panel -->
      <div class="right-panel">
        <div class="right-content">
          <div class="form-header">
            <h2 class="form-title">Iniciar Sesión</h2>
            <p class="form-subtitle">Bienvenido de vuelta</p>
          </div>

          <form @submit.prevent="handleLogin" class="login-form" novalidate>
            <div class="field-group">
              <label class="field-label" for="email">Correo Electrónico</label>
              <div class="input-wrapper">
                <span class="input-icon">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M4 4h16v16H4z" fill="none"/><path d="M4 6l8 5 8-5M4 6h16v12H4V6z" stroke="currentColor" stroke-width="1.5" fill="none" stroke-linejoin="round"/></svg>
                </span>
                <input
                  id="email"
                  v-model="email"
                  type="email"
                  class="field-input"
                  placeholder="tu@correo.com"
                  autocomplete="username"
                />
              </div>
            </div>

            <div class="field-group">
              <label class="field-label" for="password">Contraseña</label>
              <div class="input-wrapper">
                <span class="input-icon">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none"><rect x="3" y="11" width="18" height="11" rx="2" stroke="currentColor" stroke-width="1.5"/><path d="M7 11V7a5 5 0 0110 0v4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                </span>
                <input
                  id="password"
                  v-model="password"
                  type="password"
                  class="field-input"
                  placeholder="••••••••"
                  autocomplete="current-password"
                />
              </div>
            </div>

            <div v-if="error" class="error-msg">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.5"/><path d="M12 8v4M12 16h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
              {{ error }}
            </div>

            <button type="submit" class="submit-btn" :disabled="isLoading">
              <span v-if="!isLoading" class="btn-content">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4M10 17l5-5-5-5M15 12H3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Ingresar al Panel
              </span>
              <span v-else class="btn-loading">
                <span class="spinner"></span>
                Verificando...
              </span>
            </button>
          </form>

          <!-- <div class="divider">
            <span>o continúa con</span>
          </div> -->

          <!-- <div class="social-row">
            <button class="social-btn" type="button" title="Google">
              <svg width="20" height="20" viewBox="0 0 24 24"><path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/><path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/><path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z" fill="#FBBC05"/><path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/></svg>
            </button>
            <button class="social-btn" type="button" title="GitHub">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.531 1.032 1.531 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z"/></svg>
            </button>
            <button class="social-btn" type="button" title="Microsoft">
              <svg width="20" height="20" viewBox="0 0 24 24"><rect x="1" y="1" width="10" height="10" fill="#F25022"/><rect x="13" y="1" width="10" height="10" fill="#7FBA00"/><rect x="1" y="13" width="10" height="10" fill="#00A4EF"/><rect x="13" y="13" width="10" height="10" fill="#FFB900"/></svg>
            </button>
          </div> -->
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap');

* { box-sizing: border-box; margin: 0; padding: 0; }

.login-root {
  font-family: 'DM Sans', sans-serif;
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #0f0c29;
  background: linear-gradient(135deg, #0f0c29 0%, #302b63 50%, #24243e 100%);
  overflow: hidden;
  position: relative;
  padding: 20px;
}

/* Blobs */
.blob {
  position: absolute;
  border-radius: 50%;
  filter: blur(80px);
  animation: blobFloat 8s ease-in-out infinite alternate;
  pointer-events: none;
}
.blob-1 { width: 500px; height: 500px; background: rgba(99, 102, 241, 0.25); top: -150px; left: -100px; animation-delay: 0s; }
.blob-2 { width: 400px; height: 400px; background: rgba(236, 72, 153, 0.2); bottom: -100px; right: -80px; animation-delay: 3s; }
.blob-3 { width: 350px; height: 350px; background: rgba(16, 185, 129, 0.15); top: 50%; left: 50%; transform: translate(-50%, -50%); animation-delay: 1.5s; }

@keyframes blobFloat {
  0% { transform: scale(1) translate(0, 0); }
  100% { transform: scale(1.15) translate(30px, -20px); }
}

/* Floating frames */
.floating-frames { position: absolute; inset: 0; pointer-events: none; overflow: hidden; }
.frame { position: absolute; animation: frameDrift linear infinite; opacity: 0.6; }
.frame svg { display: block; }
.frame-1 { width: 100px; top: 10%; left: 5%; animation-duration: 20s; animation-delay: 0s; }
.frame-2 { width: 70px; top: 65%; left: 3%; animation-duration: 25s; animation-delay: -8s; }
.frame-3 { width: 130px; top: 20%; right: 4%; animation-duration: 30s; animation-delay: -5s; }
.frame-4 { width: 85px; bottom: 15%; right: 8%; animation-duration: 22s; animation-delay: -12s; }

@keyframes frameDrift {
  0% { transform: translateY(0) rotate(0deg); }
  33% { transform: translateY(-20px) rotate(5deg); }
  66% { transform: translateY(10px) rotate(-3deg); }
  100% { transform: translateY(0) rotate(0deg); }
}

/* Card */
.login-card {
  position: relative;
  display: flex;
  width: 100%;
  max-width: 900px;
  min-height: 540px;
  border-radius: 28px;
  overflow: hidden;
  box-shadow: 0 40px 100px rgba(0,0,0,0.5), 0 0 0 1px rgba(255,255,255,0.08);
  opacity: 0;
  transform: translateY(40px) scale(0.97);
  transition: opacity 0.7s cubic-bezier(0.16,1,0.3,1), transform 0.7s cubic-bezier(0.16,1,0.3,1);
}
.card-visible { opacity: 1; transform: translateY(0) scale(1); }

/* Left panel */
.left-panel {
  flex: 0 0 42%;
  background: linear-gradient(160deg, #4f46e5 0%, #7c3aed 50%, #ec4899 100%);
  position: relative;
  overflow: hidden;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 40px 32px;
}

.left-panel::before {
  content: '';
  position: absolute;
  inset: 0;
  background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.04'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
}

.left-content { position: relative; z-index: 1; width: 100%; }

.brand-tag {
  display: inline-block;
  background: rgba(255,255,255,0.15);
  backdrop-filter: blur(10px);
  color: rgba(255,255,255,0.9);
  font-size: 11px;
  font-weight: 500;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  padding: 6px 14px;
  border-radius: 100px;
  border: 1px solid rgba(255,255,255,0.2);
  margin-bottom: 20px;
}

.brand-title {
  font-family: 'Syne', sans-serif;
  font-weight: 800;
  line-height: 1;
  margin-bottom: 16px;
}
.brand-word {
  display: block;
  font-size: 34px;
  color: rgba(255,255,255,0.5);
  letter-spacing: -0.02em;
}
.brand-word.accent {
  font-size: 42px;
  color: #fff;
  text-shadow: 0 0 40px rgba(255,255,255,0.4);
}

.brand-sub {
  color: rgba(255,255,255,0.7);
  font-size: 14px;
  line-height: 1.6;
  margin-bottom: 36px;
}

/* Photo grid */
.photo-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 10px;
  margin-bottom: 36px;
}
.photo-cell {
  border-radius: 10px;
  overflow: hidden;
  aspect-ratio: 1;
  cursor: pointer;
  transition: transform 0.3s ease, opacity 0.3s ease;
  animation: cellPulse 4s ease-in-out infinite;
}
.photo-cell:hover { transform: scale(1.08); opacity: 0.9; }
.photo-cell svg { width: 100%; height: 100%; }
.cell-1 { animation-delay: 0s; }
.cell-2 { animation-delay: 0.4s; }
.cell-3 { animation-delay: 0.8s; }
.cell-4 { animation-delay: 1.2s; }
.cell-5 { animation-delay: 1.6s; }
.cell-6 { animation-delay: 2s; }

@keyframes cellPulse {
  0%, 100% { opacity: 0.7; }
  50% { opacity: 1; }
}

.left-footer {
  display: flex;
  gap: 8px;
}
.dot {
  width: 8px; height: 8px;
  border-radius: 50%;
  background: rgba(255,255,255,0.3);
  transition: all 0.3s;
}
.dot.active {
  width: 24px;
  border-radius: 4px;
  background: #fff;
}

/* Right panel */
.right-panel {
  flex: 1;
  background: #fafbff;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 48px 48px;
}

.right-content { width: 100%; max-width: 340px; }

.form-header { margin-bottom: 36px; }
.form-title {
  font-family: 'Syne', sans-serif;
  font-size: 30px;
  font-weight: 700;
  color: #1e1b4b;
  letter-spacing: -0.03em;
  margin-bottom: 6px;
}
.form-subtitle {
  color: #94a3b8;
  font-size: 14px;
}

/* Form */
.login-form { display: flex; flex-direction: column; gap: 20px; }

.field-group { display: flex; flex-direction: column; gap: 8px; }
.field-label {
  font-size: 13px;
  font-weight: 500;
  color: #475569;
  letter-spacing: 0.01em;
}

.input-wrapper {
  position: relative;
  display: flex;
  align-items: center;
}
.input-icon {
  position: absolute;
  left: 14px;
  color: #94a3b8;
  display: flex;
  align-items: center;
  pointer-events: none;
  transition: color 0.2s;
}
.field-input {
  width: 100%;
  padding: 13px 16px 13px 46px;
  border: 2px solid #e8ecf4;
  border-radius: 14px;
  font-family: 'DM Sans', sans-serif;
  font-size: 15px;
  color: #1e1b4b;
  background: #f1f5fd;
  outline: none;
  transition: all 0.25s cubic-bezier(0.16,1,0.3,1);
}
.field-input::placeholder { color: #c4cde0; }
.field-input:focus {
  border-color: #6366f1;
  background: #fff;
  box-shadow: 0 0 0 4px rgba(99,102,241,0.12), 0 4px 16px rgba(99,102,241,0.1);
}
.field-input:focus ~ .input-icon,
.input-wrapper:focus-within .input-icon { color: #6366f1; }

/* Error */
.error-msg {
  display: flex;
  align-items: center;
  gap: 8px;
  background: #fff1f2;
  border: 1px solid #fecdd3;
  color: #e11d48;
  font-size: 13px;
  padding: 12px 14px;
  border-radius: 12px;
}

/* Submit button */
.submit-btn {
  width: 100%;
  padding: 15px;
  border: none;
  border-radius: 14px;
  background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
  color: #fff;
  font-family: 'Syne', sans-serif;
  font-size: 15px;
  font-weight: 600;
  letter-spacing: 0.05em;
  text-transform: uppercase;
  cursor: pointer;
  position: relative;
  overflow: hidden;
  transition: all 0.3s cubic-bezier(0.16,1,0.3,1);
  box-shadow: 0 8px 24px rgba(99,102,241,0.35);
}
.submit-btn::before {
  content: '';
  position: absolute;
  inset: 0;
  background: linear-gradient(135deg, rgba(255,255,255,0.2), transparent);
  opacity: 0;
  transition: opacity 0.3s;
}
.submit-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 12px 32px rgba(99,102,241,0.5);
}
.submit-btn:hover:not(:disabled)::before { opacity: 1; }
.submit-btn:active:not(:disabled) { transform: translateY(0); }
.submit-btn:disabled { opacity: 0.7; cursor: not-allowed; }

.btn-content, .btn-loading {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
}

.spinner {
  width: 16px; height: 16px;
  border: 2px solid rgba(255,255,255,0.3);
  border-top-color: white;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

/* Divider */
.divider {
  display: flex;
  align-items: center;
  gap: 12px;
  margin: 28px 0 20px;
  color: #c4cde0;
  font-size: 13px;
}
.divider::before, .divider::after {
  content: '';
  flex: 1;
  height: 1px;
  background: #e8ecf4;
}

/* Social */
.social-row {
  display: flex;
  gap: 12px;
  justify-content: center;
}
.social-btn {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  height: 48px;
  border: 2px solid #e8ecf4;
  border-radius: 14px;
  background: #fff;
  cursor: pointer;
  transition: all 0.25s cubic-bezier(0.16,1,0.3,1);
  color: #64748b;
}
.social-btn:hover {
  border-color: #6366f1;
  background: #f5f3ff;
  transform: translateY(-2px);
  box-shadow: 0 6px 18px rgba(99,102,241,0.15);
}

/* Responsive */
@media (max-width: 640px) {
  .left-panel { display: none; }
  .right-panel { padding: 40px 24px; }
  .login-card { max-width: 400px; }
}
</style>