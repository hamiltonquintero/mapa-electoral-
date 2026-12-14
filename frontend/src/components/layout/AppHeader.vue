<template>
  <header class="h-12 bg-white border-b border-slate-200 flex items-center justify-between gap-3 px-4 flex-shrink-0 z-20">
    <div class="flex items-center gap-2.5 min-w-0">
      <!-- Toggle sidebar -->
      <button
        class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition cursor-pointer flex-shrink-0"
        title="Mostrar / ocultar menú lateral"
        @click="$emit('toggle-sidebar')"
      >
        <Bars3Icon class="w-4 h-4" />
      </button>

      <!-- Navegación Principal en 1 sola línea (sin envolver texto) -->
      <nav class="hidden md:flex items-center gap-1 bg-slate-100 p-1 rounded-xl border border-slate-200/80 whitespace-nowrap">
        <button
          type="button"
          class="px-3 py-1 rounded-lg text-xs font-bold transition flex items-center gap-1.5 cursor-pointer whitespace-nowrap"
          :class="route.path === '/mapa'
            ? 'bg-white text-blue-700 shadow-2xs'
            : 'text-slate-600 hover:text-slate-900 hover:bg-white/60'"
          @click="$router.push('/mapa')"
        >
          <span>🗺️</span>
          <span>Mapa</span>
        </button>

        <button
          type="button"
          class="px-3 py-1 rounded-lg text-xs font-bold transition flex items-center gap-1.5 cursor-pointer whitespace-nowrap"
          :class="route.path === '/power-bi'
            ? 'bg-slate-900 text-emerald-400 shadow-2xs'
            : 'text-slate-600 hover:text-slate-900 hover:bg-white/60'"
          @click="$router.push('/power-bi')"
        >
          <span>📊</span>
          <span>Base de Datos (Power BI)</span>
        </button>

        <button
          type="button"
          class="px-3 py-1 rounded-lg text-xs font-bold transition flex items-center gap-1.5 cursor-pointer whitespace-nowrap"
          :class="route.path === '/estructura-mando'
            ? 'bg-blue-600 text-white shadow-2xs'
            : 'text-slate-600 hover:text-slate-900 hover:bg-white/60'"
          @click="$router.push('/estructura-mando')"
        >
          <span>📞</span>
          <span>Líderes y Mando</span>
        </button>

        <button
          type="button"
          class="px-3 py-1 rounded-lg text-xs font-bold transition flex items-center gap-1.5 cursor-pointer whitespace-nowrap"
          :class="route.path === '/simpatizantes/nuevo'
            ? 'bg-emerald-600 text-white shadow-2xs'
            : 'text-emerald-700 hover:text-emerald-900 hover:bg-emerald-50'"
          @click="$router.push('/simpatizantes/nuevo')"
        >
          <span>📋</span>
          <span>Digitar Planillas</span>
        </button>
      </nav>
    </div>

    <!-- Derecha: Buscador global + Salir -->
    <div class="flex items-center gap-2 flex-shrink-0">
      <BuscadorGlobal />

      <button
        class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-rose-50 text-slate-600 hover:text-rose-600 flex items-center justify-center transition cursor-pointer"
        title="Cerrar sesión"
        @click="auth.logout(); $router.push('/login')"
      >
        <ArrowRightOnRectangleIcon class="w-4 h-4" />
      </button>
    </div>
  </header>
</template>

<script setup>
import { useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { Bars3Icon, ArrowRightOnRectangleIcon } from '@heroicons/vue/24/outline'
import BuscadorGlobal from '@/components/mapa/BuscadorGlobal.vue'

defineEmits(['toggle-sidebar'])

const route = useRoute()
const auth  = useAuthStore()
</script>
