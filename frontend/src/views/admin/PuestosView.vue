<template>
  <div class="space-y-4">
    <!-- ── Barra de Herramientas y Slicers Estilo Power BI / Excel ── -->
    <div class="flex flex-col lg:flex-row gap-3 items-start lg:items-center justify-between bg-slate-900 text-white p-3.5 rounded-xl shadow">
      <div class="flex flex-wrap items-center gap-2 w-full lg:w-auto">
        <input
          v-model="filtros.buscar"
          type="search"
          class="bg-slate-800 text-white placeholder-slate-400 text-xs border border-slate-700 rounded-lg px-3 py-1.5 w-60 outline-none focus:border-blue-400"
          placeholder="🔍 Buscar puesto, dirección o comuna…"
          @input="onBuscarInput"
          @keyup.enter="cargar(1)"
        />

        <select
          v-model="filtroMunicipioLocal"
          class="bg-slate-800 text-white text-xs border border-slate-700 rounded-lg px-2.5 py-1.5 outline-none focus:border-blue-400"
        >
          <option value="">Todos los Municipios (Centro Sur)</option>
          <option v-for="m in municipiosUnicos" :key="m" :value="m">{{ m }}</option>
        </select>

        <select
          v-model="filtroComunaLocal"
          class="bg-slate-800 text-white text-xs border border-slate-700 rounded-lg px-2.5 py-1.5 outline-none focus:border-blue-400 max-w-[210px]"
        >
          <option value="">Todas las Comunas / Zonas</option>
          <option v-for="c in comunasUnicas" :key="c" :value="c">{{ c }}</option>
        </select>
      </div>

      <div class="flex items-center gap-2">
        <button
          type="button"
          class="bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold px-3 py-1.5 rounded-lg flex items-center gap-1.5 transition cursor-pointer"
          @click="exportarExcelCSV"
        >
          <span>📥</span>
          <span>Exportar DIVIPOLE (.CSV)</span>
        </button>

        <button
          v-if="auth.hasPermission('catalogo.administrar')"
          class="btn-primary btn-sm"
          @click="abrir(null)"
        >
          <PlusIcon class="w-4 h-4" /> Nuevo puesto
        </button>
      </div>
    </div>

    <!-- ── Cinta de Totales KPI en Vivo ── -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
      <div class="bg-white border border-slate-200 rounded-xl p-2.5 shadow-2xs">
        <p class="text-[10px] font-bold text-slate-400 uppercase">Puestos Activos</p>
        <p class="text-lg font-black text-slate-900">{{ puestosFiltrados.length }}</p>
      </div>
      <div class="bg-white border border-slate-200 rounded-xl p-2.5 shadow-2xs">
        <p class="text-[10px] font-bold text-pink-600 uppercase">Total Mujeres</p>
        <p class="text-lg font-black text-pink-700">{{ totales.mujeres.toLocaleString('es-CO') }}</p>
      </div>
      <div class="bg-white border border-slate-200 rounded-xl p-2.5 shadow-2xs">
        <p class="text-[10px] font-bold text-blue-600 uppercase">Total Hombres</p>
        <p class="text-lg font-black text-blue-700">{{ totales.hombres.toLocaleString('es-CO') }}</p>
      </div>
      <div class="bg-amber-50/70 border border-amber-200 rounded-xl p-2.5 shadow-2xs">
        <p class="text-[10px] font-bold text-amber-700 uppercase">Censo Total Oficial</p>
        <p class="text-lg font-black text-amber-900">{{ totales.censo.toLocaleString('es-CO') }}</p>
      </div>
      <div class="bg-white border border-slate-200 rounded-xl p-2.5 shadow-2xs">
        <p class="text-[10px] font-bold text-slate-500 uppercase">Mesas Habilitadas</p>
        <p class="text-lg font-black text-slate-900">{{ totales.mesas.toLocaleString('es-CO') }}</p>
      </div>
      <div class="bg-blue-50/70 border border-blue-200 rounded-xl p-2.5 shadow-2xs">
        <p class="text-[10px] font-bold text-blue-700 uppercase">Simpatizantes</p>
        <p class="text-lg font-black text-blue-900">{{ totales.simpatizantes.toLocaleString('es-CO') }}</p>
      </div>
    </div>

    <!-- ── Cuadrícula Completa Estilo Excel / Power BI ── -->
    <div class="card overflow-hidden border border-slate-300 shadow-md">
      <div v-if="loading" class="flex justify-center py-12"><LoadingSpinner /></div>
      <div v-else class="overflow-x-auto max-h-[68vh]">
        <table class="w-full border-collapse text-xs">
          <thead class="sticky top-0 z-10 bg-slate-200 text-slate-800 uppercase tracking-tight font-extrabold shadow-xs">
            <tr>
              <th class="border border-slate-300 px-2 py-2 text-center w-10 bg-slate-300">#</th>
              <th class="border border-slate-300 px-2.5 py-2 text-left">Código</th>
              <th class="border border-slate-300 px-2.5 py-2 text-left">Departamento</th>
              <th class="border border-slate-300 px-2.5 py-2 text-left">Municipio</th>
              <th class="border border-slate-300 px-3 py-2 text-left min-w-[230px]">Puesto de Votación</th>
              <th class="border border-slate-300 px-2.5 py-2 text-right">Mujeres</th>
              <th class="border border-slate-300 px-2.5 py-2 text-right">Hombres</th>
              <th class="border border-slate-300 px-2.5 py-2 text-right bg-amber-100/80">Total Censo</th>
              <th class="border border-slate-300 px-2 py-2 text-right">Mesas</th>
              <th class="border border-slate-300 px-2.5 py-2 text-left min-w-[180px]">Comuna / Corregimiento</th>
              <th class="border border-slate-300 px-2.5 py-2 text-left min-w-[190px]">Dirección</th>
              <th class="border border-slate-300 px-2.5 py-2 text-right font-mono">Latitud</th>
              <th class="border border-slate-300 px-2.5 py-2 text-right font-mono">Longitud</th>
              <th class="border border-slate-300 px-2.5 py-2 text-right bg-blue-100/80">Simpatizantes</th>
              <th class="border border-slate-300 px-2 py-2 text-center">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="(p, idx) in puestosFiltrados"
              :key="p.id"
              class="hover:bg-blue-50/90 transition-colors"
              :class="idx % 2 === 1 ? 'bg-slate-50/70' : 'bg-white'"
            >
              <td class="border border-slate-200 px-2 py-1.5 text-center font-mono text-[11px] bg-slate-100 text-slate-500">
                {{ idx + 1 }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 font-mono text-[11px] text-slate-600 whitespace-nowrap">
                {{ p.codigo_registraduria || `PV-${p.id}` }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 text-slate-600">
                CALDAS
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 font-bold text-slate-800 whitespace-nowrap">
                {{ (p.territorio?.nombre ?? 'MANIZALES').toUpperCase() }}
              </td>
              <td class="border border-slate-200 px-3 py-1.5 font-bold text-slate-900">
                {{ p.nombre }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 text-right font-mono text-slate-700">
                {{ Number(p.mujeres ?? 0).toLocaleString('es-CO') }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 text-right font-mono text-slate-700">
                {{ Number(p.hombres ?? 0).toLocaleString('es-CO') }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 text-right font-mono font-bold text-slate-900 bg-amber-50/40">
                {{ Number(p.censo_total ?? 0).toLocaleString('es-CO') }}
              </td>
              <td class="border border-slate-200 px-2 py-1.5 text-right font-mono font-bold text-slate-800">
                {{ p.total_mesas }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 text-slate-700">
                {{ p.comuna || 'CABECERA / ESPECIAL' }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 text-slate-600">
                {{ p.direccion ?? '—' }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 text-right font-mono text-[11px] text-slate-600">
                {{ p.latitud ? Number(p.latitud).toFixed(7) : '—' }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 text-right font-mono text-[11px] text-slate-600">
                {{ p.longitud ? Number(p.longitud).toFixed(7) : '—' }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 text-right font-mono font-black text-blue-800 bg-blue-50/40">
                {{ (p.simpatizantes_count ?? 0).toLocaleString('es-CO') }}
              </td>
              <td class="border border-slate-200 px-2 py-1.5 text-center whitespace-nowrap">
                <button class="btn-ghost btn-sm p-1" @click="abrir(p)"><PencilIcon class="w-4 h-4" /></button>
                <button class="btn-ghost btn-sm p-1 text-red-500" @click="confirmar(p)"><TrashIcon class="w-4 h-4" /></button>
              </td>
            </tr>
            <tr v-if="!puestosFiltrados.length">
              <td colspan="15" class="px-4 py-10 text-center text-sm text-gray-400">Sin puestos registrados</td>
            </tr>
          </tbody>

          <!-- Fila de Sumatorias Totales (Σ) -->
          <tfoot class="sticky bottom-0 z-10 bg-slate-800 text-white font-black text-xs">
            <tr>
              <td colspan="5" class="border border-slate-700 px-3 py-2 text-right uppercase text-amber-300">
                Σ TOTALES ({{ puestosFiltrados.length }} puestos):
              </td>
              <td class="border border-slate-700 px-2.5 py-2 text-right font-mono">
                {{ totales.mujeres.toLocaleString('es-CO') }}
              </td>
              <td class="border border-slate-700 px-2.5 py-2 text-right font-mono">
                {{ totales.hombres.toLocaleString('es-CO') }}
              </td>
              <td class="border border-slate-700 px-2.5 py-2 text-right font-mono text-amber-300">
                {{ totales.censo.toLocaleString('es-CO') }}
              </td>
              <td class="border border-slate-700 px-2 py-2 text-right font-mono">
                {{ totales.mesas.toLocaleString('es-CO') }}
              </td>
              <td colspan="4" class="border border-slate-700 px-2.5 py-2 text-left text-slate-400 font-normal">
                Censo Electoral Oficial Subregión Centro Sur
              </td>
              <td class="border border-slate-700 px-2.5 py-2 text-right font-mono text-cyan-300">
                {{ totales.simpatizantes.toLocaleString('es-CO') }}
              </td>
              <td class="border border-slate-700" />
            </tr>
          </tfoot>
        </table>
      </div>
    </div>

    <PuestoModal v-model="showModal" :puesto="editando" @saved="cargar(1)" />
    <ConfirmDialog v-model="showConfirm" title="Eliminar puesto"
      :message="`¿Eliminar '${eliminando?.nombre}'?`"
      variant="danger" confirm-label="Eliminar" @confirm="eliminar" />
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { PlusIcon, PencilIcon, TrashIcon } from '@heroicons/vue/24/outline'
import { puestoService }  from '@/services/adminService'
import { useAuthStore }   from '@/stores/auth'
import { useToastStore }  from '@/stores/toast'
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue'
import ConfirmDialog  from '@/components/ui/ConfirmDialog.vue'
import PuestoModal    from '@/components/admin/PuestoModal.vue'

const auth   = useAuthStore()
const toasts = useToastStore()
const puestos              = ref([])
const pagination           = ref(null)
const loading              = ref(false)
const showModal            = ref(false)
const showConfirm          = ref(false)
const editando             = ref(null)
const eliminando           = ref(null)
const filtros              = reactive({ buscar: '' })
const filtroMunicipioLocal = ref('')
const filtroComunaLocal    = ref('')
let   debounceTimer        = null

const municipiosUnicos = computed(() => {
  const set = new Set()
  puestos.value.forEach(p => {
    if (p.territorio?.nombre) set.add(p.territorio.nombre.toUpperCase())
  })
  return Array.from(set).sort()
})

const comunasUnicas = computed(() => {
  const set = new Set()
  puestos.value.forEach(p => {
    const mun = (p.territorio?.nombre ?? '').toUpperCase()
    if (!filtroMunicipioLocal.value || mun === filtroMunicipioLocal.value) {
      if (p.comuna) set.add(p.comuna)
    }
  })
  return Array.from(set).sort()
})

const puestosFiltrados = computed(() => {
  let rows = puestos.value
  if (filtroMunicipioLocal.value) {
    rows = rows.filter(p => (p.territorio?.nombre ?? '').toUpperCase() === filtroMunicipioLocal.value)
  }
  if (filtroComunaLocal.value) {
    rows = rows.filter(p => (p.comuna ?? '') === filtroComunaLocal.value)
  }
  return rows
})

const totales = computed(() => {
  return puestosFiltrados.value.reduce((acc, p) => {
    acc.mujeres       += Number(p.mujeres ?? 0)
    acc.hombres       += Number(p.hombres ?? 0)
    acc.censo         += Number(p.censo_total ?? 0)
    acc.mesas         += Number(p.total_mesas ?? 0)
    acc.simpatizantes += Number(p.simpatizantes_count ?? 0)
    return acc
  }, { mujeres: 0, hombres: 0, censo: 0, mesas: 0, simpatizantes: 0 })
})

function onBuscarInput() {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => cargar(1), 300)
}

async function cargar(page = 1) {
  loading.value = true
  try {
    const params = { page, per_page: 200 }
    if (filtros.buscar.trim()) params.buscar = filtros.buscar.trim()
    const { data } = await puestoService.list(params)
    puestos.value    = data.data ?? []
    pagination.value = data.pagination ?? null
  } catch { toasts.error('Error al cargar puestos') }
  finally { loading.value = false }
}

function abrir(p)    { editando.value = p;  showModal.value = true }
function confirmar(p){ eliminando.value = p; showConfirm.value = true }

async function eliminar() {
  try {
    await puestoService.delete(eliminando.value.id)
    toasts.success('Puesto eliminado')
    cargar(1)
  } catch (e) { toasts.error(e?.response?.data?.message ?? 'Error') }
}

function exportarExcelCSV() {
  const headers = [
    'CODIGO', 'DEPARTAMENTO', 'MUNICIPIO', 'PUESTO DE VOTACION',
    'MUJERES', 'HOMBRES', 'TOTAL CENSO', 'MESAS',
    'COMUNA / CORREGIMIENTO', 'DIRECCION', 'LATITUD', 'LONGITUD', 'SIMPATIZANTES'
  ]
  const rows = puestosFiltrados.value.map(p => [
    p.codigo_registraduria || `PV-${p.id}`,
    'CALDAS',
    (p.territorio?.nombre ?? 'MANIZALES').toUpperCase(),
    p.nombre || '',
    p.mujeres ?? 0,
    p.hombres ?? 0,
    p.censo_total ?? 0,
    p.total_mesas ?? 0,
    p.comuna || '',
    p.direccion || '',
    p.latitud ?? '',
    p.longitud ?? '',
    p.simpatizantes_count ?? 0,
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
  a.download = `Catalogo_DIVIPOLE_Centro_Sur_${new Date().toISOString().slice(0, 10)}.csv`
  a.click()
  URL.revokeObjectURL(url)
}

onMounted(() => cargar())
</script>
