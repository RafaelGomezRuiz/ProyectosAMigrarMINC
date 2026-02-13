<script setup lang="ts">
import PublicHeader from './components/PublicHeader.vue'
</script>

<template>
  <div class="app">
    <PublicHeader />
    <main class="main">
      <RouterView />
    </main>

    <footer class="footer">
      <div class="container">
        <div class="footerBrand">Galería</div>
        <div class="footerLinks">
          <RouterLink to="/">Inicio</RouterLink>
        </div>
      </div>
    </footer>
  </div>
</template>

<style scoped>
.app {
  min-height: 100vh;
  background: #fff;
  color: #0b1a2b;
}

.main {
  min-height: 70vh;
}

.container {
  max-width: 1180px;
  margin: 0 auto;
  padding: 0 18px;
}

.footer {
  border-top: 1px solid #eef2f6;
  background: #fff;
  padding: 26px 0;
  margin-top: 40px;
}

.footer .container {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 14px;
}

.footerBrand {
  font-weight: 800;
  color: #0b1a2b;
}

.footerLinks a {
  color: #2a4b73;
  text-decoration: none;
  font-weight: 600;
}
.footerLinks a:hover {
  text-decoration: underline;
}
</style>
