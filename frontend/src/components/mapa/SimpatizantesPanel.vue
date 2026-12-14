<template>
  <Teleport to="body">
    <div class="fixed inset-0 z-[1100] flex items-end sm:items-center justify-center p-0 sm:p-4" @click.self="$emit('close')">
      <!-- Panel -->
      <div class="w-full sm:w-[480px] max-h-[85vh] bg-white rounded-t-2xl sm:rounded-2xl shadow-2xl flex flex-col overflow-hidden animate-slide-up">

        <!-- ── Header ────────────────────────────────────────────── -->
        <div class="flex-shrink-0 bg-gradient-to-r from-blue-700 to-blue-900 text-white px-5 py-4">
          <div class="flex items-start justify-between mb-3">
            <div class="min-w-0">
              <div class="flex items-center gap-2 mb-1">
                <UsersIcon class="w-4 h-4 opacity-80" />
                <span class="text-xs font-medium uppercase tracking-wider opacity-80">Gestión de Simpatizantes</span>
              </div>
              <h3 class="text-base font-bold truncate">{{ titulo }}</h3>
              <p class="text-xs opacity-70 mt-0.5">{{ subtitulo }}</p>
            </div>
            <div class="flex items-center gap-1.5 ml-3 flex-shrink-0">
              <button
                class="px-2.5 py-1 rounded-full bg-emerald-500 hover:bg-emerald-400 text-white text-xs font-bold flex items-center gap-1 transition cursor-pointer shadow-xs"
                @click="$emit('nuevo-simpatizante', { territorio_id: territorioId, puesto_id: puestoId, mesa })"
                title="Registrar nuevo simpatizante en esta ubicación"
              >
                <span>➕</span>
                <span>Nuevo</span>
              </button>
              <button
                class="w-7 h-7 rounded-full bg-white/20 hover:bg-white/30 flex items-center justify-center transition cursor-pointer"
                @click="$emit('close')"
              >
                <XMarkIcon class="w-4 h-4" />
              </button>
            </div>
          </div>

          <!-- Stats rápidas reales -->
          <div class="grid grid-cols-4 gap-1.5">
            <div class="bg-white/15 rounded-lg p-1.5 text-center">
              <p class="text-lg font-bold">{{ totalBase.toLocaleString('es-CO') }}</p>
              <p class="text-[10px] opacity-75">Total</p>
            </div>
            <div class="bg-white/15 rounded-lg p-1.5 text-center">
              <p class="text-lg font-bold text-emerald-300">{{ totalValidados.toLocaleString('es-CO') }}</p>
              <p class="text-[10px] opacity-75">Validados</p>
            </div>
            <div class="bg-white/15 rounded-lg p-1.5 text-center">
              <p class="text-lg font-bold text-amber-300">{{ totalPendientes.toLocaleString('es-CO') }}</p>
              <p class="text-[10px] opacity-75">Pendientes</p>
            </div>
            <div class="bg-white/15 rounded-lg p-1.5 text-center">
              <p class="text-lg font-bold text-cyan-200">{{ totalVotaron.toLocaleString('es-CO') }}</p>
              <p class="text-[10px] opacity-75">Votaron</p>
            </div>
          </div>
        </div>

        <!-- ── Filtros ────────────────────────────────────────────── -->
        <div class="flex-shrink-0 px-4 py-2 border-b border-gray-100 flex items-center gap-2">
          <MagnifyingGlassIcon class="w-4 h-4 text-gray-400 flex-shrink-0" />
          <input
            v-model="busqueda"
            type="text"
            placeholder="Buscar por nombre o cédula..."
            class="flex-1 text-sm outline-none text-gray-700 placeholder-gray-400"
            @input="onBuscar"
          />
          <button
            v-if="mesa"
            class="text-[11px] bg-indigo-100 text-indigo-800 font-bold px-2 py-1 rounded-full flex items-center gap-1 cursor-pointer"
            @click="$emit('clear-mesa')"
            title="Quitar filtro de mesa"
          >
            <span>Mesa {{ mesa }}</span>
            <span>✕</span>
          </button>
          <select
            v-model="filtroEstado"
            class="text-xs border border-gray-200 rounded-lg px-2 py-1.5 text-gray-600 outline-none"
            @change="cargar(1)"
          >
            <option value="">Todos</option>
            <option value="validado">Validados</option>
            <option value="borrador">Borradores</option>
            <option value="pendiente_evidencia">Pend. Evidencia</option>
          </select>
        </div>

        <!-- ── Lista ──────────────────────────────────────────────── -->
        <div class="flex-1 overflow-y-auto">

          <!-- Loading -->
          <div v-if="loading" class="flex flex-col items-center justify-center gap-3 py-16">
            <div class="w-8 h-8 border-3 border-blue-200 border-t-blue-600 rounded-full animate-spin" />
            <p class="text-sm text-gray-400">Cargando simpatizantes…</p>
          </div>

          <!-- Lista de simpatizantes -->
          <div v-else-if="simpatizantesFiltrados.length">
            <div
              v-for="s in simpatizantesFiltrados"
              :key="s.id"
              class="flex items-center gap-3 px-4 py-3 border-b border-gray-50 hover:bg-gray-50 transition-colors"
            >
              <!-- Avatar inicial -->
              <div
                class="w-9 h-9 rounded-full flex items-center justify-center flex-shrink-0 text-sm font-bold"
                :class="s.estado === 'validado' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'"
              >
                {{ s.nombres?.charAt(0) ?? '?' }}{{ s.apellidos?.charAt(0) ?? '' }}
              </div>

              <!-- Info -->
              <div class="flex-1 min-w-0">
                <p class="text-sm font-semibold text-gray-900 truncate">{{ s.nombre_completo }}</p>
                <div class="flex items-center gap-2 mt-0.5 flex-wrap">
                  <span
                    class="text-xs px-1.5 py-0.5 rounded-full font-medium"
                    :class="s.estado === 'validado'
                      ? 'bg-emerald-100 text-emerald-700'
                      : 'bg-amber-100 text-amber-700'"
                  >
                    {{ s.estado === 'validado' ? 'Validado' : 'Pendiente' }}
                  </span>
                  <span v-if="s.puesto_nombre" class="text-xs text-gray-400 truncate">
                    📍 {{ s.puesto_nombre }}
                  </span>
                  <span v-if="s.mesa" class="text-xs text-gray-400">
                    Mesa {{ s.mesa }}
                  </span>
                </div>
              </div>

              <!-- Acciones directas: Validar, Votar y Ver Ficha -->
              <div class="flex items-center gap-1.5 flex-shrink-0">
                <button
                  v-if="s.estado !== 'validado'"
                  class="px-2 py-1 rounded-full text-[10px] font-bold bg-amber-50 hover:bg-emerald-100 text-amber-800 hover:text-emerald-800 border border-amber-200 transition cursor-pointer"
                  @click="validarRapido(s)"
                  title="Validar simpatizante"
                >
                  ✓ Validar
                </button>
                <button
                  class="px-2 py-1 rounded-full text-[11px] font-bold transition flex items-center gap-1 cursor-pointer"
                  :class="s.ha_votado
                    ? 'bg-emerald-100 text-emerald-800 border border-emerald-200'
                    : 'bg-gray-100 hover:bg-blue-50 text-gray-700 hover:text-blue-700 border border-gray-200'"
                  @click="alternarVoto(s)"
                  title="Marcar o desmarcar voto Día D"
                >
                  <span>{{ s.ha_votado ? '✓ Votó' : '⚪ Voto' }}</span>
                </button>
                <button
                  class="w-7 h-7 rounded-full bg-gray-100 hover:bg-blue-100 text-gray-600 hover:text-blue-700 flex items-center justify-center text-xs transition cursor-pointer"
                  @click="irADetalle(s.id)"
                  title="Ver o editar ficha completa"
                >
                  ✏️
                </button>
              </div>
            </div>

            <!-- Paginación -->
            <div v-if="totalPaginas > 1" class="flex items-center justify-between px-4 py-3 border-t border-gray-100">
              <button
                :disabled="paginaActual <= 1"
                class="flex items-center gap-1 text-xs font-medium text-blue-600 disabled:text-gray-300 disabled:cursor-not-allowed"
                @click="cargar(paginaActual - 1)"
              >
                <ChevronLeftIcon class="w-4 h-4" /> Anterior
              </button>
              <span class="text-xs text-gray-500">{{ paginaActual }} / {{ totalPaginas }}</span>
              <button
                :disabled="paginaActual >= totalPaginas"
                class="flex items-center gap-1 text-xs font-medium text-blue-600 disabled:text-gray-300 disabled:cursor-not-allowed"
                @click="cargar(paginaActual + 1)"
              >
                Siguiente <ChevronRightIcon class="w-4 h-4" />
              </button>
            </div>
          </div>

          <!-- Sin resultados -->
          <div v-else class="flex flex-col items-center justify-center gap-3 py-16 text-gray-400">            <UsersIcon class="w-10 h-10" />
            <p class="text-sm font-medium">Sin simpatizantes encontrados</p>
            <p v-if="busqueda" class="text-xs">Intenta con otro nombre</p>
          </div>
        </div>

      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue'
import { useRouter } from 'vue-router'
import {
  XMarkIcon, UsersIcon, MagnifyingGlassIcon,
  ChevronLeftIcon, ChevronRightIcon,
} from '@heroicons/vue/24/outline'
import { mapaService } from '@/services/mapaService'
import api from '@/services/api'

const router = useRouter()

const props = defineProps({
  territorioId: { type: [Number, String], required: true },
  titulo:       { type: String, default: 'Simpatizantes' },
  subtitulo:    { type: String, default: '' },
  puestoId:     { type: [Number, String], default: null },
  mesa:         { type: [Number, String], default: null },
  campanaId:    { type: [Number, String], default: 1 },
})
const emit = defineEmits(['close', 'nuevo-simpatizante', 'clear-mesa'])

const simpatizantes      = ref([])
const loading            = ref(false)
const busqueda           = ref('')
const filtroEstado       = ref('')
const total              = ref(0)
const totalBase          = ref(0)
const totalValidados     = ref(0)
const totalPendientes    = ref(0)
const totalVotaron       = ref(0)
const paginaActual       = ref(1)
const totalPaginas       = ref(1)
let   busquedaTimer      = null

const simpatizantesFiltrados = simpatizantes

async function cargar(pagina = 1) {
  loading.value = true
  paginaActual.value = pagina
  try {
    const params = {
      campana_id: props.campanaId,
      por_pagina: 20,
      pagina,
    }
    if (props.puestoId)     params.puesto_id = props.puestoId
    if (props.mesa)         params.mesa      = props.mesa
    if (filtroEstado.value) params.estado    = filtroEstado.value
    if (busqueda.value.trim()) params.buscar = busqueda.value.trim()

    const { data } = await mapaService.simpatizantesTerritorio(props.territorioId, params)
    simpatizantes.value   = data.data ?? []
    total.value           = data.meta?.total ?? simpatizantes.value.length
    totalBase.value       = data.meta?.total_base ?? total.value
    totalValidados.value  = data.meta?.total_validados ?? simpatizantes.value.filter(s => s.estado === 'validado').length
    totalPendientes.value = data.meta?.total_pendientes ?? simpatizantes.value.filter(s => s.estado !== 'validado').length
    totalVotaron.value    = data.meta?.total_votaron ?? simpatizantes.value.filter(s => s.ha_votado).length
    totalPaginas.value    = data.meta?.total_paginas ?? 1
  } catch (e) {
    simpatizantes.value = []
    console.error('Error cargando simpatizantes', e)
  } finally {
    loading.value = false
  }
}

async function alternarVoto(s) {
  try {
    const resp = await api.post(`/mapa/simpatizantes/${s.id}/toggle-voto`)
    s.ha_votado = resp.data?.ha_votado
    s.hora_voto = resp.data?.hora_voto
    totalVotaron.value += s.ha_votado ? 1 : -1
  } catch (e) {
    console.error('Error al alternar voto', e)
  }
}

async function validarRapido(s) {
  try {
    await api.post(`/simpatizantes/${s.id}/cambiar-estado`, { estado: 'validado' })
    s.estado = 'validado'
    totalValidados.value += 1
    totalPendientes.value = Math.max(0, totalPendientes.value - 1)
  } catch (e) {
    console.error('Error al validar simpatizante', e)
  }
}

function irADetalle(id) {
  emit('close')
  router.push(`/simpatizantes/${id}`)
}

function onBuscar() {
  clearTimeout(busquedaTimer)
  busquedaTimer = setTimeout(() => cargar(1), 300)
}

watch(() => props.mesa, () => cargar(1))

onMounted(() => cargar(1))
</script>

<style scoped>
@keyframes slide-up {
  from { transform: translateY(30px); opacity: 0; }
  to   { transform: translateY(0);    opacity: 1; }
}
.animate-slide-up { animation: slide-up 0.22s ease-out; }
</style>
