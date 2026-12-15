<template>
  <div class="p-4 sm:p-6 max-w-[1600px] mx-auto space-y-4">
    <!-- ── Cabecera + Cinta KPI estilo Power BI ──────────────── -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
      <div>
        <div class="flex items-center gap-2">
          <span class="text-lg">📊</span>
          <h2 class="text-lg font-extrabold text-slate-900">Sábana General de Simpatizantes (Centro Sur)</h2>
        </div>
        <p class="text-xs text-slate-500 mt-0.5">
          Vista matricial completa estilo Excel / Power BI con todos los campos del registro electoral
        </p>
      </div>

      <!-- Cinta de Indicadores Rápidos (Power BI Cards) -->
      <div class="flex flex-wrap items-center gap-2">
        <div class="bg-white border border-slate-200 rounded-lg px-3 py-1.5 shadow-2xs text-xs flex items-center gap-2">
          <span class="text-slate-500 font-semibold">Registros:</span>
          <span class="font-black text-slate-900 text-sm">{{ (pagination?.total ?? simpatizantes.length).toLocaleString('es-CO') }}</span>
        </div>
        <div class="bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-1.5 shadow-2xs text-xs flex items-center gap-2">
          <span class="text-emerald-700 font-semibold">Validados (pág):</span>
          <span class="font-black text-emerald-800 text-sm">{{ kpisPagina.validados }}</span>
        </div>
        <div class="bg-purple-50 border border-purple-200 rounded-lg px-3 py-1.5 shadow-2xs text-xs flex items-center gap-2">
          <span class="text-purple-700 font-semibold">Votaron Día D (pág):</span>
          <span class="font-black text-purple-800 text-sm">{{ kpisPagina.votaron }}</span>
        </div>

        <button
          type="button"
          class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-3 py-2 rounded-lg flex items-center gap-1.5 shadow-xs transition cursor-pointer"
          @click="exportarExcelCSV"
        >
          <span>📥</span>
          <span>Exportar a Excel (.CSV)</span>
        </button>

        <RouterLink
          v-if="auth.hasPermission('simpatizante.crear')"
          to="/simpatizantes/nuevo"
          class="btn-primary btn-sm"
        >
          <PlusIcon class="w-4 h-4" />
          Nuevo Simpatizante
        </RouterLink>
      </div>
    </div>

    <!-- ── Barra de Filtros Facetados (Slicers Power BI) ─────── -->
    <div class="card p-3.5 space-y-3 bg-slate-900 text-white border-slate-800">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5">
        <!-- 1. Búsqueda instantánea -->
        <div class="lg:col-span-2">
          <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">
            Búsqueda Global (Nombre, Apellido o Cédula)
          </label>
          <input
            v-model="filtros.buscar"
            type="search"
            class="w-full bg-slate-800 text-white placeholder-slate-400 text-xs border border-slate-700 rounded-lg px-3 py-1.5 outline-none focus:border-blue-400"
            placeholder="🔍 Escribe para filtrar en vivo…"
            @input="onBuscarInput"
            @keyup.enter="cargar(1)"
          />
        </div>

        <!-- 2. Municipio / Zona -->
        <div>
          <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">
            Municipio / Comuna / Zona
          </label>
          <select
            v-model="filtros.territorio_id"
            class="w-full bg-slate-800 text-white text-xs border border-slate-700 rounded-lg px-2.5 py-1.5 outline-none focus:border-blue-400"
            @change="onMunicipioChange"
          >
            <option value="">Todos (Centro Sur)</option>
            <optgroup v-for="mun in municipios" :key="mun.id" :label="mun.nombre">
              <option :value="mun.id">{{ mun.nombre }} (Todo el municipio)</option>
              <option
                v-for="zona in mun.zonas"
                :key="zona.id"
                :value="zona.id"
              >
                &nbsp;&nbsp;↳ {{ zona.nombre }}
              </option>
            </optgroup>
          </select>
        </div>

        <!-- 3. Puesto de Votación -->
        <div>
          <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">
            Puesto de Votación
          </label>
          <select
            v-model="filtros.puesto_id"
            class="w-full bg-slate-800 text-white text-xs border border-slate-700 rounded-lg px-2.5 py-1.5 outline-none focus:border-blue-400"
            :disabled="!puestosDisponibles.length"
            @change="cargar(1)"
          >
            <option value="">{{ filtros.territorio_id ? 'Todos los puestos' : 'Selecciona municipio…' }}</option>
            <option v-for="p in puestosDisponibles" :key="p.id" :value="p.id">
              {{ p.nombre }} ({{ p.conteo ?? 0 }})
            </option>
          </select>
        </div>

        <!-- 4. Estado -->
        <div>
          <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">
            Estado
          </label>
          <select
            v-model="filtros.estado"
            class="w-full bg-slate-800 text-white text-xs border border-slate-700 rounded-lg px-2.5 py-1.5 outline-none focus:border-blue-400"
            @change="cargar(1)"
          >
            <option value="">Todos los estados</option>
            <option value="validado">✓ Validado</option>
            <option value="pendiente_evidencia">📎 Pendiente evidencia</option>
            <option value="borrador">⏳ Borrador</option>
            <option value="observado">⚠️ Observado</option>
            <option value="retirado">✕ Retirado</option>
          </select>
        </div>

        <!-- 5. Cantidad por página -->
        <div>
          <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">
            Filas por Hoja
          </label>
          <select
            v-model.number="filtros.por_pagina"
            class="w-full bg-slate-800 text-white text-xs border border-slate-700 rounded-lg px-2.5 py-1.5 outline-none focus:border-blue-400"
            @change="cargar(1)"
          >
            <option :value="25">25 filas</option>
            <option :value="50">50 filas</option>
            <option :value="100">100 filas</option>
            <option :value="200">200 filas (Tipo Excel)</option>
          </select>
        </div>
      </div>

      <!-- Segmentos Rápidos Día D -->
      <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-800">
        <div class="flex flex-wrap items-center gap-1.5 text-xs">
          <span class="text-slate-400 font-semibold text-[11px] mr-1">Slicers Día D:</span>
          <button
            type="button"
            class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border transition cursor-pointer"
            :class="filtros.ha_votado === '' && !filtros.sin_puesto
              ? 'bg-blue-600 text-white border-blue-500'
              : 'bg-slate-800 text-slate-300 border-slate-700 hover:bg-slate-700'"
            @click="aplicarSegmento({ ha_votado: '', sin_puesto: false })"
          >
            Todos
          </button>
          <button
            type="button"
            class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border transition cursor-pointer"
            :class="filtros.ha_votado === '1'
              ? 'bg-emerald-600 text-white border-emerald-500'
              : 'bg-slate-800 text-slate-300 border-slate-700 hover:bg-slate-700'"
            @click="aplicarSegmento({ ha_votado: filtros.ha_votado === '1' ? '' : '1' })"
          >
            🗳️ Ya Votaron
          </button>
          <button
            type="button"
            class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border transition cursor-pointer"
            :class="filtros.ha_votado === '0'
              ? 'bg-amber-600 text-white border-amber-500'
              : 'bg-slate-800 text-slate-300 border-slate-700 hover:bg-slate-700'"
            @click="aplicarSegmento({ ha_votado: filtros.ha_votado === '0' ? '' : '0' })"
          >
            ⏳ Faltan por Votar
          </button>
          <button
            type="button"
            class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border transition cursor-pointer"
            :class="filtros.sin_puesto
              ? 'bg-rose-600 text-white border-rose-500'
              : 'bg-slate-800 text-slate-300 border-slate-700 hover:bg-slate-700'"
            @click="aplicarSegmento({ sin_puesto: !filtros.sin_puesto })"
          >
            ⚠️ Sin Puesto Asignado
          </button>
        </div>

        <button
          v-if="hayFiltrosActivos"
          type="button"
          class="text-xs font-bold text-rose-400 hover:text-rose-300 cursor-pointer"
          @click="resetFiltros"
        >
          ✕ Restablecer todos los filtros
        </button>
      </div>
    </div>

    <!-- ── Cuadrícula Completa Estilo Hoja de Cálculo Excel / Power BI ── -->
    <div class="card overflow-hidden border border-slate-300 shadow-md">
      <div v-if="loading" class="flex justify-center py-16">
        <LoadingSpinner label="Cargando base de datos…" />
      </div>

      <div v-else-if="!simpatizantes.length" class="flex flex-col items-center py-16 text-gray-400">
        <UsersIcon class="w-10 h-10 mb-3" />
        <p class="text-sm font-medium">No se encontraron simpatizantes con estos filtros</p>
        <button
          v-if="hayFiltrosActivos"
          type="button"
          class="mt-2 text-xs text-blue-600 font-bold hover:underline"
          @click="resetFiltros"
        >
          Restablecer filtros
        </button>
      </div>

      <div v-else class="overflow-x-auto max-h-[72vh]">
        <table class="w-full border-collapse text-xs">
          <thead class="sticky top-0 z-10 bg-slate-200 text-slate-800 uppercase tracking-tight font-extrabold shadow-xs">
            <tr>
              <th class="border border-slate-300 px-2 py-2 text-center w-10 bg-slate-300">#</th>
              <th class="border border-slate-300 px-2.5 py-2 text-left">Cédula</th>
              <th class="border border-slate-300 px-2.5 py-2 text-left cursor-pointer hover:bg-slate-300" @click="cambiarOrden('nombres')">
                Nombres {{ iconoOrden('nombres') }}
              </th>
              <th class="border border-slate-300 px-2.5 py-2 text-left cursor-pointer hover:bg-slate-300" @click="cambiarOrden('apellidos')">
                Apellidos {{ iconoOrden('apellidos') }}
              </th>
              <th class="border border-slate-300 px-2.5 py-2 text-left">Teléfono</th>
              <th class="border border-slate-300 px-2.5 py-2 text-left">Correo Electrónico</th>
              <th class="border border-slate-300 px-2.5 py-2 text-left">Municipio</th>
              <th class="border border-slate-300 px-2.5 py-2 text-left min-w-[160px]">Comuna / Corregimiento</th>
              <th class="border border-slate-300 px-2.5 py-2 text-left min-w-[210px]">Puesto de Votación</th>
              <th class="border border-slate-300 px-2.5 py-2 text-left min-w-[170px]">Dirección Puesto</th>
              <th class="border border-slate-300 px-2 py-2 text-center cursor-pointer hover:bg-slate-300" @click="cambiarOrden('mesa')">
                Mesa {{ iconoOrden('mesa') }}
              </th>
              <th class="border border-slate-300 px-2.5 py-2 text-center cursor-pointer hover:bg-slate-300" @click="cambiarOrden('estado')">
                Estado {{ iconoOrden('estado') }}
              </th>
              <th class="border border-slate-300 px-2.5 py-2 text-center">Voto Día D</th>
              <th class="border border-slate-300 px-2 py-2 text-center">Hora Voto</th>
              <th class="border border-slate-300 px-2.5 py-2 text-center cursor-pointer hover:bg-slate-300" @click="cambiarOrden('created_at')">
                Fecha Reg. {{ iconoOrden('created_at') }}
              </th>
              <th class="border border-slate-300 px-2 py-2 text-center">Acción</th>
            </tr>
          </thead>

          <tbody>
            <tr
              v-for="(s, idx) in simpatizantes"
              :key="s.id"
              class="hover:bg-blue-50/90 transition-colors cursor-pointer"
              :class="idx % 2 === 1 ? 'bg-slate-50/70' : 'bg-white'"
              @click="$router.push(`/simpatizantes/${s.id}`)"
            >
              <td class="border border-slate-200 px-2 py-1.5 text-center font-mono text-[11px] bg-slate-100 text-slate-500">
                {{ ((pagination?.current_page ?? 1) - 1) * filtros.por_pagina + idx + 1 }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 font-mono font-bold text-slate-800 whitespace-nowrap">
                {{ s.cedula || '—' }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 font-semibold text-slate-900 whitespace-nowrap">
                {{ s.nombres }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 font-semibold text-slate-900 whitespace-nowrap">
                {{ s.apellidos }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 font-mono text-slate-700 whitespace-nowrap">
                {{ s.telefono || '—' }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 text-slate-600 whitespace-nowrap">
                {{ s.correo || '—' }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 font-bold text-slate-800 whitespace-nowrap">
                {{ s.territorio?.nombre ?? '—' }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 text-slate-700">
                {{ s.puesto?.comuna || '—' }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 font-semibold text-slate-900">
                {{ s.puesto?.nombre || 'Sin asignar' }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 text-slate-600">
                {{ s.puesto?.direccion || '—' }}
              </td>
              <td class="border border-slate-200 px-2 py-1.5 text-center font-mono font-black text-blue-700 bg-blue-50/40">
                {{ s.mesa ?? '—' }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 text-center whitespace-nowrap">
                <EstadoBadge :estado="s.estado" />
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 text-center whitespace-nowrap" @click.stop>
                <button
                  type="button"
                  class="px-2 py-0.5 rounded-full text-[11px] font-bold border transition cursor-pointer"
                  :class="s.ha_votado
                    ? 'bg-emerald-600 text-white border-emerald-600'
                    : 'bg-gray-100 hover:bg-blue-50 text-gray-600 hover:text-blue-700 border-gray-300'"
                  @click="toggleVoto(s)"
                >
                  {{ s.ha_votado ? '✓ Votó' : '⚪ Marcar' }}
                </button>
              </td>
              <td class="border border-slate-200 px-2 py-1.5 text-center font-mono text-[11px] text-slate-500 whitespace-nowrap">
                {{ s.hora_voto || '—' }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 text-center font-mono text-[11px] text-slate-500 whitespace-nowrap">
                {{ formatDate(s.created_at ?? s.creado_en) }}
              </td>
              <td class="border border-slate-200 px-2 py-1.5 text-center" @click.stop>
                <button
                  class="text-blue-600 hover:text-blue-800 font-bold text-xs cursor-pointer"
                  @click="$router.push(`/simpatizantes/${s.id}`)"
                >
                  Ver →
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Paginación -->
      <div v-if="pagination && pagination.last_page > 1" class="px-4 py-2.5 bg-slate-100 border-t border-slate-300">
        <Pagination :pagination="pagination" @page="cargar" />
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import { PlusIcon, UsersIcon } from '@heroicons/vue/24/outline'
import { useAuthStore }           from '@/stores/auth'
import { simpatizanteService }    from '@/services/simpatizanteService'
import { useToastStore }          from '@/stores/toast'
import api                        from '@/services/api'
import LoadingSpinner             from '@/components/ui/LoadingSpinner.vue'
import Pagination                 from '@/components/ui/Pagination.vue'
import EstadoBadge                from '@/components/simpatizantes/EstadoBadge.vue'
import dayjs from 'dayjs'

const auth   = useAuthStore()
const toasts = useToastStore()

const simpatizantes      = ref([])
const pagination         = ref(null)
const loading            = ref(false)
const municipios         = ref([])
const puestosDisponibles = ref([])
let   debounceTimer      = null

const filtros = reactive({
  buscar:        '',
  estado:        '',
  territorio_id: '',
  puesto_id:     '',
  ha_votado:     '',
  sin_puesto:    false,
  por_pagina:    100,
  orden_campo:   'created_at',
  orden_dir:     'desc',
})

const hayFiltrosActivos = computed(() =>
  Boolean(
    filtros.buscar.trim() ||
    filtros.estado ||
    filtros.territorio_id ||
    filtros.puesto_id ||
    filtros.ha_votado !== '' ||
    filtros.sin_puesto
  )
)

const kpisPagina = computed(() => ({
  validados: simpatizantes.value.filter(s => s.estado === 'validado').length,
  votaron:   simpatizantes.value.filter(s => s.ha_votado).length,
}))

function formatDate(d) {
  return d ? dayjs(d).format('DD/MM/YYYY') : '—'
}

function onBuscarInput() {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => cargar(1), 300)
}

function cambiarOrden(campo) {
  if (filtros.orden_campo === campo) {
    filtros.orden_dir = filtros.orden_dir === 'asc' ? 'desc' : 'asc'
  } else {
    filtros.orden_campo = campo
    filtros.orden_dir   = 'asc'
  }
  cargar(1)
}

function iconoOrden(campo) {
  if (filtros.orden_campo !== campo) return '↕'
  return filtros.orden_dir === 'asc' ? '▲' : '▼'
}

async function onMunicipioChange() {
  filtros.puesto_id = ''
  puestosDisponibles.value = []
  cargar(1)
  if (filtros.territorio_id) {
    try {
      const { data } = await api.get(`/mapa/territorios/${filtros.territorio_id}/puestos`)
      puestosDisponibles.value = data.data ?? []
    } catch {
      puestosDisponibles.value = []
    }
  }
}

function aplicarSegmento(cambios) {
  Object.assign(filtros, cambios)
  cargar(1)
}

async function cargar(page = 1) {
  loading.value = true
  try {
    const params = {
      page,
      por_pagina:  filtros.por_pagina,
      orden_campo: filtros.orden_campo,
      orden_dir:   filtros.orden_dir,
    }
    if (filtros.buscar.trim())    params.buscar        = filtros.buscar.trim()
    if (filtros.estado)           params.estado        = filtros.estado
    if (filtros.territorio_id)    params.territorio_id = filtros.territorio_id
    if (filtros.puesto_id)        params.puesto_id     = filtros.puesto_id
    if (filtros.ha_votado !== '') params.ha_votado     = filtros.ha_votado
    if (filtros.sin_puesto)       params.sin_puesto    = 1

    const { data } = await simpatizanteService.list(params)
    simpatizantes.value = data.data ?? []
    pagination.value    = data.pagination ?? data.meta ?? null
  } catch {
    toasts.error('Error al cargar simpatizantes')
  } finally {
    loading.value = false
  }
}

async function toggleVoto(s) {
  try {
    const { data } = await api.post(`/mapa/simpatizantes/${s.id}/toggle-voto`)
    s.ha_votado = data.ha_votado
    s.hora_voto = data.hora_voto
  } catch {
    toasts.error('No se pudo actualizar el estado de voto')
  }
}

function resetFiltros() {
  filtros.buscar        = ''
  filtros.estado        = ''
  filtros.territorio_id = ''
  filtros.puesto_id     = ''
  filtros.ha_votado     = ''
  filtros.sin_puesto    = false
  puestosDisponibles.value = []
  cargar(1)
}

function exportarExcelCSV() {
  const headers = [
    'CEDULA', 'NOMBRES', 'APELLIDOS', 'TELEFONO', 'CORREO',
    'MUNICIPIO', 'COMUNA / ZONA', 'PUESTO DE VOTACION', 'DIRECCION PUESTO',
    'MESA', 'ESTADO', 'VOTO DIA D', 'HORA VOTO', 'FECHA REGISTRO'
  ]
  const rows = simpatizantes.value.map(s => [
    s.cedula || '',
    s.nombres || '',
    s.apellidos || '',
    s.telefono || '',
    s.correo || '',
    s.territorio?.nombre || '',
    s.puesto?.comuna || '',
    s.puesto?.nombre || '',
    s.puesto?.direccion || '',
    s.mesa || '',
    s.estado || '',
    s.ha_votado ? 'SI' : 'NO',
    s.hora_voto || '',
    formatDate(s.created_at),
  ])

  const escapeCsv = val => `"${String(val ?? '').replace(/"/g, '""')}"`
  const csvContent = '\uFEFF' + [
    headers.map(escapeCsv).join(';'),
    ...rows.map(r => r.map(escapeCsv).join(';'))
  ].join('\r\n')

  const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' })
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = `Sabana_Simpatizantes_Centro_Sur_${new Date().toISOString().slice(0, 10)}.csv`
  a.click()
  URL.revokeObjectURL(url)
}

/** Cargar árbol de territorios de Centro Sur (municipios + sus zonas) */
async function cargarTerritorios() {
  try {
    const raizRes = await api.get('/mapa')
    const rawRaices = raizRes.data?.data ?? []
    const raices = Array.isArray(rawRaices) ? rawRaices : Object.values(rawRaices)
    let muns = []
    if (raices.length === 1 && raices[0].tipo === 'departamento') {
      const hijosRes = await api.get(`/mapa/territorios/${raices[0].id}/hijos`)
      const rawHijos = hijosRes.data?.data ?? []
      muns = Array.isArray(rawHijos) ? rawHijos : Object.values(rawHijos)
    } else {
      muns = raices
    }

    // Fallback directo a /territorios?tipo=municipio si /mapa no devolvió municipios
    if (!muns.length) {
      const tRes = await api.get('/territorios', { params: { tipo: 'municipio', por_pagina: 50 } })
      const rawT = tRes.data?.data ?? []
      muns = Array.isArray(rawT) ? rawT : Object.values(rawT)
    }

    const zonasPorMun = await Promise.allSettled(
      muns.map(m => api.get(`/mapa/territorios/${m.id}/hijos`))
    )

    municipios.value = muns.map((m, idx) => {
      const rawZ = zonasPorMun[idx].status === 'fulfilled'
        ? (zonasPorMun[idx].value.data?.data ?? [])
        : []
      return {
        ...m,
        zonas: Array.isArray(rawZ) ? rawZ : Object.values(rawZ),
      }
    }).sort((a, b) => String(a.nombre || '').localeCompare(String(b.nombre || ''), 'es'))
  } catch (e) {
    console.error('Error cargando territorios en SimpatizantesView:', e)
    municipios.value = []
  }
}

onMounted(() => {
  cargar()
  cargarTerritorios()
})
</script>
