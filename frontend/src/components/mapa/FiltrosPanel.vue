<template>
  <div class="bg-white">
    <!-- Cabecera del panel de filtros -->
    <div class="flex items-center justify-between px-4 py-2.5 hover:bg-gray-50/80 transition">
      <button
        type="button"
        class="flex items-center gap-2 text-xs font-bold text-gray-700 cursor-pointer flex-1 text-left"
        @click="open = !open"
      >
        <FunnelIcon class="w-3.5 h-3.5 text-blue-600" />
        <span>Filtros Inteligentes</span>
        <span
          v-if="activeChips.length"
          class="bg-blue-600 text-white text-[10px] font-black px-1.5 py-0.2 rounded-full"
        >
          {{ activeChips.length }}
        </span>
      </button>

      <div class="flex items-center gap-2">
        <button
          v-if="activeChips.length"
          type="button"
          class="text-[11px] font-bold text-rose-600 hover:text-rose-800 cursor-pointer"
          @click="limpiarTodo"
        >
          Limpiar
        </button>
        <button type="button" class="text-gray-400 hover:text-gray-700 cursor-pointer" @click="open = !open">
          <ChevronDownIcon class="w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': open }" />
        </button>
      </div>
    </div>

    <!-- Chips de filtros activos (siempre visibles aunque el acordeón esté cerrado) -->
    <div v-if="activeChips.length && !open" class="px-4 pb-2.5 flex flex-wrap gap-1.5">
      <button
        v-for="chip in activeChips"
        :key="chip.key"
        type="button"
        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-800 border border-blue-200 hover:bg-blue-100 transition cursor-pointer"
        @click="quitarChip(chip.key)"
      >
        <span>{{ chip.label }}</span>
        <span class="text-blue-500 font-black">✕</span>
      </button>
    </div>

    <!-- Cuerpo desplegable de filtros facetados (Estilo ArcGIS / NationBuilder) -->
    <Transition name="slide">
      <div v-if="open" class="px-4 pb-3.5 pt-1 space-y-3 border-t border-gray-100 bg-slate-50/50">

        <!-- 1. Estado de Verificación -->
        <div>
          <label class="block text-[10px] font-extrabold text-gray-500 uppercase tracking-wider mb-1.5">
            Estado del Simpatizante
          </label>
          <div class="grid grid-cols-2 gap-1">
            <button
              v-for="opt in opcionesEstado"
              :key="opt.value ?? 'all'"
              type="button"
              class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition text-left flex items-center justify-between cursor-pointer border"
              :class="filtros.estado === opt.value
                ? 'bg-blue-600 text-white border-blue-600 shadow-2xs'
                : 'bg-white text-gray-700 border-gray-200/80 hover:bg-blue-50/50'"
              @click="setFiltro('estado', filtros.estado === opt.value ? null : opt.value)"
            >
              <span class="truncate">{{ opt.label }}</span>
              <span v-if="filtros.estado === opt.value" class="text-[10px]">✓</span>
            </button>
          </div>
        </div>

        <!-- 2. Monitoreo Día D (Asistencia a Urnas) -->
        <div>
          <label class="block text-[10px] font-extrabold text-gray-500 uppercase tracking-wider mb-1.5">
            Asistencia Día D (Urnas)
          </label>
          <div class="grid grid-cols-3 gap-1">
            <button
              v-for="opt in opcionesDiaD"
              :key="opt.value ?? 'all-diad'"
              type="button"
              class="px-2 py-1.5 rounded-lg text-[11px] font-bold transition text-center cursor-pointer border"
              :class="filtros.ha_votado === opt.value
                ? 'bg-amber-600 text-white border-amber-600 shadow-2xs'
                : 'bg-white text-gray-700 border-gray-200/80 hover:bg-amber-50/50'"
              @click="setFiltro('ha_votado', filtros.ha_votado === opt.value ? null : opt.value)"
            >
              {{ opt.label }}
            </button>
          </div>
        </div>

        <!-- 3. Cobertura de Puestos de Votación -->
        <div>
          <label class="block text-[10px] font-extrabold text-gray-500 uppercase tracking-wider mb-1.5">
            Filtro de Puestos en el Mapa
          </label>
          <div class="grid grid-cols-2 gap-1">
            <button
              v-for="opt in opcionesCobertura"
              :key="opt.value ?? 'all-cob'"
              type="button"
              class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition text-left flex items-center justify-between cursor-pointer border"
              :class="filtros.cobertura_puestos === opt.value
                ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs'
                : 'bg-white text-gray-700 border-gray-200/80 hover:bg-indigo-50/50'"
              @click="setFiltro('cobertura_puestos', filtros.cobertura_puestos === opt.value ? null : opt.value)"
            >
              <span class="truncate">{{ opt.label }}</span>
              <span v-if="filtros.cobertura_puestos === opt.value" class="text-[10px]">✓</span>
            </button>
          </div>
        </div>

        <!-- 4. Campaña (si hay múltiples campañas) -->
        <div v-if="mapa.campanas.length > 1">
          <label class="block text-[10px] font-extrabold text-gray-500 uppercase tracking-wider mb-1">
            Campaña Electoral
          </label>
          <select
            :value="filtros.campana_id"
            class="w-full text-xs border border-gray-200 rounded-lg px-2.5 py-1.5 bg-white text-gray-800 font-semibold outline-none focus:border-blue-500"
            @change="setFiltro('campana_id', Number($event.target.value) || null)"
          >
            <option v-for="c in mapa.campanas" :key="c.id" :value="c.id">
              {{ c.nombre }}
            </option>
          </select>
        </div>

      </div>
    </Transition>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import { FunnelIcon, ChevronDownIcon } from '@heroicons/vue/20/solid'
import { useMapaStore } from '@/stores/mapa'

const props = defineProps({
  filtros: { type: Object, default: () => ({}) },
})
const emits = defineEmits(['update'])

const mapa = useMapaStore()
const open = ref(false)

const opcionesEstado = [
  { value: null,                  label: '🌐 Todos' },
  { value: 'validado',            label: '✓ Validados' },
  { value: 'borrador',            label: '⏳ Borradores' },
  { value: 'pendiente_evidencia', label: '📎 Sin Evidencia' },
]

const opcionesDiaD = [
  { value: null,         label: 'Todos' },
  { value: 'votaron',    label: '✅ Votaron' },
  { value: 'pendientes', label: '⏳ Faltan' },
]

const opcionesCobertura = [
  { value: null,            label: '📍 Todos los puestos' },
  { value: 'con_votantes',  label: '🔥 Con simpatizantes' },
  { value: 'sin_votantes',  label: '⚠️ En cero (0)' },
  { value: 'criticos',      label: '🚨 Críticos (<35%)' },
]

const activeChips = computed(() => {
  const chips = []
  if (props.filtros.estado) {
    const found = opcionesEstado.find(o => o.value === props.filtros.estado)
    chips.push({ key: 'estado', label: found?.label || props.filtros.estado })
  }
  if (props.filtros.ha_votado) {
    chips.push({
      key: 'ha_votado',
      label: props.filtros.ha_votado === 'votaron' ? '✅ Ya Votaron' : '⏳ Faltan por Votar',
    })
  }
  if (props.filtros.cobertura_puestos) {
    const found = opcionesCobertura.find(o => o.value === props.filtros.cobertura_puestos)
    chips.push({ key: 'cobertura_puestos', label: found?.label || props.filtros.cobertura_puestos })
  }
  if ((props.filtros.busqueda_puesto || '').trim()) {
    chips.push({ key: 'busqueda_puesto', label: `🔍 "${props.filtros.busqueda_puesto}"` })
  }
  return chips
})

function setFiltro(key, value) {
  emits('update', { [key]: value })
}

function quitarChip(key) {
  emits('update', { [key]: key === 'busqueda_puesto' ? '' : null })
}

function limpiarTodo() {
  mapa.limpiarFiltros()
}
</script>

<style scoped>
.slide-enter-active, .slide-leave-active { transition: max-height 0.22s ease, opacity 0.18s ease; overflow: hidden; }
.slide-enter-from, .slide-leave-to       { max-height: 0; opacity: 0; }
.slide-enter-to, .slide-leave-from       { max-height: 360px; opacity: 1; }
</style>
