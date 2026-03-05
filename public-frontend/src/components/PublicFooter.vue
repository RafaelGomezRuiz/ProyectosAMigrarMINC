<template>
  <footer class="bg-white border-t border-gray-200">
    <!-- Main footer content -->
    <div class="max-w-7xl mx-auto px-6 py-16">
      <div class="grid grid-cols-1 md:grid-cols-3 gap-12 mb-12">
        
        <!-- About -->
        <div>
          <h3 class="text-lg font-light text-gray-900 mb-4">Ministerio de Cultura</h3>
          <p class="text-sm text-gray-600 leading-relaxed">
            Repositorio digital de patrimonio cultural. Preservando y compartiendo nuestra riqueza artística con el mundo.
          </p>
        </div>

        <!-- Contact -->
        <div>
          <h3 class="text-lg font-light text-gray-900 mb-4">Contacto</h3>
          <ul class="space-y-3 text-sm text-gray-600">
            <li class="flex items-center gap-3 hover:text-gray-900 transition-colors">
              <i class="pi pi-phone text-gray-400 text-xs"></i>
              <span>(809) 221-4141</span>
            </li>
            <li class="flex items-center gap-3 hover:text-gray-900 transition-colors">
              <i class="pi pi-envelope text-gray-400 text-xs"></i>
              <a href="mailto:info@cultura.gob.do" class="hover:text-gray-900">
                info@cultura.gob.do
              </a>
            </li>
            <li class="flex items-start gap-3 text-gray-600">
              <i class="pi pi-map-marker text-gray-400 text-xs mt-0.5 shrink-0"></i>
              <span class="text-sm leading-relaxed">Ave. George Washington, Santo Domingo</span>
            </li>
          </ul>
        </div>

        <!-- Links & Social -->
        <div>
          <h3 class="text-lg font-light text-gray-900 mb-4">Enlaces</h3>
          <ul class="space-y-2 text-sm text-gray-600 mb-6">
            <li>
              <a href="#" class="hover:text-gray-900 transition-colors">Términos de Uso</a>
            </li>
            <li>
              <a href="#" class="hover:text-gray-900 transition-colors">Políticas de Privacidad</a>
            </li>
            <li>
              <a href="#" class="hover:text-gray-900 transition-colors">Preguntas Frecuentes</a>
            </li>
          </ul>
          
          <!-- Social Media -->
          <div class="flex gap-4">
            <a href="https://www.facebook.com/miculturard" target="_blank"
               class="w-7 h-7 text-gray-400 hover:text-gray-900 transition-colors">
              <i class="pi pi-facebook text-sm"></i>
            </a>
            <a href="https://www.instagram.com/miculturard" target="_blank"
               class="w-7 h-7 text-gray-400 hover:text-gray-900 transition-colors">
              <i class="pi pi-instagram text-sm"></i>
            </a>
            <a href="https://twitter.com/miculturard" target="_blank"
               class="w-7 h-7 text-gray-400 hover:text-gray-900 transition-colors">
              <i class="pi pi-twitter text-sm"></i>
            </a>
            <a href="https://www.youtube.com/@MinisteriodeCulturaRD" target="_blank"
               class="w-7 h-7 text-gray-400 hover:text-gray-900 transition-colors">
              <i class="pi pi-youtube text-sm"></i>
            </a>
          </div>
        </div>

      </div>
    </div>

    <!-- Bottom bar -->
    <div class="border-t border-gray-200 bg-gray-50">
      <div class="max-w-7xl mx-auto px-6 py-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-gray-500">
        <span>© {{ new Date().getFullYear() }} Ministerio de Cultura, República Dominicana</span>
        <!-- <span>Desarrollado por <span class="text-gray-700 font-medium">OGTIC</span></span> -->
      </div>
    </div>
  </footer>
</template>