<template>
  <header class="header">
    <div class="container">
      <a class="brand" href="/">
        <img class="logo" src="/assets/logo.png" alt="Logo" />
        <div class="brandText">
          <div class="brandTop">MINISTERIO DE CULTURA</div>
          <div class="brandMid">REPÚBLICA DOMINICANA</div>
        </div>
      </a>

      <nav class="nav">
        <RouterLink to="/" class="navLink">INICIO</RouterLink>
        <RouterLink to="/fotos" class="navLink">FOTOS</RouterLink>
      </nav>
    </div>
  </header>
</template>

<script setup lang="ts">
// sin noop (vue-tsc fallaba por TS6133)
</script>

<style scoped>
.header {
  background: #fff;
  border-bottom: 1px solid #eef2f6;
}

.container {
  max-width: 1180px;
  margin: 0 auto;
  padding: 18px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.brand {
  display: flex;
  gap: 14px;
  align-items: center;
  text-decoration: none;
  color: inherit;
}

.logo {
  width: 102px;
  height: 102px;
  object-fit: contain;
}

.brandText {
  line-height: 1.1;
}
.brandTop {
  font-size: 12px;
  letter-spacing: 0.16em;
  color: #2a4b73;
  font-weight: 700;
}
.brandMid {
  font-size: 20px;
  letter-spacing: 0.08em;
  font-weight: 800;
  color: #0b1a2b;
}

.nav {
  display: flex;
  gap: 26px;
  align-items: center;
}

.navLink {
  text-decoration: none;
  font-weight: 700;
  letter-spacing: 0.08em;
  color: #2a4b73;
  font-size: 13px;
}
.navLink:hover {
  color: #0b1a2b;
}

@media (max-width: 860px) {
  .brandText {
    display: none;
  }
  .nav {
    gap: 14px;
  }
}
</style>
