<!-- src/views/NotFound.vue -->
<template>
  <div class="flex flex-col items-center justify-center min-h-screen bg-gray-100 p-4 text-center">
    <h1 class="text-8xl font-bold text-gray-800">404</h1>
    <p class="text-2xl mt-4 text-gray-600">Página no encontrada</p>
    <p class="mt-2 text-gray-500">La ruta que intentas acceder no existe o fue movida.</p>

    <router-link
      to="/"
      class="mt-8 px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition"
    >
      Volver al Inicio
    </router-link>
  </div>
</template>

<script setup>
// No necesita lógica por ahora
</script>