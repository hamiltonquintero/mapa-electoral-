<template>
  <div class="min-h-full bg-slate-100 flex flex-col">
    <!-- ── Encabezado Ejecutivo Estilo Power BI / Excel ──────────── -->
    <div class="bg-slate-900 text-white px-6 py-4 border-b border-slate-800 shadow-md">
      <div class="max-w-[1800px] mx-auto flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
          <div class="flex items-center gap-2.5">
            <span class="px-2.5 py-0.5 rounded-md bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 text-[11px] font-black uppercase tracking-wider">
              Power BI · Excel Data Grid
            </span>
            <span class="text-xs text-slate-400 font-medium">
              Censo Oficial Registraduría (DIVIPOLE 2026) · Departamento de Caldas (27 Municipios)
            </span>
          </div>
          <h1 class="text-xl font-black tracking-tight text-white mt-1">
            Centro de Inteligencia y Base de Datos Electoral
          </h1>
        </div>

        <!-- Pestañas de Hojas de Trabajo (Libros) + Acciones -->
        <div class="flex flex-wrap items-center gap-2.5">
          <div class="inline-flex bg-slate-800 p-1 rounded-xl border border-slate-700">
            <button
              type="button"
              class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-2 cursor-pointer"
              :class="hojaActiva === 'puestos'
                ? 'bg-blue-600 text-white shadow-sm'
                : 'text-slate-300 hover:text-white hover:bg-slate-700/60'"
              @click="hojaActiva = 'puestos'"
            >
              <span>📍</span>
              <span>DIVIPOLE Puestos ({{ puestosFiltradosTabla.length }})</span>
            </button>

            <button
              type="button"
              class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-2 cursor-pointer"
              :class="hojaActiva === 'resumen'
                ? 'bg-blue-600 text-white shadow-sm'
                : 'text-slate-300 hover:text-white hover:bg-slate-700/60'"
              @click="hojaActiva = 'resumen'"
            >
              <span>🏛️</span>
              <span> Consolidado por Municipio / Comuna</span>
            </button>

            <button
              type="button"
              class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-2 cursor-pointer"
              :class="hojaActiva === 'simpatizantes'
                ? 'bg-blue-600 text-white shadow-sm'
                : 'text-slate-300 hover:text-white hover:bg-slate-700/60'"
              @click="cambiarAHojaSimpatizantes"
            >
              <span>👥</span>
              <span>Sábana Simpatizantes ({{ simpatizantesFiltradosTabla.length }})</span>
            </button>
          </div>

          <button
            type="button"
            class="bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold px-4 py-2 rounded-xl flex items-center gap-2 transition shadow-sm cursor-pointer"
            @click="exportarExcelCSV"
          >
            <span>📥</span>
            <span>Exportar Hoja a Excel (.CSV)</span>
          </button>

          <button
            type="button"
            class="bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold px-3.5 py-2 rounded-xl flex items-center gap-1.5 transition shadow-sm cursor-pointer"
            @click="$router.push('/estructura-mando')"
          >
            <span>📞</span>
            <span>Líderes y Mando</span>
          </button>

          <button
            type="button"
            class="bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-bold px-3.5 py-2 rounded-xl flex items-center gap-1.5 transition cursor-pointer"
            @click="$router.push('/mapa')"
          >
            <span>🗺️</span>
            <span>Ir al Mapa</span>
          </button>
        </div>
      </div>
    </div>

    <!-- ── Contenedor Principal Espacioso ────────────────────────── -->
    <div class="max-w-[1800px] w-full mx-auto px-6 py-5 space-y-5 flex-1 flex flex-col">

      <!-- 1. TARJETAS KPI EJECUTIVAS (Estilo Power BI) -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <!-- KPI 1: Población Electoral Total -->
        <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs flex flex-col justify-between">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Población Electoral</span>
            <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-base font-bold">📋</span>
          </div>
          <p class="text-2xl font-black text-slate-900 mt-2 tracking-tight">
            {{ totalesPuestos.censo.toLocaleString('es-CO') }}
          </p>
          <div class="mt-2 pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
            <span>📍 <strong class="text-slate-800">{{ puestosFiltradosTabla.length }}</strong> puestos</span>
            <span>🗳️ <strong class="text-slate-800">{{ totalesPuestos.mesas.toLocaleString('es-CO') }}</strong> mesas</span>
          </div>
        </div>

        <!-- KPI 2: Mujeres Habilitadas -->
        <div class="bg-white rounded-2xl border border-pink-200/80 p-4 shadow-xs flex flex-col justify-between">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-pink-700">Mujeres (Censo)</span>
            <span class="px-2 py-0.5 rounded-full bg-pink-50 text-pink-700 text-xs font-black">{{ pctMujeres }}%</span>
          </div>
          <p class="text-2xl font-black text-pink-900 mt-2 tracking-tight">
            {{ totalesPuestos.mujeres.toLocaleString('es-CO') }}
          </p>
          <div class="mt-2 pt-2 border-t border-pink-100">
            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
              <div class="h-full bg-pink-500 rounded-full transition-all duration-500" :style="{ width: pctMujeres + '%' }" />
            </div>
          </div>
        </div>

        <!-- KPI 3: Hombres Habilitados -->
        <div class="bg-white rounded-2xl border border-blue-200/80 p-4 shadow-xs flex flex-col justify-between">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-blue-700">Hombres (Censo)</span>
            <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 text-xs font-black">{{ pctHombres }}%</span>
          </div>
          <p class="text-2xl font-black text-blue-900 mt-2 tracking-tight">
            {{ totalesPuestos.hombres.toLocaleString('es-CO') }}
          </p>
          <div class="mt-2 pt-2 border-t border-blue-100">
            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
              <div class="h-full bg-blue-600 rounded-full transition-all duration-500" :style="{ width: pctHombres + '%' }" />
            </div>
          </div>
        </div>

        <!-- KPI 4: Simpatizantes Registrados -->
        <div class="bg-white rounded-2xl border border-indigo-200/80 p-4 shadow-xs flex flex-col justify-between">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-indigo-700">Simpatizantes</span>
            <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-base">👥</span>
          </div>
          <p class="text-2xl font-black text-indigo-950 mt-2 tracking-tight">
            {{ totalesPuestos.simpatizantes.toLocaleString('es-CO') }}
          </p>
          <div class="mt-2 pt-2 border-t border-indigo-50 flex items-center justify-between text-xs">
            <span class="text-emerald-700 font-semibold">✓ {{ totalesPuestos.validados.toLocaleString('es-CO') }} validados</span>
            <span class="text-slate-400">en selección</span>
          </div>
        </div>

        <!-- KPI 5: Votaron Día D -->
        <div class="bg-white rounded-2xl border border-purple-200/80 p-4 shadow-xs flex flex-col justify-between">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-purple-700">Votaron (Día D)</span>
            <span class="px-2 py-0.5 rounded-full bg-purple-50 text-purple-700 text-xs font-black">
              {{ totalesPuestos.simpatizantes ? Math.round((totalesPuestos.votaron / totalesPuestos.simpatizantes) * 100) : 0 }}%
            </span>
          </div>
          <p class="text-2xl font-black text-purple-900 mt-2 tracking-tight">
            {{ totalesPuestos.votaron.toLocaleString('es-CO') }}
          </p>
          <div class="mt-2 pt-2 border-t border-purple-50 flex items-center justify-between text-xs text-slate-500">
            <span>Pendientes por votar:</span>
            <strong class="text-slate-800">{{ Math.max(0, totalesPuestos.simpatizantes - totalesPuestos.votaron).toLocaleString('es-CO') }}</strong>
          </div>
        </div>
      </div>

      <!-- 2. BARRA DE SEGMENTADORES (SLICERS POWER BI) -->
      <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <!-- Slicer de las 6 Subregiones de Caldas -->
          <div class="flex flex-wrap items-center gap-1.5">
            <span class="text-xs font-extrabold uppercase tracking-wider text-slate-400 mr-2">
              Subregión:
            </span>
            <button
              type="button"
              class="px-3 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer border"
              :class="!filtroSubregion && !filtroMunicipio
                ? 'bg-slate-900 text-white border-slate-900 shadow-xs'
                : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
              @click="seleccionarSubregionSlicer('')"
            >
              Todo Caldas ({{ mapa.puestos.length }})
            </button>

            <button
              v-for="sub in subregionesSlicer"
              :key="sub.key"
              type="button"
              class="px-3 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer border flex items-center gap-1.5"
              :class="filtroSubregion === sub.key
                ? 'bg-blue-600 text-white border-blue-600 shadow-xs'
                : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'"
              @click="seleccionarSubregionSlicer(sub.key)"
            >
              <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: sub.color }" />
              <span>{{ sub.label }}</span>
              <span
                class="text-[10px] px-1.5 py-0.2 rounded-full font-black"
                :class="filtroSubregion === sub.key ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'"
              >
                {{ sub.count }}
              </span>
            </button>
          </div>

          <!-- Limpiar filtros -->
          <button
            v-if="filtroSubregion || filtroMunicipio || filtroComuna || filtroEstadoSimp || busquedaTexto"
            type="button"
            class="text-xs font-bold text-rose-600 hover:text-rose-800 px-2.5 py-1 rounded-lg hover:bg-rose-50 transition cursor-pointer"
            @click="limpiarFiltrosTabla"
          >
            ✕ Restablecer todos los filtros
          </button>
        </div>

        <!-- Segunda fila de filtros: Municipio (27) + Comuna/Zona + Estado + Buscador Global de Celdas -->
        <div class="pt-2 border-t border-slate-100 flex flex-wrap items-center gap-3">
          <!-- Selector de Municipio (27 de Caldas o filtrados por subregión) -->
          <div class="flex items-center gap-2">
            <label class="text-xs font-bold text-slate-600">Municipio:</label>
            <select
              v-model="filtroMunicipio"
              class="bg-slate-50 border border-slate-300 text-slate-800 text-xs font-semibold rounded-xl px-3 py-2 outline-none focus:border-blue-500 focus:bg-white min-w-[210px]"
              @change="filtroComuna = ''"
            >
              <option value="">Todos ({{ municipiosSlicer.length }} municipios)</option>
              <option v-for="m in municipiosSlicer" :key="m.key" :value="m.key">
                {{ m.label }} — {{ m.subregion }} ({{ m.count }})
              </option>
            </select>
          </div>
          <!-- Selector de Comuna / Corregimiento -->
          <div v-if="hojaActiva !== 'simpatizantes'" class="flex items-center gap-2">
            <label class="text-xs font-bold text-slate-600">Comuna / Corregimiento:</label>
            <select
              v-model="filtroComuna"
              class="bg-slate-50 border border-slate-300 text-slate-800 text-xs font-semibold rounded-xl px-3 py-2 outline-none focus:border-blue-500 focus:bg-white min-w-[240px]"
            >
              <option value="">Todas las Comunas y Corregimientos ({{ comunasUnicas.length }})</option>
              <option v-for="c in comunasUnicas" :key="c" :value="c">{{ c }}</option>
            </select>
          </div>

          <!-- Selector de Estado en hoja Simpatizantes -->
          <div v-if="hojaActiva === 'simpatizantes'" class="flex items-center gap-2">
            <label class="text-xs font-bold text-slate-600">Estado Registro:</label>
            <select
              v-model="filtroEstadoSimp"
              class="bg-slate-50 border border-slate-300 text-slate-800 text-xs font-semibold rounded-xl px-3 py-2 outline-none focus:border-blue-500 focus:bg-white"
            >
              <option value="">Todos los Estados</option>
              <option value="validado">✓ Validados</option>
              <option value="borrador">⏳ Borradores</option>
              <option value="pendiente_evidencia">📎 Pendiente Evidencia</option>
            </select>
          </div>

          <!-- Buscador instantáneo en todas las columnas -->
          <div class="flex-1 min-w-[260px]">
            <input
              v-model="busquedaTexto"
              type="search"
              placeholder="🔍 Buscar por nombre de colegio/puesto, código (09-001...), dirección, comuna o cédula..."
              class="w-full bg-slate-50 border border-slate-300 text-slate-900 placeholder-slate-400 text-xs rounded-xl px-3.5 py-2 outline-none focus:border-blue-500 focus:bg-white transition"
            />
          </div>

          <!-- Toggle para mostrar u ocultar columnas técnicas (dd, mm, zz, pp, Latitud, Longitud) -->
          <button
            v-if="hojaActiva === 'puestos'"
            type="button"
            class="px-3.5 py-2 rounded-xl text-xs font-bold border transition cursor-pointer flex items-center gap-1.5"
            :class="mostrarColumnasTecnicas
              ? 'bg-slate-900 text-white border-slate-900'
              : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-300'"
            @click="mostrarColumnasTecnicas = !mostrarColumnasTecnicas"
          >
            <span>🔧</span>
            <span>{{ mostrarColumnasTecnicas ? 'Ocultar Códigos y Coordenadas' : 'Ver Códigos (dd-mm-zz-pp) y Coordenadas' }}</span>
          </button>
        </div>
      </div>

      <!-- 3. CUADRÍCULA DE DATOS PRINCIPAL (EXCEL / POWER BI GRID) -->
      <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden flex-1 flex flex-col">

        <!-- =========================================================
             HOJA 1: MATRIZ OFICIAL DIVIPOLE DE PUESTOS DE VOTACIÓN
             ========================================================= -->
        <div v-if="hojaActiva === 'puestos'" class="overflow-x-auto flex-1">
          <table class="w-full border-collapse text-xs">
            <thead class="sticky top-0 z-20 bg-slate-800 text-white uppercase tracking-wider font-extrabold text-[11px]">
              <tr>
                <template v-if="mostrarColumnasTecnicas">
                  <th class="border-r border-slate-700 px-2 py-3.5 text-center w-10 bg-slate-900">dd</th>
                  <th class="border-r border-slate-700 px-2 py-3.5 text-center w-11 bg-slate-900">mm</th>
                  <th class="border-r border-slate-700 px-2 py-3.5 text-center w-10 bg-slate-900">zz</th>
                  <th class="border-r border-slate-700 px-2 py-3.5 text-center w-10 bg-slate-900 cursor-pointer hover:bg-slate-700" @click="ordenarPor('codigo')">
                    pp
                  </th>
                  <th class="border-r border-slate-700 px-3 py-3.5 text-left">Departamento</th>
                </template>
                <th class="border-r border-slate-700 px-4 py-3.5 text-left cursor-pointer hover:bg-slate-700" @click="ordenarPor('municipio')">
                  Municipio {{ iconoOrden('municipio') }}
                </th>
                <th class="border-r border-slate-700 px-4 py-3.5 text-left cursor-pointer hover:bg-slate-700 min-w-[260px]" @click="ordenarPor('nombre')">
                  Puesto de Votación y Dirección {{ iconoOrden('nombre') }}
                </th>
                <th class="border-r border-slate-700 px-4 py-3.5 text-left cursor-pointer hover:bg-slate-700 min-w-[180px]" @click="ordenarPor('comuna')">
                  Comuna / Corregimiento {{ iconoOrden('comuna') }}
                </th>
                <th class="border-r border-slate-700 px-4 py-3.5 text-right cursor-pointer hover:bg-slate-700 text-pink-200 whitespace-nowrap" @click="ordenarPor('mujeres')">
                  👩 Mujeres {{ iconoOrden('mujeres') }}
                </th>
                <th class="border-r border-slate-700 px-4 py-3.5 text-right cursor-pointer hover:bg-slate-700 text-blue-200 whitespace-nowrap" @click="ordenarPor('hombres')">
                  👨 Hombres {{ iconoOrden('hombres') }}
                </th>
                <th class="border-r border-slate-700 px-4 py-3.5 text-right cursor-pointer hover:bg-slate-700 bg-amber-500/20 text-amber-200 whitespace-nowrap" @click="ordenarPor('censo_total')">
                  Total Censo {{ iconoOrden('censo_total') }}
                </th>
                <th class="border-r border-slate-700 px-3 py-3.5 text-right cursor-pointer hover:bg-slate-700 whitespace-nowrap" @click="ordenarPor('total_mesas')">
                  Mesas {{ iconoOrden('total_mesas') }}
                </th>
                <template v-if="mostrarColumnasTecnicas">
                  <th class="border-r border-slate-700 px-2.5 py-3.5 text-right font-mono">Latitud</th>
                  <th class="border-r border-slate-700 px-2.5 py-3.5 text-right font-mono">Longitud</th>
                </template>
                <th class="border-r border-slate-700 px-4 py-3.5 text-right cursor-pointer hover:bg-slate-700 bg-blue-500/20 text-cyan-200 whitespace-nowrap" @click="ordenarPor('conteo')">
                  Nuestros Simp. {{ iconoOrden('conteo') }}
                </th>
                <th class="border-r border-slate-700 px-3 py-3.5 text-right cursor-pointer hover:bg-slate-700 whitespace-nowrap" @click="ordenarPor('meta_votos')">
                  Meta {{ iconoOrden('meta_votos') }}
                </th>
                <th class="border-r border-slate-700 px-3 py-3.5 text-right cursor-pointer hover:bg-slate-700 text-rose-200 whitespace-nowrap" @click="ordenarPor('faltantes')">
                  Faltan {{ iconoOrden('faltantes') }}
                </th>
                <th class="border-r border-slate-700 px-4 py-3.5 text-center cursor-pointer hover:bg-slate-700 whitespace-nowrap" @click="ordenarPor('porcentaje_meta')">
                  Balance / Trabajo {{ iconoOrden('porcentaje_meta') }}
                </th>
                <th class="border-r border-slate-700 px-4 py-3.5 text-left min-w-[190px]">
                  👤 Líder / Contacto Sector
                </th>
                <th class="px-4 py-3.5 text-center">Acción</th>
              </tr>
            </thead>

            <tbody class="divide-y divide-slate-200">
              <tr
                v-for="(p, idx) in puestosFiltradosTabla"
                :key="p.id"
                class="hover:bg-blue-50/70 transition-colors"
                :class="idx % 2 === 1 ? 'bg-slate-50/50' : 'bg-white'"
              >
                <template v-if="mostrarColumnasTecnicas">
                  <td class="border-r border-slate-100 px-2 py-3.5 text-center font-mono text-[11px] bg-slate-100/70 text-slate-600">
                    {{ desglosarCodigo(p.codigo).dd }}
                  </td>
                  <td class="border-r border-slate-100 px-2 py-3.5 text-center font-mono text-[11px] bg-slate-100/70 text-slate-600">
                    {{ desglosarCodigo(p.codigo).mm }}
                  </td>
                  <td class="border-r border-slate-100 px-2 py-3.5 text-center font-mono text-[11px] bg-slate-100/70 text-slate-600">
                    {{ desglosarCodigo(p.codigo).zz }}
                  </td>
                  <td class="border-r border-slate-100 px-2 py-3.5 text-center font-mono text-[11px] bg-slate-100/70 font-bold text-slate-900">
                    {{ desglosarCodigo(p.codigo).pp }}
                  </td>
                  <td class="border-r border-slate-100 px-3 py-3.5 text-slate-500 font-medium whitespace-nowrap">
                    CALDAS
                  </td>
                </template>
                <td class="border-r border-slate-100 px-4 py-3.5 font-extrabold text-slate-800 whitespace-nowrap">
                  {{ p.municipio || 'MANIZALES' }}
                </td>
                <td class="border-r border-slate-100 px-4 py-3.5">
                  <p class="font-bold text-slate-900 text-[13px] leading-snug">{{ p.nombre }}</p>
                  <p class="text-[11px] text-slate-500 mt-0.5">📍 {{ p.direccion || 'Cabecera Municipal' }}</p>
                </td>
                <td class="border-r border-slate-100 px-4 py-3.5 text-slate-700 font-medium">
                  {{ p.comuna || 'CABECERA / ESPECIAL' }}
                </td>
                <td class="border-r border-slate-100 px-4 py-3.5 text-right font-mono text-pink-800 font-bold bg-pink-50/20 whitespace-nowrap">
                  {{ Number(p.mujeres ?? 0).toLocaleString('es-CO') }}
                </td>
                <td class="border-r border-slate-100 px-4 py-3.5 text-right font-mono text-blue-800 font-bold bg-blue-50/20 whitespace-nowrap">
                  {{ Number(p.hombres ?? 0).toLocaleString('es-CO') }}
                </td>
                <!-- Barra de datos estilo Power BI para Censo Electoral -->
                <td class="border-r border-slate-100 px-4 py-3.5 text-right font-mono font-black text-slate-900 relative overflow-hidden whitespace-nowrap">
                  <div
                    class="absolute inset-y-0 left-0 bg-amber-200/45 pointer-events-none"
                    :style="{ width: Math.min(100, Math.round(((p.censo_total || 0) / 11500) * 100)) + '%' }"
                  />
                  <span class="relative z-10">{{ Number(p.censo_total ?? 0).toLocaleString('es-CO') }}</span>
                </td>
                <td class="border-r border-slate-100 px-3 py-3.5 text-right font-mono font-bold text-slate-800 whitespace-nowrap">
                  {{ p.total_mesas ?? 0 }}
                </td>
                <template v-if="mostrarColumnasTecnicas">
                  <td class="border-r border-slate-100 px-2.5 py-3.5 text-right font-mono text-[11px] text-slate-500 whitespace-nowrap">
                    {{ p.latitud ? Number(p.latitud).toFixed(6) : '—' }}
                  </td>
                  <td class="border-r border-slate-100 px-2.5 py-3.5 text-right font-mono text-[11px] text-slate-500 whitespace-nowrap">
                    {{ p.longitud ? Number(p.longitud).toFixed(6) : '—' }}
                  </td>
                </template>
                <!-- Barra de datos para Simpatizantes -->
                <td class="border-r border-slate-100 px-4 py-3.5 text-right font-mono font-black text-blue-800 relative overflow-hidden whitespace-nowrap">
                  <div
                    class="absolute inset-y-0 left-0 bg-blue-200/50 pointer-events-none"
                    :style="{ width: Math.min(100, Math.round(((p.conteo || 0) / 15) * 100)) + '%' }"
                  />
                  <span class="relative z-10">{{ p.conteo ?? 0 }}</span>
                </td>
                <!-- Meta del Puesto (editable en 1 clic) -->
                <td class="border-r border-slate-100 px-3 py-3.5 text-right font-mono font-bold text-slate-700 whitespace-nowrap">
                  <form
                    v-if="editandoMetaPuestoId === p.id"
                    class="inline-flex items-center justify-end gap-1"
                    @submit.prevent="guardarMetaPuestoInline(p.id)"
                  >
                    <input
                      v-model.number="metaPuestoValor"
                      type="number"
                      min="1"
                      max="100000"
                      class="w-16 px-1.5 py-0.5 text-xs font-mono font-bold text-right border border-blue-400 rounded bg-white focus:outline-none focus:ring-1 focus:ring-blue-500"
                      autofocus
                    />
                    <button
                      type="submit"
                      :disabled="guardandoMetaPuesto"
                      class="px-1.5 py-0.5 text-[10px] font-bold bg-blue-600 text-white rounded hover:bg-blue-700 disabled:opacity-50 cursor-pointer"
                    >✓</button>
                    <button
                      type="button"
                      class="px-1.5 py-0.5 text-[10px] font-bold bg-slate-200 text-slate-700 rounded hover:bg-slate-300 cursor-pointer"
                      @click="editandoMetaPuestoId = null"
                    >✕</button>
                  </form>
                  <button
                    v-else
                    type="button"
                    title="Clic para cambiar la meta de este puesto"
                    class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded hover:bg-blue-50 hover:text-blue-700 transition cursor-pointer group"
                    @click="iniciarEdicionMetaPuesto(p)"
                  >
                    <span>{{ p.meta_votos ?? Math.max(15, (p.total_mesas || 1) * 10) }}</span>
                    <span class="text-[10px] opacity-40 group-hover:opacity-100">✏️</span>
                  </button>
                </td>
                <!-- Brecha / Faltantes -->
                <td class="border-r border-slate-100 px-3 py-3.5 text-right font-mono font-black whitespace-nowrap" :class="(p.faltantes ?? 10) > 0 ? 'text-rose-700' : 'text-emerald-700'">
                  {{ (p.faltantes ?? 10) > 0 ? `-${p.faltantes ?? Math.max(0, Math.max(15, (p.total_mesas || 1) * 10) - (p.conteo || 0))}` : '✓ OK' }}
                </td>
                <!-- Diagnóstico de Balance -->
                <td class="border-r border-slate-100 px-4 py-3.5 text-center whitespace-nowrap">
                  <span
                    class="px-2.5 py-1 rounded-full text-[11px] font-black"
                    :class="(p.porcentaje_meta ?? 0) >= 75
                      ? 'bg-emerald-100 text-emerald-800'
                      : (p.porcentaje_meta ?? 0) >= 35
                        ? 'bg-amber-100 text-amber-800'
                        : 'bg-rose-100 text-rose-800'"
                  >
                    {{ (p.porcentaje_meta ?? 0) >= 75 ? '🟢 Buen ritmo' : (p.porcentaje_meta ?? 0) >= 35 ? '🟡 Reforzar' : '🔴 Meter trabajo' }}
                    ({{ p.porcentaje_meta ?? 0 }}%)
                  </span>
                </td>
                <!-- Líder Responsable del Puesto o Comuna -->
                <td class="border-r border-slate-100 px-4 py-3.5">
                  <div v-if="p.lider_puesto">
                    <p class="font-bold text-slate-900 leading-tight">{{ p.lider_puesto.nombre }}</p>
                    <a :href="`tel:${p.lider_puesto.telefono}`" class="text-[11px] font-mono text-blue-600 hover:underline">
                      📞 {{ p.lider_puesto.telefono }}
                    </a>
                  </div>
                  <div v-else-if="p.lider_comuna">
                    <p class="text-[11px] font-semibold text-slate-700 leading-tight">{{ p.lider_comuna.nombre }} <span class="text-[9px] text-slate-400">(Comuna)</span></p>
                    <a :href="`tel:${p.lider_comuna.telefono}`" class="text-[10px] font-mono text-blue-600 hover:underline">
                      📞 {{ p.lider_comuna.telefono }}
                    </a>
                  </div>
                  <button
                    v-else
                    type="button"
                    class="text-[11px] font-bold text-rose-600 hover:text-rose-800 cursor-pointer"
                    @click="$router.push('/estructura-mando')"
                  >
                    ⚠️ Asignar líder →
                  </button>
                </td>
                <td class="px-4 py-3.5 text-center whitespace-nowrap">
                  <button
                    type="button"
                    class="px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-600 text-blue-700 hover:text-white font-bold text-xs transition cursor-pointer"
                    @click="irAPuestoEnMapa(p)"
                    title="Volar a este puesto en el Mapa Electoral"
                  >
                    📍 Mapa
                  </button>
                </td>
              </tr>
            </tbody>

            <!-- Fila Inferior Fija Σ TOTALES -->
            <tfoot class="sticky bottom-0 z-20 bg-slate-900 text-white font-black text-xs">
              <tr>
                <td :colspan="mostrarColumnasTecnicas ? 8 : 3" class="border-r border-slate-700 px-4 py-3.5 text-right uppercase tracking-wider text-amber-300">
                  Σ TOTALES ({{ puestosFiltradosTabla.length }} puestos):
                </td>
                <td class="border-r border-slate-700 px-4 py-3.5 text-right font-mono text-pink-300 whitespace-nowrap">
                  {{ totalesPuestos.mujeres.toLocaleString('es-CO') }}
                </td>
                <td class="border-r border-slate-700 px-4 py-3.5 text-right font-mono text-blue-300 whitespace-nowrap">
                  {{ totalesPuestos.hombres.toLocaleString('es-CO') }}
                </td>
                <td class="border-r border-slate-700 px-4 py-3.5 text-right font-mono text-amber-300 text-sm whitespace-nowrap">
                  {{ totalesPuestos.censo.toLocaleString('es-CO') }}
                </td>
                <td class="border-r border-slate-700 px-3 py-3.5 text-right font-mono whitespace-nowrap">
                  {{ totalesPuestos.mesas.toLocaleString('es-CO') }}
                </td>
                <td v-if="mostrarColumnasTecnicas" colspan="2" class="border-r border-slate-700 px-3 py-3.5 text-left text-slate-400 font-normal">
                  Coordenadas WGS84
                </td>
                <td class="border-r border-slate-700 px-4 py-3.5 text-right font-mono text-cyan-300 text-sm whitespace-nowrap">
                  {{ totalesPuestos.simpatizantes.toLocaleString('es-CO') }}
                </td>
                <td class="border-r border-slate-700 px-3 py-3.5 text-right font-mono text-slate-200 whitespace-nowrap">
                  {{ totalesPuestos.meta.toLocaleString('es-CO') }}
                </td>
                <td class="border-r border-slate-700 px-3 py-3.5 text-right font-mono text-rose-300 whitespace-nowrap">
                  {{ Math.max(0, totalesPuestos.meta - totalesPuestos.simpatizantes) > 0 ? '-' + Math.max(0, totalesPuestos.meta - totalesPuestos.simpatizantes).toLocaleString('es-CO') : '0' }}
                </td>
                <td colspan="3" class="px-4 py-3.5 text-left text-xs text-emerald-300">
                  Avance Global: {{ totalesPuestos.meta ? Math.round((totalesPuestos.simpatizantes / totalesPuestos.meta) * 100) : 0 }}% de la meta
                </td>
              </tr>
            </tfoot>
          </table>
        </div>

        <!-- =========================================================
             HOJA 2: TABLA DINÁMICA CONSOLIDADA POR MUNICIPIO Y COMUNA
             ========================================================= -->
        <div v-else-if="hojaActiva === 'resumen'" class="overflow-x-auto flex-1">
          <table class="w-full border-collapse text-xs">
            <thead class="bg-slate-800 text-white uppercase tracking-wider font-extrabold text-[11px]">
              <tr>
                <th class="border-r border-slate-700 px-4 py-3 text-left">Municipio</th>
                <th class="border-r border-slate-700 px-4 py-3 text-left">Comuna / Corregimiento / Zona</th>
                <th class="border-r border-slate-700 px-3 py-3 text-right">Puestos</th>
                <th class="border-r border-slate-700 px-3.5 py-3 text-right text-pink-200">👩 Mujeres</th>
                <th class="border-r border-slate-700 px-3.5 py-3 text-right text-blue-200">👨 Hombres</th>
                <th class="border-r border-slate-700 px-3.5 py-3 text-right bg-amber-500/20 text-amber-200">Total Censo (Población Electoral)</th>
                <th class="border-r border-slate-700 px-3.5 py-3 text-center">Proporción M / H</th>
                <th class="border-r border-slate-700 px-3 py-3 text-right">Mesas</th>
                <th class="border-r border-slate-700 px-3.5 py-3 text-right bg-blue-500/20 text-cyan-200">Simpatizantes</th>
                <th class="px-3 py-3 text-center">Filtrar Puestos</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
              <tr
                v-for="(grupo, idx) in resumenPorComuna"
                :key="grupo.key"
                class="hover:bg-blue-50/70 transition-colors"
                :class="idx % 2 === 1 ? 'bg-slate-50/60' : 'bg-white'"
              >
                <td class="border-r border-slate-200 px-4 py-2.5 font-extrabold text-slate-900">
                  {{ grupo.municipio }}
                </td>
                <td class="border-r border-slate-200 px-4 py-2.5 font-bold text-slate-800">
                  {{ grupo.comuna }}
                </td>
                <td class="border-r border-slate-200 px-3 py-2.5 text-right font-mono font-bold text-slate-700">
                  {{ grupo.puestos }}
                </td>
                <td class="border-r border-slate-200 px-3.5 py-2.5 text-right font-mono text-pink-800 font-semibold">
                  {{ grupo.mujeres.toLocaleString('es-CO') }}
                </td>
                <td class="border-r border-slate-200 px-3.5 py-2.5 text-right font-mono text-blue-800 font-semibold">
                  {{ grupo.hombres.toLocaleString('es-CO') }}
                </td>
                <td class="border-r border-slate-200 px-3.5 py-2.5 text-right font-mono font-black text-slate-900 bg-amber-50/50">
                  {{ grupo.censo.toLocaleString('es-CO') }}
                </td>
                <td class="border-r border-slate-200 px-3.5 py-2.5">
                  <div class="flex items-center gap-2">
                    <span class="text-[10px] font-bold text-pink-700 w-8 text-right">{{ grupo.pctMujeres }}%</span>
                    <div class="flex-1 h-2 bg-blue-500 rounded-full overflow-hidden flex min-w-[70px]">
                      <div class="h-full bg-pink-500" :style="{ width: grupo.pctMujeres + '%' }" />
                    </div>
                    <span class="text-[10px] font-bold text-blue-700 w-8">{{ 100 - grupo.pctMujeres }}%</span>
                  </div>
                </td>
                <td class="border-r border-slate-200 px-3 py-2.5 text-right font-mono font-bold text-slate-800">
                  {{ grupo.mesas.toLocaleString('es-CO') }}
                </td>
                <td class="border-r border-slate-200 px-3.5 py-2.5 text-right font-mono font-black text-blue-700 bg-blue-50/40">
                  {{ grupo.simpatizantes.toLocaleString('es-CO') }}
                </td>
                <td class="px-3 py-2.5 text-center">
                  <button
                    type="button"
                    class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-blue-600 text-slate-700 hover:text-white font-bold text-[11px] transition cursor-pointer"
                    @click="filtrarGrupoComuna(grupo)"
                  >
                    Ver {{ grupo.puestos }} puestos →
                  </button>
                </td>
              </tr>
            </tbody>
          </table>

          <!-- Paginación servidor para escalar a 100.000+ simpatizantes -->
          <div
            v-if="paginacionSimp && paginacionSimp.last_page > 1"
            class="flex items-center justify-between px-4 py-3 bg-slate-50 border-t border-slate-200 text-xs"
          >
            <span class="text-slate-600 font-medium">
              Página <strong>{{ paginacionSimp.current_page }}</strong> de <strong>{{ paginacionSimp.last_page }}</strong>
              · Total en BD: <strong>{{ (paginacionSimp.total || 0).toLocaleString('es-CO') }}</strong> simpatizantes
            </span>
            <div class="flex items-center gap-2">
              <button
                type="button"
                class="px-3 py-1.5 rounded-lg bg-white border border-slate-300 font-bold text-slate-700 hover:bg-slate-100 disabled:opacity-40 cursor-pointer"
                :disabled="paginacionSimp.current_page <= 1 || loadingSimpatizantes"
                @click="cargarSabanaSimpatizantes(paginacionSimp.current_page - 1)"
              >
                ← Anterior
              </button>
              <button
                type="button"
                class="px-3 py-1.5 rounded-lg bg-white border border-slate-300 font-bold text-slate-700 hover:bg-slate-100 disabled:opacity-40 cursor-pointer"
                :disabled="paginacionSimp.current_page >= paginacionSimp.last_page || loadingSimpatizantes"
                @click="cargarSabanaSimpatizantes(paginacionSimp.current_page + 1)"
              >
                Siguiente →
              </button>
            </div>
          </div>
        </div>

        <!-- =========================================================
             HOJA 3: SÁBANA COMPLETA DE SIMPATIZANTES
             ========================================================= -->
        <div v-else class="overflow-x-auto flex-1">
          <div v-if="loadingSimpatizantes" class="py-20 text-center text-slate-500 text-sm">
            Cargando sábana de simpatizantes de Caldas…
          </div>
          <table v-else class="w-full border-collapse text-xs">
            <thead class="sticky top-0 z-20 bg-slate-800 text-white uppercase tracking-wider font-extrabold text-[11px]">
              <tr>
                <th class="border-r border-slate-700 px-2.5 py-3 text-center w-12 bg-slate-900">#</th>
                <th class="border-r border-slate-700 px-3 py-3 text-left">Cédula</th>
                <th class="border-r border-slate-700 px-3 py-3 text-left">Nombres</th>
                <th class="border-r border-slate-700 px-3 py-3 text-left">Apellidos</th>
                <th class="border-r border-slate-700 px-3 py-3 text-left">Teléfono</th>
                <th class="border-r border-slate-700 px-3 py-3 text-left">Correo Electrónico</th>
                <th class="border-r border-slate-700 px-3 py-3 text-left">Municipio</th>
                <th class="border-r border-slate-700 px-3.5 py-3 text-left min-w-[220px]">Puesto de Votación</th>
                <th class="border-r border-slate-700 px-3 py-3 text-left">Comuna / Zona</th>
                <th class="border-r border-slate-700 px-2.5 py-3 text-center">Mesa</th>
                <th class="border-r border-slate-700 px-3 py-3 text-center">Estado</th>
                <th class="border-r border-slate-700 px-3 py-3 text-center">Día D (Voto)</th>
                <th class="px-3 py-3 text-center">Ficha</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
              <tr
                v-for="(s, idx) in simpatizantesFiltradosTabla"
                :key="s.id"
                class="hover:bg-blue-50/70 transition-colors"
                :class="idx % 2 === 1 ? 'bg-slate-50/60' : 'bg-white'"
              >
                <td class="border-r border-slate-200 px-2.5 py-2.5 text-center font-mono text-[11px] bg-slate-100/70 text-slate-500">
                  {{ idx + 1 }}
                </td>
                <td class="border-r border-slate-200 px-3 py-2.5 font-mono font-bold text-slate-800 whitespace-nowrap">
                  {{ s.cedula || '—' }}
                </td>
                <td class="border-r border-slate-200 px-3 py-2.5 font-semibold text-slate-900">
                  {{ s.nombres }}
                </td>
                <td class="border-r border-slate-200 px-3 py-2.5 font-semibold text-slate-900">
                  {{ s.apellidos }}
                </td>
                <td class="border-r border-slate-200 px-3 py-2.5 font-mono text-slate-700 whitespace-nowrap">
                  {{ s.telefono || '—' }}
                </td>
                <td class="border-r border-slate-200 px-3 py-2.5 text-slate-600">
                  {{ s.correo || '—' }}
                </td>
                <td class="border-r border-slate-200 px-3 py-2.5 font-bold text-slate-800 whitespace-nowrap">
                  {{ s.territorio?.nombre || '—' }}
                </td>
                <td class="border-r border-slate-200 px-3.5 py-2.5 font-semibold text-slate-800">
                  {{ s.puesto?.nombre || 'Sin puesto' }}
                </td>
                <td class="border-r border-slate-200 px-3 py-2.5 text-slate-600">
                  {{ s.puesto?.comuna || '—' }}
                </td>
                <td class="border-r border-slate-200 px-2.5 py-2.5 text-center font-mono font-bold text-blue-700">
                  {{ s.mesa ?? '—' }}
                </td>
                <td class="border-r border-slate-200 px-3 py-2.5 text-center">
                  <span
                    class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                    :class="s.estado === 'validado' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'"
                  >
                    {{ s.estado }}
                  </span>
                </td>
                <td class="border-r border-slate-200 px-3 py-2.5 text-center">
                  <button
                    type="button"
                    class="px-2.5 py-1 rounded-full text-[10px] font-bold border transition cursor-pointer"
                    :class="s.ha_votado
                      ? 'bg-emerald-600 text-white border-emerald-600'
                      : 'bg-white text-slate-600 border-slate-300 hover:bg-blue-50'"
                    @click="alternarVotoSimp(s)"
                  >
                    {{ s.ha_votado ? '✓ Votó' : '⚪ Marcar' }}
                  </button>
                </td>
                <td class="px-3 py-2.5 text-center">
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

          <!-- Paginación servidor para escalar a 100.000+ simpatizantes -->
          <div
            v-if="paginacionSimp && paginacionSimp.last_page > 1"
            class="flex items-center justify-between px-4 py-3 bg-slate-50 border-t border-slate-200 text-xs"
          >
            <span class="text-slate-600 font-medium">
              Página <strong>{{ paginacionSimp.current_page }}</strong> de <strong>{{ paginacionSimp.last_page }}</strong>
              · Total en BD: <strong>{{ (paginacionSimp.total || 0).toLocaleString('es-CO') }}</strong> simpatizantes
            </span>
            <div class="flex items-center gap-2">
              <button
                type="button"
                class="px-3 py-1.5 rounded-lg bg-white border border-slate-300 font-bold text-slate-700 hover:bg-slate-100 disabled:opacity-40 cursor-pointer"
                :disabled="paginacionSimp.current_page <= 1 || loadingSimpatizantes"
                @click="cargarSabanaSimpatizantes(paginacionSimp.current_page - 1)"
              >
                ← Anterior
              </button>
              <button
                type="button"
                class="px-3 py-1.5 rounded-lg bg-white border border-slate-300 font-bold text-slate-700 hover:bg-slate-100 disabled:opacity-40 cursor-pointer"
                :disabled="paginacionSimp.current_page >= paginacionSimp.last_page || loadingSimpatizantes"
                @click="cargarSabanaSimpatizantes(paginacionSimp.current_page + 1)"
              >
                Siguiente →
              </button>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useMapaStore } from '@/stores/mapa'
import { SUBREGIONES_CALDAS, MUNICIPIOS_CALDAS, getSubregionDeMunicipio } from '@/constants/caldas'
import api from '@/services/api'

const router = useRouter()
const mapa   = useMapaStore()

const hojaActiva              = ref('puestos') // 'puestos' | 'resumen' | 'simpatizantes'
const mostrarColumnasTecnicas = ref(false)
const filtroSubregion         = ref('')
const filtroMunicipio         = ref('')
const filtroComuna         = ref('')
const filtroEstadoSimp     = ref('')
const busquedaTexto        = ref('')
const ordenColumna         = ref('id')
const ordenDireccion       = ref('asc')
const editandoMetaPuestoId = ref(null)
const metaPuestoValor      = ref(0)
const guardandoMetaPuesto  = ref(false)

function iniciarEdicionMetaPuesto(p) {
  editandoMetaPuestoId.value = p.id
  metaPuestoValor.value = Number(p.meta_votos ?? Math.max(15, (p.total_mesas || 1) * 10))
}

async function guardarMetaPuestoInline(puestoId) {
  if (!metaPuestoValor.value || metaPuestoValor.value < 1) return
  guardandoMetaPuesto.value = true
  try {
    await mapa.actualizarMetaPuesto(puestoId, metaPuestoValor.value)
    editandoMetaPuestoId.value = null
  } catch (e) {
    console.error('Error guardando meta del puesto:', e)
  } finally {
    guardandoMetaPuesto.value = false
  }
}

const listaSimpatizantes   = ref([])
const loadingSimpatizantes = ref(false)
const paginacionSimp       = ref(null)

const MUNICIPIOS_META = MUNICIPIOS_CALDAS

function norm(s) {
  return String(s || '')
    .toUpperCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .trim()
}

const subregionesSlicer = computed(() => {
  return SUBREGIONES_CALDAS.map(sub => {
    const count = mapa.puestos.filter(p => (p.subregion || getSubregionDeMunicipio(p.municipio)) === sub.key).length
    return { ...sub, count }
  })
})

const municipiosSlicer = computed(() => {
  return MUNICIPIOS_META
    .filter(m => !filtroSubregion.value || m.subregion === filtroSubregion.value)
    .map(m => {
      const count = mapa.puestos.filter(p => norm(p.municipio) === m.key).length
      return { ...m, count }
    })
})

function seleccionarSubregionSlicer(key) {
  filtroSubregion.value = filtroSubregion.value === key ? '' : key
  filtroMunicipio.value = ''
  filtroComuna.value = ''
}

function seleccionarMunicipioSlicer(key) {
  filtroMunicipio.value = filtroMunicipio.value === key ? '' : key
  filtroComuna.value = ''
}

function limpiarFiltrosTabla() {
  filtroSubregion.value  = ''
  filtroMunicipio.value  = ''
  filtroComuna.value     = ''
  filtroEstadoSimp.value = ''
  busquedaTexto.value    = ''
}

const comunasUnicas = computed(() => {
  const set = new Set()
  mapa.puestos.forEach(p => {
    const subOk = !filtroSubregion.value || (p.subregion || getSubregionDeMunicipio(p.municipio)) === filtroSubregion.value
    const munOk = !filtroMunicipio.value || norm(p.municipio) === filtroMunicipio.value
    if (subOk && munOk && p.comuna) {
      set.add(p.comuna)
    }
  })
  return Array.from(set).sort()
})

const puestosFiltradosTabla = computed(() => {
  let rows = [...mapa.puestos]

  if (filtroSubregion.value) {
    rows = rows.filter(p => (p.subregion || getSubregionDeMunicipio(p.municipio)) === filtroSubregion.value)
  }

  if (filtroMunicipio.value) {
    rows = rows.filter(p => norm(p.municipio) === filtroMunicipio.value)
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

const totalesPuestos = computed(() => {
  return puestosFiltradosTabla.value.reduce((acc, p) => {
    const metaP = Number(p.meta_votos ?? Math.max(15, (p.total_mesas || 1) * 10))
    acc.mujeres       += Number(p.mujeres ?? 0)
    acc.hombres       += Number(p.hombres ?? 0)
    acc.censo         += Number(p.censo_total ?? 0)
    acc.mesas         += Number(p.total_mesas ?? 0)
    acc.simpatizantes += Number(p.conteo ?? 0)
    acc.validados     += Number(p.validados_count ?? p.conteo ?? 0)
    acc.votaron       += Number(p.votaron_count ?? 0)
    acc.meta          += metaP
    return acc
  }, { mujeres: 0, hombres: 0, censo: 0, mesas: 0, simpatizantes: 0, validados: 0, votaron: 0, meta: 0 })
})

const pctMujeres = computed(() => {
  if (!totalesPuestos.value.censo) return 0
  return Math.round((totalesPuestos.value.mujeres / totalesPuestos.value.censo) * 100)
})

const pctHombres = computed(() => {
  if (!totalesPuestos.value.censo) return 0
  return 100 - pctMujeres.value
})

/* ── Hoja 2: Consolidado por Municipio y Comuna ── */
const resumenPorComuna = computed(() => {
  const map = {}
  puestosFiltradosTabla.value.forEach(p => {
    const muni = p.municipio || 'MANIZALES'
    const com  = p.comuna || 'ZONA ESPECIAL / CABECERA'
    const key  = `${muni}__${com}`
    if (!map[key]) {
      map[key] = {
        key,
        municipio: muni,
        comuna: com,
        puestos: 0,
        mujeres: 0,
        hombres: 0,
        censo: 0,
        mesas: 0,
        simpatizantes: 0,
      }
    }
    map[key].puestos       += 1
    map[key].mujeres       += Number(p.mujeres ?? 0)
    map[key].hombres       += Number(p.hombres ?? 0)
    map[key].censo         += Number(p.censo_total ?? 0)
    map[key].mesas         += Number(p.total_mesas ?? 0)
    map[key].simpatizantes += Number(p.conteo ?? 0)
  })

  return Object.values(map).map(g => ({
    ...g,
    pctMujeres: g.censo ? Math.round((g.mujeres / g.censo) * 100) : 50,
  })).sort((a, b) => a.municipio.localeCompare(b.municipio) || a.comuna.localeCompare(b.comuna, 'es', { numeric: true }))
})

function filtrarGrupoComuna(grupo) {
  filtroMunicipio.value = norm(grupo.municipio)
  filtroComuna.value    = grupo.comuna
  hojaActiva.value      = 'puestos'
}

/* ── Hoja 3: Sábana de Simpatizantes ── */
async function cambiarAHojaSimpatizantes() {
  hojaActiva.value = 'simpatizantes'
  if (listaSimpatizantes.value.length === 0) {
    await cargarSabanaSimpatizantes()
  }
}

async function cargarSabanaSimpatizantes(page = 1) {
  loadingSimpatizantes.value = true
  try {
    const { data } = await api.get('/simpatizantes', {
      params: { page, por_pagina: 100 }
    })
    listaSimpatizantes.value = data.data ?? []
    paginacionSimp.value = data.pagination ?? data.meta ?? null
  } catch (e) {
    console.error('Error cargando sábana de simpatizantes', e)
  } finally {
    loadingSimpatizantes.value = false
  }
}

const simpatizantesFiltradosTabla = computed(() => {
  let rows = [...listaSimpatizantes.value]

  if (filtroMunicipio.value) {
    rows = rows.filter(s => norm(s.territorio?.nombre) === filtroMunicipio.value)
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

function desglosarCodigo(codigo) {
  const parts = String(codigo || '').split('-')
  if (parts.length === 4) {
    return { dd: parts[0], mm: parts[1], zz: parts[2], pp: parts[3] }
  }
  return { dd: '09', mm: '001', zz: '01', pp: codigo || '01' }
}

function irAPuestoEnMapa(p) {
  router.push({ name: 'mapa', query: { puesto_id: p.id } })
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
  } else if (hojaActiva.value === 'resumen') {
    filename = `Consolidado_Comunas_Centro_Sur_${new Date().toISOString().slice(0, 10)}.csv`
    headers = [
      'MUNICIPIO', 'COMUNA / CORREGIMIENTO', 'PUESTOS',
      'MUJERES', 'HOMBRES', 'TOTAL CENSO', 'MESAS', 'SIMPATIZANTES'
    ]
    rows = resumenPorComuna.value.map(g => [
      g.municipio,
      g.comuna,
      g.puestos,
      g.mujeres,
      g.hombres,
      g.censo,
      g.mesas,
      g.simpatizantes,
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

onMounted(async () => {
  await mapa.cargarPuestos(null)
  cargarSabanaSimpatizantes()
})
</script>

