<template>
  <div
    class="bg-white border-t-2 border-blue-600 shadow-2xl flex flex-col z-[1001] transition-all duration-200 select-text"
    :class="maximizado ? 'fixed inset-0' : 'absolute bottom-0 left-0 right-0 h-[48vh]'"
  >
    <!-- ── Barra Superior estilo Cinta Power BI / Excel ──────────── -->
    <div class="flex-shrink-0 bg-slate-900 text-white px-4 py-2 flex flex-wrap items-center justify-between gap-2 border-b border-slate-700">
      <!-- Pestañas de Hoja (Libros de Datos) -->
      <div class="flex items-center gap-1.5">
        <span class="text-xs font-black tracking-wider uppercase text-emerald-400 mr-2 flex items-center gap-1.5">
          <span>📊</span>
          <span>Power BI / Excel Data Grid</span>
        </span>

        <button
          type="button"
          class="px-3 py-1 rounded-t-lg text-xs font-bold transition flex items-center gap-1.5 cursor-pointer"
          :class="hojaActiva === 'puestos'
            ? 'bg-white text-slate-900 shadow-sm'
            : 'bg-slate-800 text-slate-300 hover:bg-slate-700'"
          @click="hojaActiva = 'puestos'"
        >
          <span>📍</span>
          <span>DIVIPOLE Puestos ({{ puestosFiltradosTabla.length }})</span>
        </button>

        <button
          type="button"
          class="px-3 py-1 rounded-t-lg text-xs font-bold transition flex items-center gap-1.5 cursor-pointer"
          :class="hojaActiva === 'simpatizantes'
            ? 'bg-white text-slate-900 shadow-sm'
            : 'bg-slate-800 text-slate-300 hover:bg-slate-700'"
          @click="cambiarAHojaSimpatizantes"
        >
          <span>👥</span>
          <span>Sabana Simpatizantes ({{ simpatizantesFiltradosTabla.length }})</span>
        </button>
      </div>

      <!-- Controles y Filtros de Columna (Slicers) -->
      <div class="flex flex-wrap items-center gap-2">
        <!-- Filtro Municipio -->
        <select
          v-model="filtroMunicipio"
          class="bg-slate-800 text-white text-xs border border-slate-600 rounded px-2 py-1 outline-none focus:border-blue-400"
        >
          <option value="">Todos los Municipios (Centro Sur)</option>
          <option v-for="m in municipiosUnicos" :key="m" :value="m">{{ m }}</option>
        </select>

        <!-- Filtro Comuna / Zona (cuando está en hoja puestos) -->
        <select
          v-if="hojaActiva === 'puestos'"
          v-model="filtroComuna"
          class="bg-slate-800 text-white text-xs border border-slate-600 rounded px-2 py-1 outline-none focus:border-blue-400 max-w-[190px]"
        >
          <option value="">Todas las Comunas / Zonas</option>
          <option v-for="c in comunasUnicas" :key="c" :value="c">{{ c }}</option>
        </select>

        <!-- Filtro Estado (cuando está en hoja simpatizantes) -->
        <select
          v-else
          v-model="filtroEstadoSimp"
          class="bg-slate-800 text-white text-xs border border-slate-600 rounded px-2 py-1 outline-none focus:border-blue-400"
        >
          <option value="">Todos los Estados</option>
          <option value="validado">Validado</option>
          <option value="borrador">Borrador</option>
          <option value="pendiente_evidencia">Pend. Evidencia</option>
        </select>

        <!-- Buscador rápido en todas las celdas -->
        <input
          v-model="busquedaTexto"
          type="search"
          placeholder="🔍 Filtrar cualquier columna..."
          class="bg-slate-800 text-white placeholder-slate-400 text-xs border border-slate-600 rounded px-2.5 py-1 outline-none focus:border-blue-400 w-48"
        />

        <!-- Botón Exportar a Excel (CSV con BOM) -->
        <button
          type="button"
          class="bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold px-2.5 py-1 rounded flex items-center gap-1 transition cursor-pointer shadow-xs"
          @click="exportarExcelCSV"
          title="Descargar tabla actual en formato compatible con Microsoft Excel"
        >
          <span>📥</span>
          <span>Exportar Excel</span>
        </button>

        <!-- Botón Maximizar / Dividir con Mapa -->
        <button
          type="button"
          class="bg-slate-700 hover:bg-slate-600 text-white text-xs font-bold px-2.5 py-1 rounded transition cursor-pointer"
          @click="maximizado = !maximizado"
          :title="maximizado ? 'Restaurar vista dividida con el mapa' : 'Maximizar tabla a pantalla completa'"
        >
          {{ maximizado ? '🗗 Dividir con Mapa' : '⛶ Pantalla Completa' }}
        </button>

        <!-- Cerrar -->
        <button
          type="button"
          class="w-6 h-6 rounded bg-rose-600/80 hover:bg-rose-600 text-white text-xs font-bold flex items-center justify-center cursor-pointer"
          @click="$emit('close')"
          title="Cerrar matriz de datos"
        >
          ✕
        </button>
      </div>
    </div>

    <!-- ── Cinta KPI Resumen en Vivo (Estilo Power BI Cards) ──────── -->
    <div
      v-if="hojaActiva === 'puestos'"
      class="flex-shrink-0 bg-slate-100 border-b border-slate-300 px-4 py-1.5 flex flex-wrap items-center gap-4 text-xs"
    >
      <div class="flex items-center gap-1.5">
        <span class="text-slate-500 font-semibold">Puestos:</span>
        <span class="font-black text-slate-900">{{ puestosFiltradosTabla.length }}</span>
      </div>
      <div class="w-px h-3.5 bg-slate-300" />
      <div class="flex items-center gap-1.5">
        <span class="text-slate-500 font-semibold">Mujeres:</span>
        <span class="font-bold text-pink-700">{{ totalesPuestos.mujeres.toLocaleString('es-CO') }}</span>
      </div>
      <div class="w-px h-3.5 bg-slate-300" />
      <div class="flex items-center gap-1.5">
        <span class="text-slate-500 font-semibold">Hombres:</span>
        <span class="font-bold text-blue-700">{{ totalesPuestos.hombres.toLocaleString('es-CO') }}</span>
      </div>
      <div class="w-px h-3.5 bg-slate-300" />
      <div class="flex items-center gap-1.5">
        <span class="text-slate-500 font-semibold">Total Censo:</span>
        <span class="font-black text-slate-900 bg-amber-100 px-1.5 py-0.2 rounded border border-amber-300">
          {{ totalesPuestos.censo.toLocaleString('es-CO') }}
        </span>
      </div>
      <div class="w-px h-3.5 bg-slate-300" />
      <div class="flex items-center gap-1.5">
        <span class="text-slate-500 font-semibold">Mesas:</span>
        <span class="font-black text-slate-900">{{ totalesPuestos.mesas.toLocaleString('es-CO') }}</span>
      </div>
      <div class="w-px h-3.5 bg-slate-300" />
      <div class="flex items-center gap-1.5">
        <span class="text-slate-500 font-semibold">Simpatizantes:</span>
        <span class="font-black text-blue-700 bg-blue-100 px-1.5 py-0.2 rounded border border-blue-300">
          {{ totalesPuestos.simpatizantes.toLocaleString('es-CO') }}
        </span>
      </div>
      <div class="w-px h-3.5 bg-slate-300" />
      <div class="flex items-center gap-1.5">
        <span class="text-slate-500 font-semibold">Validados:</span>
        <span class="font-bold text-emerald-700">{{ totalesPuestos.validados.toLocaleString('es-CO') }}</span>
      </div>
      <div class="w-px h-3.5 bg-slate-300" />
      <div class="flex items-center gap-1.5">
        <span class="text-slate-500 font-semibold">Votaron Día D:</span>
        <span class="font-bold text-purple-700">{{ totalesPuestos.votaron.toLocaleString('es-CO') }}</span>
      </div>
      <span class="ml-auto text-[11px] text-slate-500 hidden lg:inline">
        💡 Clic en cualquier fila para ubicar el puesto en el mapa
      </span>
    </div>

    <!-- ── Contenedor Principal de la Cuadrícula Estilo Excel ────── -->
    <div class="flex-1 overflow-auto bg-white">
      <!-- =========================================================
           HOJA 1: MATRIZ OFICIAL DIVIPOLE DE PUESTOS DE VOTACIÓN
           ========================================================= -->
      <table v-if="hojaActiva === 'puestos'" class="w-full border-collapse text-xs">
        <thead class="sticky top-0 z-20 bg-slate-200 text-slate-800 uppercase tracking-tight font-extrabold shadow-xs">
          <tr>
            <th class="border border-slate-300 px-1.5 py-2 text-center w-8 bg-slate-300">dd</th>
            <th class="border border-slate-300 px-1.5 py-2 text-center w-9 bg-slate-300">mm</th>
            <th class="border border-slate-300 px-1.5 py-2 text-center w-8 bg-slate-300">zz</th>
            <th class="border border-slate-300 px-1.5 py-2 text-center w-8 bg-slate-300 cursor-pointer hover:bg-slate-400" @click="ordenarPor('codigo')">
              pp
            </th>
            <th class="border border-slate-300 px-2.5 py-2 text-left">Departamento</th>
            <th class="border border-slate-300 px-2.5 py-2 text-left cursor-pointer hover:bg-slate-300" @click="ordenarPor('municipio')">
              Municipio {{ iconoOrden('municipio') }}
            </th>
            <th class="border border-slate-300 px-3 py-2 text-left cursor-pointer hover:bg-slate-300 min-w-[230px]" @click="ordenarPor('nombre')">
              Puesto de Votación {{ iconoOrden('nombre') }}
            </th>
            <th class="border border-slate-300 px-2.5 py-2 text-right cursor-pointer hover:bg-slate-300" @click="ordenarPor('mujeres')">
              Mujeres {{ iconoOrden('mujeres') }}
            </th>
            <th class="border border-slate-300 px-2.5 py-2 text-right cursor-pointer hover:bg-slate-300" @click="ordenarPor('hombres')">
              Hombres {{ iconoOrden('hombres') }}
            </th>
            <th class="border border-slate-300 px-2.5 py-2 text-right cursor-pointer hover:bg-slate-300 bg-amber-100/80" @click="ordenarPor('censo_total')">
              Total Censo {{ iconoOrden('censo_total') }}
            </th>
            <th class="border border-slate-300 px-2 py-2 text-right cursor-pointer hover:bg-slate-300" @click="ordenarPor('total_mesas')">
              Mesas {{ iconoOrden('total_mesas') }}
            </th>
            <th class="border border-slate-300 px-2.5 py-2 text-left cursor-pointer hover:bg-slate-300 min-w-[180px]" @click="ordenarPor('comuna')">
              Comuna / Corregimiento {{ iconoOrden('comuna') }}
            </th>
            <th class="border border-slate-300 px-2.5 py-2 text-left min-w-[190px]">
              Dirección Oficial
            </th>
            <th class="border border-slate-300 px-2.5 py-2 text-right font-mono">Latitud</th>
            <th class="border border-slate-300 px-2.5 py-2 text-right font-mono">Longitud</th>
            <th class="border border-slate-300 px-2.5 py-2 text-right cursor-pointer hover:bg-slate-300 bg-blue-100/80" @click="ordenarPor('conteo')">
              Simpatizantes {{ iconoOrden('conteo') }}
            </th>
            <th class="border border-slate-300 px-2 py-2 text-right cursor-pointer hover:bg-slate-300" @click="ordenarPor('validados_count')">
              Validados {{ iconoOrden('validados_count') }}
            </th>
            <th class="border border-slate-300 px-2 py-2 text-right cursor-pointer hover:bg-slate-300" @click="ordenarPor('votaron_count')">
              Votaron {{ iconoOrden('votaron_count') }}
            </th>
          </tr>
        </thead>

        <tbody>
          <tr
            v-for="(p, idx) in puestosFiltradosTabla"
            :key="p.id"
            class="hover:bg-blue-50/90 transition-colors cursor-pointer"
            :class="[
              puestoSeleccionadoId === p.id ? 'bg-blue-100/90 font-semibold' : (idx % 2 === 1 ? 'bg-slate-50/70' : 'bg-white')
            ]"
            @click="seleccionarFilaPuesto(p)"
          >
            <td class="border border-slate-200 px-1.5 py-1.5 text-center font-mono text-[11px] bg-slate-50 text-slate-600">
              {{ desglosarCodigo(p.codigo).dd }}
            </td>
            <td class="border border-slate-200 px-1.5 py-1.5 text-center font-mono text-[11px] bg-slate-50 text-slate-600">
              {{ desglosarCodigo(p.codigo).mm }}
            </td>
            <td class="border border-slate-200 px-1.5 py-1.5 text-center font-mono text-[11px] bg-slate-50 text-slate-600">
              {{ desglosarCodigo(p.codigo).zz }}
            </td>
            <td class="border border-slate-200 px-1.5 py-1.5 text-center font-mono text-[11px] bg-slate-50 font-bold text-slate-800">
              {{ desglosarCodigo(p.codigo).pp }}
            </td>
            <td class="border border-slate-200 px-2.5 py-1.5 text-slate-600 whitespace-nowrap">
              CALDAS
            </td>
            <td class="border border-slate-200 px-2.5 py-1.5 font-bold text-slate-800 whitespace-nowrap">
              {{ p.municipio || 'MANIZALES' }}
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
            <!-- Celda con Data Bar tipo Power BI / Excel para Censo -->
            <td class="border border-slate-200 px-2.5 py-1.5 text-right font-mono font-bold text-slate-900 relative overflow-hidden">
              <div
                class="absolute inset-y-0 left-0 bg-amber-200/45 pointer-events-none"
                :style="{ width: Math.min(100, Math.round(((p.censo_total || 0) / 11500) * 100)) + '%' }"
              />
              <span class="relative z-10">{{ Number(p.censo_total ?? 0).toLocaleString('es-CO') }}</span>
            </td>
            <td class="border border-slate-200 px-2 py-1.5 text-right font-mono font-bold text-slate-800">
              {{ p.total_mesas ?? 0 }}
            </td>
            <td class="border border-slate-200 px-2.5 py-1.5 text-slate-700">
              {{ p.comuna || 'CABECERA / ESPECIAL' }}
            </td>
            <td class="border border-slate-200 px-2.5 py-1.5 text-slate-600">
              {{ p.direccion || '—' }}
            </td>
            <td class="border border-slate-200 px-2.5 py-1.5 text-right font-mono text-[11px] text-slate-600">
              {{ p.latitud ? Number(p.latitud).toFixed(7) : '—' }}
            </td>
            <td class="border border-slate-200 px-2.5 py-1.5 text-right font-mono text-[11px] text-slate-600">
              {{ p.longitud ? Number(p.longitud).toFixed(7) : '—' }}
            </td>
            <!-- Celda con Data Bar tipo Power BI para Simpatizantes -->
            <td class="border border-slate-200 px-2.5 py-1.5 text-right font-mono font-black text-blue-800 relative overflow-hidden">
              <div
                class="absolute inset-y-0 left-0 bg-blue-200/55 pointer-events-none"
                :style="{ width: Math.min(100, Math.round(((p.conteo || 0) / 15) * 100)) + '%' }"
              />
              <span class="relative z-10">{{ p.conteo ?? 0 }}</span>
            </td>
            <td class="border border-slate-200 px-2 py-1.5 text-right font-mono font-bold text-emerald-700">
              {{ p.validados_count ?? p.conteo ?? 0 }}
            </td>
            <td class="border border-slate-200 px-2 py-1.5 text-right font-mono font-bold text-purple-700">
              {{ p.votaron_count ?? 0 }}
            </td>
          </tr>
        </tbody>

        <!-- Fila Fija Inferior de Sumatorias (TOTALES tipo Excel) -->
        <tfoot class="sticky bottom-0 z-20 bg-slate-800 text-white font-black text-xs shadow-inner">
          <tr>
            <td colspan="7" class="border border-slate-700 px-3 py-2 text-right uppercase tracking-wider text-amber-300">
              Σ TOTALES ({{ puestosFiltradosTabla.length }} puestos):
            </td>
            <td class="border border-slate-700 px-2.5 py-2 text-right font-mono">
              {{ totalesPuestos.mujeres.toLocaleString('es-CO') }}
            </td>
            <td class="border border-slate-700 px-2.5 py-2 text-right font-mono">
              {{ totalesPuestos.hombres.toLocaleString('es-CO') }}
            </td>
            <td class="border border-slate-700 px-2.5 py-2 text-right font-mono text-amber-300">
              {{ totalesPuestos.censo.toLocaleString('es-CO') }}
            </td>
            <td class="border border-slate-700 px-2 py-2 text-right font-mono">
              {{ totalesPuestos.mesas.toLocaleString('es-CO') }}
            </td>
            <td colspan="4" class="border border-slate-700 px-2.5 py-2 text-left text-slate-400 font-normal">
              Subregión Centro Sur Oficial DIVIPOLE
            </td>
            <td class="border border-slate-700 px-2.5 py-2 text-right font-mono text-cyan-300">
              {{ totalesPuestos.simpatizantes.toLocaleString('es-CO') }}
            </td>
            <td class="border border-slate-700 px-2 py-2 text-right font-mono text-emerald-300">
              {{ totalesPuestos.validados.toLocaleString('es-CO') }}
            </td>
            <td class="border border-slate-700 px-2 py-2 text-right font-mono text-purple-300">
              {{ totalesPuestos.votaron.toLocaleString('es-CO') }}
            </td>
          </tr>
        </tfoot>
      </table>

      <!-- =========================================================
           HOJA 2: SABANA COMPLETA DE SIMPATIZANTES
           ========================================================= -->
      <div v-else>
        <div v-if="loadingSimpatizantes" class="py-16 text-center text-slate-500 text-sm">
          Cargando sábana completa de simpatizantes…
        </div>
        <table v-else class="w-full border-collapse text-xs">
          <thead class="sticky top-0 z-20 bg-slate-200 text-slate-800 uppercase tracking-tight font-extrabold shadow-xs">
            <tr>
              <th class="border border-slate-300 px-2 py-2 text-center w-10 bg-slate-300">#</th>
              <th class="border border-slate-300 px-2.5 py-2 text-left">Cédula</th>
              <th class="border border-slate-300 px-2.5 py-2 text-left">Nombres</th>
              <th class="border border-slate-300 px-2.5 py-2 text-left">Apellidos</th>
              <th class="border border-slate-300 px-2.5 py-2 text-left">Teléfono</th>
              <th class="border border-slate-300 px-2.5 py-2 text-left">Correo Electrónico</th>
              <th class="border border-slate-300 px-2.5 py-2 text-left">Municipio</th>
              <th class="border border-slate-300 px-2.5 py-2 text-left min-w-[200px]">Puesto de Votación</th>
              <th class="border border-slate-300 px-2.5 py-2 text-left">Comuna / Zona</th>
              <th class="border border-slate-300 px-2.5 py-2 text-left">Dirección Puesto</th>
              <th class="border border-slate-300 px-2 py-2 text-center">Mesa</th>
              <th class="border border-slate-300 px-2.5 py-2 text-center">Estado</th>
              <th class="border border-slate-300 px-2.5 py-2 text-center">Día D (Voto)</th>
              <th class="border border-slate-300 px-2 py-2 text-center">Hora</th>
              <th class="border border-slate-300 px-2.5 py-2 text-center">Ficha</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="(s, idx) in simpatizantesFiltradosTabla"
              :key="s.id"
              class="hover:bg-blue-50/90 transition-colors"
              :class="idx % 2 === 1 ? 'bg-slate-50/70' : 'bg-white'"
            >
              <td class="border border-slate-200 px-2 py-1.5 text-center font-mono text-[11px] bg-slate-100 text-slate-500">
                {{ idx + 1 }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 font-mono font-bold text-slate-800 whitespace-nowrap">
                {{ s.cedula || '—' }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 font-semibold text-slate-900">
                {{ s.nombres }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 font-semibold text-slate-900">
                {{ s.apellidos }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 font-mono text-slate-700 whitespace-nowrap">
                {{ s.telefono || '—' }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 text-slate-600">
                {{ s.correo || '—' }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 font-bold text-slate-800 whitespace-nowrap">
                {{ s.territorio?.nombre || '—' }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 font-semibold text-slate-800">
                {{ s.puesto?.nombre || 'Sin puesto' }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 text-slate-600">
                {{ s.puesto?.comuna || '—' }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 text-slate-600">
                {{ s.puesto?.direccion || '—' }}
              </td>
              <td class="border border-slate-200 px-2 py-1.5 text-center font-mono font-bold text-blue-700">
                {{ s.mesa ?? '—' }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 text-center">
                <span
                  class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                  :class="s.estado === 'validado' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'"
                >
                  {{ s.estado }}
                </span>
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 text-center">
                <button
                  type="button"
                  class="px-2 py-0.5 rounded-full text-[10px] font-bold border transition cursor-pointer"
                  :class="s.ha_votado
                    ? 'bg-emerald-600 text-white border-emerald-600'
                    : 'bg-white text-slate-600 border-slate-300 hover:bg-blue-50'"
                  @click="alternarVotoSimp(s)"
                >
                  {{ s.ha_votado ? '✓ Votó' : '⚪ Marcar' }}
                </button>
              </td>
              <td class="border border-slate-200 px-2 py-1.5 text-center font-mono text-[11px] text-slate-500">
                {{ s.hora_voto || '—' }}
              </td>
              <td class="border border-slate-200 px-2.5 py-1.5 text-center">
                <button
                  type="button"
                  class="text-blue-600 hover:text-blue-800 font-bold cursor-pointer"
                  @click="$router.push(`/simpatizantes/${s.id}`)"
                >
                  Ver →
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import api from '@/services/api'

const props = defineProps({
  puestos:          { type: Array,  default: () => [] },
  territorioActual: { type: Object, default: null },
})
const emit = defineEmits(['close', 'select-puesto'])

const maximizado           = ref(false)
const hojaActiva           = ref('puestos') // 'puestos' | 'simpatizantes'
const filtroMunicipio      = ref('')
const filtroComuna         = ref('')
const filtroEstadoSimp     = ref('')
const busquedaTexto        = ref('')
const ordenColumna         = ref('id')
const ordenDireccion       = ref('asc')
const puestoSeleccionadoId = ref(null)

const listaSimpatizantes   = ref([])
const loadingSimpatizantes = ref(false)

/* ── Valores únicos para Slicers ── */
const municipiosUnicos = computed(() => {
  const set = new Set()
  props.puestos.forEach(p => {
    if (p.municipio) set.add(p.municipio.toUpperCase())
  })
  return Array.from(set).sort()
})

const comunasUnicas = computed(() => {
  const set = new Set()
  props.puestos.forEach(p => {
    if (!filtroMunicipio.value || (p.municipio || '').toUpperCase() === filtroMunicipio.value) {
      if (p.comuna) set.add(p.comuna)
    }
  })
  return Array.from(set).sort()
})

/* ── Filtrado y Ordenamiento de la Hoja 1 (Puestos DIVIPOLE) ── */
const puestosFiltradosTabla = computed(() => {
  let rows = [...props.puestos]

  if (filtroMunicipio.value) {
    rows = rows.filter(p => (p.municipio || '').toUpperCase() === filtroMunicipio.value)
  }

  if (filtroComuna.value) {
    rows = rows.filter(p => (p.comuna || '') === filtroComuna.value)
  }

  const q = busquedaTexto.value.trim().toLowerCase()
  if (q) {
    rows = rows.filter(p =>
      (p.nombre || '').toLowerCase().includes(q) ||
      (p.municipio || '').toLowerCase().includes(q) ||
      (p.comuna || '').toLowerCase().includes(q) ||
      (p.direccion || '').toLowerCase().includes(q) ||
      (p.codigo || '').toLowerCase().includes(q)
    )
  }

  const col = ordenColumna.value
  const dir = ordenDireccion.value === 'asc' ? 1 : -1

  rows.sort((a, b) => {
    const va = a[col] ?? ''
    const vb = b[col] ?? ''
    if (typeof va === 'number' || typeof vb === 'number') {
      return (Number(va) - Number(vb)) * dir
    }
    return String(va).localeCompare(String(vb), 'es', { numeric: true }) * dir
  })

  return rows
})

/* ── Sumatorias Totales en Vivo (Fila Σ) ── */
const totalesPuestos = computed(() => {
  return puestosFiltradosTabla.value.reduce((acc, p) => {
    acc.mujeres       += Number(p.mujeres ?? 0)
    acc.hombres       += Number(p.hombres ?? 0)
    acc.censo         += Number(p.censo_total ?? 0)
    acc.mesas         += Number(p.total_mesas ?? 0)
    acc.simpatizantes += Number(p.conteo ?? 0)
    acc.validados     += Number(p.validados_count ?? p.conteo ?? 0)
    acc.votaron       += Number(p.votaron_count ?? 0)
    return acc
  }, { mujeres: 0, hombres: 0, censo: 0, mesas: 0, simpatizantes: 0, validados: 0, votaron: 0 })
})

/* ── Hoja 2: Sabana de Simpatizantes ── */
async function cambiarAHojaSimpatizantes() {
  hojaActiva.value = 'simpatizantes'
  if (listaSimpatizantes.value.length === 0) {
    await cargarSabanaSimpatizantes()
  }
}

async function cargarSabanaSimpatizantes() {
  loadingSimpatizantes.value = true
  try {
    const { data } = await api.get('/simpatizantes', {
      params: { por_pagina: 200 }
    })
    listaSimpatizantes.value = data.data ?? []
  } catch (e) {
    console.error('Error cargando sábana de simpatizantes', e)
  } finally {
    loadingSimpatizantes.value = false
  }
}

const simpatizantesFiltradosTabla = computed(() => {
  let rows = [...listaSimpatizantes.value]

  if (filtroMunicipio.value) {
    rows = rows.filter(s => (s.territorio?.nombre || '').toUpperCase() === filtroMunicipio.value)
  }

  if (filtroEstadoSimp.value) {
    rows = rows.filter(s => s.estado === filtroEstadoSimp.value)
  }

  const q = busquedaTexto.value.trim().toLowerCase()
  if (q) {
    rows = rows.filter(s =>
      (s.nombres || '').toLowerCase().includes(q) ||
      (s.apellidos || '').toLowerCase().includes(q) ||
      (s.cedula || '').toLowerCase().includes(q) ||
      (s.puesto?.nombre || '').toLowerCase().includes(q) ||
      (s.puesto?.comuna || '').toLowerCase().includes(q) ||
      (s.territorio?.nombre || '').toLowerCase().includes(q)
    )
  }

  return rows
})

async function alternarVotoSimp(s) {
  try {
    const { data } = await api.post(`/mapa/simpatizantes/${s.id}/toggle-voto`)
    s.ha_votado = data.ha_votado
    s.hora_voto = data.hora_voto
  } catch (e) {
    console.error('Error al alternar voto', e)
  }
}

function ordenarPor(col) {
  if (ordenColumna.value === col) {
    ordenDireccion.value = ordenDireccion.value === 'asc' ? 'desc' : 'asc'
  } else {
    ordenColumna.value   = col
    ordenDireccion.value = 'desc'
  }
}

function iconoOrden(col) {
  if (ordenColumna.value !== col) return '↕'
  return ordenDireccion.value === 'asc' ? '▲' : '▼'
}

function seleccionarFilaPuesto(p) {
  puestoSeleccionadoId.value = p.id
  emit('select-puesto', p)
}

function desglosarCodigo(codigo) {
  const parts = String(codigo || '').split('-')
  if (parts.length === 4) {
    return { dd: parts[0], mm: parts[1], zz: parts[2], pp: parts[3] }
  }
  return { dd: '09', mm: '001', zz: '01', pp: codigo || '01' }
}

/* ── Exportar a Excel (CSV con BOM UTF-8) ── */
function exportarExcelCSV() {
  let headers = []
  let rows = []
  let filename = ''

  if (hojaActiva.value === 'puestos') {
    filename = `DIVIPOLE_Centro_Sur_${new Date().toISOString().slice(0, 10)}.csv`
    headers = [
      'CODIGO', 'DEPARTAMENTO', 'MUNICIPIO', 'PUESTO DE VOTACION',
      'MUJERES', 'HOMBRES', 'TOTAL CENSO', 'MESAS',
      'COMUNA / CORREGIMIENTO', 'DIRECCION', 'LATITUD', 'LONGITUD',
      'SIMPATIZANTES', 'VALIDADOS', 'VOTARON DIA D'
    ]
    rows = puestosFiltradosTabla.value.map(p => [
      p.codigo || `PV-${p.id}`,
      'CALDAS',
      p.municipio || 'MANIZALES',
      p.nombre || '',
      p.mujeres ?? 0,
      p.hombres ?? 0,
      p.censo_total ?? 0,
      p.total_mesas ?? 0,
      p.comuna || '',
      p.direccion || '',
      p.latitud ?? '',
      p.longitud ?? '',
      p.conteo ?? 0,
      p.validados_count ?? 0,
      p.votaron_count ?? 0,
    ])
  } else {
    filename = `Simpatizantes_Centro_Sur_${new Date().toISOString().slice(0, 10)}.csv`
    headers = [
      'CEDULA', 'NOMBRES', 'APELLIDOS', 'TELEFONO', 'CORREO',
      'MUNICIPIO', 'PUESTO DE VOTACION', 'COMUNA / ZONA', 'DIRECCION PUESTO',
      'MESA', 'ESTADO', 'VOTO DIA D', 'HORA VOTO'
    ]
    rows = simpatizantesFiltradosTabla.value.map(s => [
      s.cedula || '',
      s.nombres || '',
      s.apellidos || '',
      s.telefono || '',
      s.correo || '',
      s.territorio?.nombre || '',
      s.puesto?.nombre || '',
      s.puesto?.comuna || '',
      s.puesto?.direccion || '',
      s.mesa || '',
      s.estado || '',
      s.ha_votado ? 'SI' : 'NO',
      s.hora_voto || '',
    ])
  }

  const escapeCsv = val => `"${String(val ?? '').replace(/"/g, '""')}"`
  const csvContent = '\uFEFF' + [
    headers.map(escapeCsv).join(';'),
    ...rows.map(r => r.map(escapeCsv).join(';'))
  ].join('\r\n')

  const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' })
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = filename
  a.click()
  URL.revokeObjectURL(url)
}
</script>

