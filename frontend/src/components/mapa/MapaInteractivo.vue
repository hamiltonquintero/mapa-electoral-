<template>
  <div ref="wrapperRoot" class="w-full h-full flex select-none overflow-hidden bg-slate-50" :class="{ 'dark-map': capaBase === 'oscuro' }">

    <!-- ── Panel Táctico Lateral Derecho (Docked al lado derecho del mapa) ── -->
    <aside
      v-if="tarjetaResumenAbierta"
      class="w-[320px] max-w-[85vw] flex-shrink-0 bg-white border-l border-slate-200/90 p-4 overflow-y-auto flex flex-col gap-3.5 z-10 order-2"
    >
        <!-- Encabezado del Territorio -->
        <div class="flex items-start justify-between gap-2 border-b border-gray-100 pb-2.5">
          <div class="flex flex-col min-w-0">
            <div class="flex items-center gap-1.5 mb-0.5">
              <span
                class="w-2.5 h-2.5 rounded-full flex-shrink-0 shadow-xs"
                :style="{ backgroundColor: subregionActual.color }"
              />
              <span class="text-[10px] font-black uppercase tracking-wider text-gray-500 truncate">
                {{ subregionActual.nombre }}
              </span>
              <span class="text-gray-300 text-xs">•</span>
              <span class="text-[10px] font-semibold text-gray-400">
                {{ esDepartamento ? 'Departamento' : 'Municipio' }}
              </span>
            </div>
            <h3 class="text-lg font-black text-gray-900 leading-tight truncate">
              {{ esDepartamento ? (subregionFiltro || 'Caldas (27 Municipios)') : territorioActual?.nombre }}
            </h3>
          </div>

          <!-- Botón Minimizar -->
          <button
            class="w-6 h-6 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-500 hover:text-gray-800 flex items-center justify-center text-xs font-bold transition flex-shrink-0 cursor-pointer"
            @click="tarjetaResumenAbierta = false"
            title="Minimizar cuadrito"
          >
            ✕
          </button>
        </div>

        <!-- ── LAS 3 MÉTRICAS PRINCIPALES EN TARJETAS DESTACADAS ── -->
        <div class="flex flex-col gap-2">
          <!-- 1. TOTAL SIMPATIZANTES REGISTRADOS (Hero Card) -->
          <div class="bg-gradient-to-br from-blue-50/90 via-indigo-50/70 to-blue-50/50 border border-blue-200/90 rounded-xl p-3 flex items-center justify-between shadow-2xs">
            <div>
              <p class="text-[10px] font-bold text-blue-600 uppercase tracking-wider">Simpatizantes Registrados</p>
              <p class="text-2xl font-black text-blue-900 tracking-tight leading-none mt-1">
                {{ (simpatizantesCount || 0).toLocaleString('es-CO') }}
              </p>
              <p class="text-[10px] text-blue-500 font-medium mt-1 flex items-center gap-1">
                <span>✓ Base electoral verificada</span>
              </p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-blue-600/10 text-blue-600 flex items-center justify-center text-xl flex-shrink-0">
              👥
            </div>
          </div>

          <!-- 2 & 3. PUESTOS DE VOTACIÓN Y MESAS HABILITADAS (Grid 2 columnas) -->
          <div class="grid grid-cols-2 gap-2">
            <!-- Puestos de Votación -->
            <div class="bg-slate-50/90 border border-slate-200/90 rounded-xl p-2.5 flex flex-col shadow-2xs">
              <div class="flex items-center justify-between text-gray-500 mb-1">
                <span class="text-[10px] font-bold uppercase tracking-wider">Puestos</span>
                <span class="text-xs">📍</span>
              </div>
              <p class="text-xl font-black text-gray-900 leading-none">
                {{ puestosCountDisplay }}
              </p>
              <span class="text-[10px] text-gray-400 font-medium mt-1 truncate">
                {{ !esDepartamento && comunaFiltro ? `${puestosVisiblesCount} filtrados` : 'Geolocalizados' }}
              </span>
            </div>

            <!-- Mesas de Votación -->
            <div class="bg-slate-50/90 border border-slate-200/90 rounded-xl p-2.5 flex flex-col shadow-2xs">
              <div class="flex items-center justify-between text-gray-500 mb-1">
                <span class="text-[10px] font-bold uppercase tracking-wider">Mesas</span>
                <span class="text-xs">🗳️</span>
              </div>
              <p class="text-xl font-black text-gray-900 leading-none">
                {{ (mesasDisplay || 0).toLocaleString('es-CO') }}
              </p>
              <span class="text-[10px] text-gray-400 font-medium mt-1">Habilitadas</span>
            </div>
          </div>
        </div>

        <!-- Población Electoral Oficial (Censo, Mujeres, Hombres) y Meta -->
        <div class="bg-gray-50/90 rounded-xl p-2.5 border border-gray-100 space-y-2">
          <div class="flex items-center justify-between text-xs text-gray-700">
            <span class="text-[11px] text-gray-500 font-bold uppercase tracking-tight">📋 Población Electoral:</span>
            <span class="font-black text-gray-900">{{ (censoDisplay).toLocaleString('es-CO') }}</span>
          </div>

          <!-- Desglose Mujeres y Hombres -->
          <div class="grid grid-cols-2 gap-1.5 text-[11px]">
            <div class="bg-pink-50/80 border border-pink-200/70 rounded-lg px-2.5 py-1.5 flex flex-col">
              <span class="text-pink-700 font-bold whitespace-nowrap">👩 Mujeres</span>
              <span class="font-black text-pink-900 text-xs font-mono mt-0.5">{{ mujeresDisplay.toLocaleString('es-CO') }}</span>
            </div>
            <div class="bg-blue-50/80 border border-blue-200/70 rounded-lg px-2.5 py-1.5 flex flex-col">
              <span class="text-blue-700 font-bold whitespace-nowrap">👨 Hombres</span>
              <span class="font-black text-blue-900 text-xs font-mono mt-0.5">{{ hombresDisplay.toLocaleString('es-CO') }}</span>
            </div>
          </div>

          <!-- Barra de proporción Mujeres vs Hombres -->
          <div class="w-full h-1.5 bg-blue-500 rounded-full overflow-hidden flex" :title="`Mujeres: ${pctMujeres}% | Hombres: ${100 - pctMujeres}%`">
            <div class="h-full bg-pink-500 transition-all duration-500" :style="{ width: pctMujeres + '%' }" />
          </div>

          <!-- Meta Operativa -->
          <div class="pt-1 border-t border-gray-200/70 space-y-1">
            <div class="flex items-center justify-between gap-1 text-xs">
              <span class="text-[11px] text-gray-500 font-medium">🎯 Meta Simpatizantes:</span>
              <div v-if="!editandoMetaTerritorio" class="flex items-center gap-1">
                <span class="font-bold text-blue-700">
                  {{ (simpatizantesCount || 0).toLocaleString('es-CO') }} / {{ metaTerritorio.toLocaleString('es-CO') }} ({{ pctMetaTerritorio }}%)
                </span>
                <button
                  v-if="!esDepartamento && territorioActual?.id"
                  type="button"
                  title="Editar meta de este municipio"
                  class="w-5 h-5 rounded hover:bg-blue-100 text-blue-600 flex items-center justify-center text-[11px] transition cursor-pointer"
                  @click="iniciarEdicionMetaTerritorio"
                >✏️</button>
              </div>
              <form v-else class="flex items-center gap-1" @submit.prevent="guardarMetaTerritorio">
                <input
                  v-model.number="metaEditValor"
                  type="number"
                  min="1"
                  max="500000"
                  class="w-20 px-1.5 py-0.5 text-xs font-mono font-bold text-right border border-blue-400 rounded bg-white focus:outline-none focus:ring-1 focus:ring-blue-500"
                  autofocus
                />
                <button
                  type="submit"
                  :disabled="guardandoMetaTerritorio"
                  class="px-1.5 py-0.5 text-[10px] font-bold bg-blue-600 text-white rounded hover:bg-blue-700 disabled:opacity-50 cursor-pointer"
                >✓</button>
                <button
                  type="button"
                  class="px-1.5 py-0.5 text-[10px] font-bold bg-gray-200 text-gray-700 rounded hover:bg-gray-300 cursor-pointer"
                  @click="editandoMetaTerritorio = false"
                >✕</button>
              </form>
            </div>
            <div class="w-full h-1.5 bg-gray-200 rounded-full overflow-hidden">
              <div
                class="h-full rounded-full transition-all duration-500"
                :class="pctMetaTerritorio >= 75 ? 'bg-emerald-500' : pctMetaTerritorio >= 35 ? 'bg-blue-600' : 'bg-amber-500'"
                :style="{ width: Math.min(100, Math.max(pctMetaTerritorio, 4)) + '%' }"
              />
            </div>
          </div>
        </div>

        <!-- ── Barra de Filtros Rápidos Cruzados (Cross-Filtering en Vivo) ── -->
        <div class="border-t border-gray-100 pt-2 space-y-1.5">
          <div class="flex items-center justify-between text-[10px]">
            <span class="font-extrabold uppercase tracking-wider text-gray-500 flex items-center gap-1.5">
              <span>⚡ Filtro en Vivo</span>
              <span v-if="loading" class="inline-block w-3 h-3 border-2 border-blue-600 border-t-transparent rounded-full animate-spin" title="Actualizando datos..." />
            </span>
            <button
              v-if="tieneFiltrosActivos"
              type="button"
              class="text-rose-600 hover:text-rose-800 font-bold cursor-pointer"
              @click="$emit('limpiar-filtros')"
            >
              ✕ Limpiar filtros
            </button>
          </div>

          <!-- Pills de Estado y Día D -->
          <div class="flex flex-wrap gap-1">
            <button
              type="button"
              class="px-2 py-0.5 rounded-full text-[10px] font-bold border transition cursor-pointer"
              :class="!filtros.estado && !filtros.ha_votado && !filtros.cobertura_puestos
                ? 'bg-slate-800 text-white border-slate-800'
                : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50'"
              @click="$emit('limpiar-filtros')"
            >
              Todos
            </button>
            <button
              type="button"
              class="px-2 py-0.5 rounded-full text-[10px] font-bold border transition cursor-pointer"
              :class="filtros.estado === 'validado'
                ? 'bg-emerald-600 text-white border-emerald-600 shadow-2xs'
                : 'bg-white text-gray-700 border-gray-200 hover:bg-emerald-50'"
              @click="toggleFiltroMapa('estado', 'validado')"
            >
              ✓ Validados
            </button>
            <button
              type="button"
              class="px-2 py-0.5 rounded-full text-[10px] font-bold border transition cursor-pointer"
              :class="filtros.estado === 'borrador'
                ? 'bg-amber-500 text-white border-amber-500 shadow-2xs'
                : 'bg-white text-gray-700 border-gray-200 hover:bg-amber-50'"
              @click="toggleFiltroMapa('estado', 'borrador')"
            >
              ⏳ Borradores
            </button>
            <button
              type="button"
              class="px-2 py-0.5 rounded-full text-[10px] font-bold border transition cursor-pointer"
              :class="filtros.ha_votado === 'votaron'
                ? 'bg-purple-600 text-white border-purple-600 shadow-2xs'
                : 'bg-white text-gray-700 border-gray-200 hover:bg-purple-50'"
              @click="toggleFiltroMapa('ha_votado', 'votaron')"
            >
              🗳️ Votaron
            </button>
            <button
              v-if="!esDepartamento"
              type="button"
              class="px-2 py-0.5 rounded-full text-[10px] font-bold border transition cursor-pointer"
              :class="filtros.cobertura_puestos === 'sin_votantes'
                ? 'bg-rose-600 text-white border-rose-600 shadow-2xs'
                : 'bg-white text-gray-700 border-gray-200 hover:bg-rose-50'"
              @click="toggleFiltroMapa('cobertura_puestos', 'sin_votantes')"
            >
              ⚠️ En Cero
            </button>
          </div>

          <!-- Buscador rápido de puesto cuando se está en un municipio -->
          <div v-if="!esDepartamento" class="pt-0.5">
            <input
              :value="filtros.busqueda_puesto"
              type="search"
              placeholder="🔍 Buscar puesto o dirección..."
              class="w-full text-[11px] border border-gray-200 rounded-lg px-2.5 py-1 bg-gray-50/80 focus:bg-white outline-none focus:border-blue-500 transition"
              @input="$emit('update-filtros', { busqueda_puesto: $event.target.value })"
            />
          </div>
        </div>

        <!-- Botones de Acción Directa del Territorio -->
        <div v-if="!esDepartamento && territorioActual" class="grid grid-cols-2 gap-1.5">
          <button
            class="bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-[11px] py-1.5 px-2.5 rounded-lg border border-blue-200/80 transition flex items-center justify-center gap-1 cursor-pointer"
            @click="$emit('ver-simpatizantes-territorio', territorioActual)"
          >
            <span>👥</span>
            <span>Ver Listado</span>
          </button>
          <button
            class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] py-1.5 px-2.5 rounded-lg shadow-2xs transition flex items-center justify-center gap-1 cursor-pointer"
            @click="$emit('nuevo-simpatizante', { territorio_id: territorioActual.id, territorio_nombre: territorioActual.nombre })"
          >
            <span>➕</span>
            <span>Registrar Aquí</span>
          </button>
        </div>

        <!-- ── Desglose de Corregimientos y Zonas (Si el municipio tiene) ── -->
        <div v-if="!esDepartamento && zonasMunicipio.length" class="border-t border-gray-100 pt-2 flex flex-col gap-1.5">
          <div class="flex items-center justify-between text-xs">
            <span class="text-[11px] font-black text-gray-700">Corregimientos y Zonas ({{ zonasMunicipio.length }})</span>
            <button
              v-if="comunaFiltro"
              @click="salirDeComuna"
              class="text-[10px] text-blue-600 hover:text-blue-800 font-bold cursor-pointer"
            >
              ✕ Ver Todos
            </button>
          </div>

          <div class="max-h-44 overflow-y-auto scrollbar-none flex flex-col gap-1 pr-0.5">
            <!-- Botón Ver Todos -->
            <button
              @click="verTodosPuestos"
              class="w-full text-left px-2.5 py-1.5 rounded-lg text-xs font-bold transition flex items-center justify-between cursor-pointer"
              :class="mostrarTodosPuestos && !comunaFiltro ? 'bg-blue-600 text-white shadow-2xs' : 'hover:bg-gray-100 text-gray-700 bg-gray-50/80 border border-gray-200/50'"
            >
              <span class="flex items-center gap-1.5">
                <span>🌐</span>
                <span>Todos los Puestos</span>
              </span>
              <span
                class="text-[10px] font-black px-1.5 py-0.2 rounded-full"
                :class="mostrarTodosPuestos && !comunaFiltro ? 'bg-white/25 text-white' : 'bg-gray-200 text-gray-700'"
              >
                {{ puestos.length }}
              </span>
            </button>

            <!-- Lista de Corregimientos / Zonas -->
            <button
              v-for="zona in zonasMunicipio"
              :key="zona.id"
              @click="seleccionarZona(zona)"
              class="w-full text-left px-2.5 py-1.5 rounded-lg text-xs transition flex items-center justify-between cursor-pointer"
              :class="comunaFiltro === zona.nombreRaw ? 'bg-blue-600 text-white font-bold shadow-2xs' : 'hover:bg-blue-50/80 text-gray-700 bg-gray-50/60 border border-gray-200/60'"
            >
              <span class="truncate flex items-center gap-1.5 mr-2">
                <span
                  class="w-2 h-2 rounded-full flex-shrink-0"
                  :class="zona.simpatizantes >= 30 ? 'bg-emerald-500' : zona.simpatizantes >= 10 ? 'bg-amber-500' : 'bg-rose-500'"
                />
                <span class="truncate">{{ zona.nombre }}</span>
              </span>
              <div class="flex items-center gap-1 flex-shrink-0">
                <span
                  class="text-[10px] px-1 py-0.2 rounded font-medium"
                  :class="comunaFiltro === zona.nombreRaw ? 'text-blue-100' : 'text-gray-400'"
                >
                  {{ zona.puestos.length }} p.
                </span>
                <span
                  class="text-[10px] font-black px-1.5 py-0.2 rounded-full"
                  :class="comunaFiltro === zona.nombreRaw ? 'bg-white/25 text-white' : 'bg-blue-100 text-blue-800'"
                >
                  {{ zona.simpatizantes }}
                </span>
              </div>
            </button>
          </div>
        </div>

        <!-- Si está a nivel departamento, tip amigable + acceso a Power BI -->
        <div v-else-if="esDepartamento" class="space-y-2.5 pt-2">
          <div class="text-xs text-slate-500 text-center py-2.5 px-3 bg-slate-50 rounded-xl border border-dashed border-slate-200">
            Haz clic en cualquier municipio en el mapa para explorar sus puestos y comunas.
          </div>
          <button
            type="button"
            class="w-full bg-slate-900 hover:bg-slate-800 text-emerald-400 font-bold text-xs py-2.5 px-3.5 rounded-xl transition flex items-center justify-center gap-2 shadow-xs cursor-pointer"
            @click="$router.push('/power-bi')"
          >
            <span>📊</span>
            <span>Ver Base de Datos Power BI / Excel →</span>
          </button>
        </div>
    </aside>

    <!-- ── Contenedor del Lienzo del Mapa (100% de la altura, sin franjas blancas arriba) ── -->
    <div class="flex-1 relative h-full overflow-hidden order-1">
      <div
        ref="mapContainer"
        class="w-full h-full transition-colors duration-500"
        :class="capaBase === 'vectorial' ? 'bg-gradient-to-br from-slate-100 via-gray-100 to-slate-200' : ''"
      />

      <!-- ── HUD Flotante compacto sobre el mapa (sin recortes ni desbordes) ── -->
      <div class="absolute top-3 left-3 right-3 z-[997] flex flex-wrap items-center justify-between gap-2 pointer-events-none">
        <!-- Izquierda: Botón Zonas -->
        <div class="flex items-center gap-1.5 pointer-events-auto flex-shrink-0">
          <button
            type="button"
            class="bg-white/95 hover:bg-white text-slate-800 text-xs font-bold py-1.5 px-3 rounded-full shadow-lg border border-slate-200/90 flex items-center gap-1.5 transition backdrop-blur-md cursor-pointer whitespace-nowrap"
            @click="$emit('toggle-panel')"
          >
            <span>{{ panelOpen ? '✕' : '☰' }}</span>
            <span>Zonas</span>
            <span v-if="!panelOpen && puestos.length" class="bg-blue-600 text-white text-[10px] font-bold px-1.5 py-0.2 rounded-full">
              {{ puestos.length }}
            </span>
          </button>

          <button
            v-if="!esDepartamento || subregionFiltro"
            type="button"
            class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-3 py-1.5 rounded-full shadow-lg transition flex items-center gap-1 cursor-pointer whitespace-nowrap"
            @click="volverADepartamento"
          >
            <span>←</span>
            <span>Todo Caldas</span>
          </button>
        </div>

        <!-- Centro: Barra compacta de las 6 Subregiones de Caldas (27 Municipios) -->
        <div class="hidden lg:flex items-center gap-0.5 bg-white/95 backdrop-blur-md p-1 rounded-full shadow-lg border border-slate-200/90 pointer-events-auto whitespace-nowrap max-w-full overflow-x-auto scrollbar-none min-w-0">
          <button
            type="button"
            class="px-2.5 py-1 rounded-full text-[11px] font-bold transition flex items-center gap-1 cursor-pointer"
            :class="esDepartamento && !subregionFiltro ? 'bg-blue-600 text-white' : 'text-slate-700 hover:bg-slate-100'"
            @click="volverADepartamento"
          >
            <span>🌐</span>
            <span>Caldas (27)</span>
          </button>

          <div class="w-px h-3.5 bg-slate-200 mx-0.5" />

          <button
            v-for="sub in SUBREGIONES_CALDAS"
            :key="sub.key"
            type="button"
            class="px-2 py-1 rounded-full text-[11px] font-semibold transition flex items-center gap-1 cursor-pointer"
            :class="subregionFiltro === sub.key
              ? 'bg-slate-900 text-white font-bold'
              : 'text-slate-700 hover:bg-slate-100'"
            @click="seleccionarSubregionRapida(sub.key)"
          >
            <span class="w-2 h-2 rounded-full flex-shrink-0" :style="{ backgroundColor: sub.color }" />
            <span>{{ sub.label }}</span>
          </button>
        </div>

        <!-- Derecha: Botones compactos de Modo, Pines y Panel -->
        <div class="flex items-center gap-1.5 pointer-events-auto whitespace-nowrap">
          <div class="relative">
            <button
              type="button"
              class="bg-white/95 hover:bg-white text-slate-800 text-xs font-bold px-2.5 py-1.5 rounded-full shadow-lg border border-slate-200/90 flex items-center gap-1 transition backdrop-blur-md cursor-pointer"
              @click="menuModosAbierto = !menuModosAbierto"
            >
              <span>{{ modoColorConfig.icono }}</span>
              <span class="hidden sm:inline">{{ modoColorConfig.label }}</span>
              <span class="text-[9px] text-slate-400">▼</span>
            </button>

            <div
              v-show="menuModosAbierto"
              class="absolute right-0 mt-1.5 w-48 bg-white rounded-2xl shadow-2xl border border-slate-200 py-1.5 z-[1000] text-xs font-medium divide-y divide-slate-100"
            >
              <button
                class="w-full px-3 py-2 text-left flex items-center gap-2 hover:bg-blue-50 hover:text-blue-700 transition cursor-pointer"
                :class="{ 'text-blue-600 font-bold bg-blue-50/50': modoColor === 'subregiones' }"
                @click="cambiarModoColor('subregiones')"
              >
                <span>🗺️</span>
                <span>6 Subregiones</span>
              </button>
              <button
                class="w-full px-3 py-2 text-left flex items-center gap-2 hover:bg-blue-50 hover:text-blue-700 transition cursor-pointer"
                :class="{ 'text-blue-600 font-bold bg-blue-50/50': modoColor === 'municipios' }"
                @click="cambiarModoColor('municipios')"
              >
                <span>🎨</span>
                <span>27 Municipios</span>
              </button>
              <button
                class="w-full px-3 py-2 text-left flex items-center gap-2 hover:bg-amber-50 hover:text-amber-700 transition cursor-pointer"
                :class="{ 'text-amber-600 font-bold bg-amber-50/50': modoColor === 'oportunidad' }"
                @click="cambiarModoColor('oportunidad')"
              >
                <span>⭐</span>
                <span>Zonas de Oro</span>
              </button>
              <button
                class="w-full px-3 py-2 text-left flex items-center gap-2 hover:bg-purple-50 hover:text-purple-700 transition cursor-pointer"
                :class="{ 'text-purple-600 font-bold bg-purple-50/50': modoColor === 'simpatizantes' }"
                @click="cambiarModoColor('simpatizantes')"
              >
                <span>📊</span>
                <span>Densidad Simpatizantes</span>
              </button>
            </div>
          </div>

          <button
            v-if="esDepartamento"
            type="button"
            class="px-2.5 py-1.5 rounded-full text-xs font-bold shadow-lg border transition backdrop-blur-md cursor-pointer"
            :class="mostrarPinesSubregion ? 'bg-blue-600 text-white border-blue-600' : 'bg-white/95 hover:bg-white text-slate-800 border-slate-200/90'"
            @click="togglePinesSubregion"
          >
            📍 Pines
          </button>
          <button
            v-else
            type="button"
            class="px-2.5 py-1.5 rounded-full text-xs font-bold shadow-lg border transition backdrop-blur-md cursor-pointer"
            :class="modoPines === 'semaforo' ? 'bg-amber-50 text-amber-900 border-amber-300' : 'bg-white/95 hover:bg-white text-slate-800 border-slate-200/90'"
            @click="alternarModoPines"
          >
            {{ modoPines === 'semaforo' ? '🚦 Semáforo' : '📍 Pines' }}
          </button>

          <button
            type="button"
            class="px-2.5 py-1.5 rounded-full text-xs font-bold shadow-lg border transition backdrop-blur-md cursor-pointer"
            :class="tarjetaResumenAbierta ? 'bg-slate-900 text-white border-slate-900' : 'bg-white/95 hover:bg-white text-slate-800 border-slate-200/90'"
            @click="togglePanelResumen"
            title="Mostrar / ocultar panel derecho"
          >
            📊 {{ tarjetaResumenAbierta ? 'Ocultar' : 'Métricas' }}
          </button>
        </div>
      </div>

    <!-- ── Banner de Alerta Activa: Auto-Tour o GPS ── -->
    <div
      v-if="autoTourActivo || gpsActivo"
      class="absolute top-16 left-1/2 -translate-x-1/2 z-[998] pointer-events-auto animate-bounce-short"
    >
      <div
        v-if="autoTourActivo"
        class="bg-blue-900/90 text-white backdrop-blur-md px-4 py-1.5 rounded-full shadow-xl border border-blue-400/30 flex items-center gap-2.5 text-xs font-bold"
      >
        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping" />
        <span>🔄 Auto-Tour Activo: Explorando Centro Sur</span>
        <button
          class="bg-white/20 hover:bg-white/30 text-white px-2 py-0.5 rounded-full text-[10px] ml-1 transition"
          @click="detenerAutoTour"
        >
          ✕ Detener
        </button>
      </div>

      <div
        v-else-if="gpsActivo"
        class="bg-gray-900/90 text-white backdrop-blur-md px-4 py-1.5 rounded-full shadow-xl border border-blue-500/30 flex items-center gap-2.5 text-xs font-bold"
      >
        <span class="w-2 h-2 rounded-full bg-blue-400 animate-ping" />
        <span>{{ gpsInfoTexto }}</span>
        <button
          class="bg-white/20 hover:bg-white/30 text-white px-2 py-0.5 rounded-full text-[10px] ml-1 transition"
          @click="desactivarGPS"
        >
          ✕ Salir GPS
        </button>
      </div>
    </div>

    <!-- ── Barra de Herramientas Tácticas Flotantes (Arriba del Zoom de Leaflet) ── -->
    <div class="absolute bottom-24 left-3 z-[997] flex flex-col gap-2">
      <!-- Selector de Capa Base (Claro / War Room / Satélite) -->
      <div class="relative">
        <button
          class="w-10 h-10 rounded-2xl bg-white/95 hover:bg-white text-gray-800 shadow-xl border border-gray-100 flex items-center justify-center text-lg transition hover:scale-105 backdrop-blur-md"
          @click="menuCapasAbierto = !menuCapasAbierto"
          title="Cambiar capa de mapa (Topográfico, Calles, Satélite, War Room)"
        >
          {{ capaBase === 'topo' ? '🗺️' : capaBase === 'calles' ? '☀️' : capaBase === 'satelite' ? '🛰️' : capaBase === 'oscuro' ? '🌙' : capaBase === 'osm' ? '🌍' : '⚡' }}
        </button>

        <div
          v-show="menuCapasAbierto"
          class="absolute left-12 bottom-0 bg-white/95 backdrop-blur-md rounded-2xl shadow-2xl border border-gray-100 p-2 flex items-center gap-2 z-[1000] text-xs font-bold whitespace-nowrap"
        >
          <button
            class="px-3 py-1.5 rounded-xl transition flex items-center gap-1.5"
            :class="capaBase === 'topo' ? 'bg-blue-600 text-white shadow-xs' : 'hover:bg-gray-100 text-gray-700'"
            @click="cambiarCapaBase('topo')"
            title="Relieve topográfico, carreteras, veredas, ríos y montañas de Caldas (Esri Topo)"
          >
            🗺️ Topográfico & Veredas
          </button>
          <button
            class="px-3 py-1.5 rounded-xl transition flex items-center gap-1.5"
            :class="capaBase === 'calles' ? 'bg-blue-600 text-white shadow-xs' : 'hover:bg-gray-100 text-gray-700'"
            @click="cambiarCapaBase('calles')"
            title="Mapa urbano de calles claras (Esri Streets)"
          >
            ☀️ Calles Claras
          </button>
          <button
            class="px-3 py-1.5 rounded-xl transition flex items-center gap-1.5"
            :class="capaBase === 'osm' ? 'bg-blue-600 text-white shadow-xs' : 'hover:bg-gray-100 text-gray-700'"
            @click="cambiarCapaBase('osm')"
            title="OpenStreetMap global colaborativo"
          >
            🌍 OpenStreetMap
          </button>
          <button
            class="px-3 py-1.5 rounded-xl transition flex items-center gap-1.5"
            :class="capaBase === 'satelite' ? 'bg-emerald-700 text-white shadow-xs' : 'hover:bg-gray-100 text-gray-700'"
            @click="cambiarCapaBase('satelite')"
            title="Fotografía satelital de alta resolución (Esri World Imagery)"
          >
            🛰️ Satélite
          </button>
          <button
            class="px-3 py-1.5 rounded-xl transition flex items-center gap-1.5"
            :class="capaBase === 'oscuro' ? 'bg-gray-900 text-white shadow-xs' : 'hover:bg-gray-100 text-gray-700'"
            @click="cambiarCapaBase('oscuro')"
            title="Modo táctico oscuro War Room"
          >
            🌙 War Room
          </button>
          <button
            class="px-3 py-1.5 rounded-xl transition flex items-center gap-1.5 font-bold"
            :class="capaBase === 'vectorial' ? 'bg-blue-600 text-white shadow-xs' : 'hover:bg-gray-100 text-gray-700'"
            @click="cambiarCapaBase('vectorial')"
            title="Solo polígonos vectoriales sin mapa base"
          >
            ⚡ Minimalista
          </button>
        </div>
      </div>

      <!-- Botón Modo Líder en Territorio (GPS en Vivo) -->
      <button
        class="w-10 h-10 rounded-2xl bg-white/95 hover:bg-white shadow-xl border border-gray-100 flex items-center justify-center text-lg transition hover:scale-105 backdrop-blur-md"
        :class="{ 'ring-2 ring-blue-500 bg-blue-50': gpsActivo }"
        @click="toggleGPS"
        title="Mi Ubicación GPS (Modo Líder en Territorio)"
      >
        📍
      </button>

      <!-- Botón Auto-Tour -->
      <button
        class="w-10 h-10 rounded-2xl bg-white/95 hover:bg-white shadow-xl border border-gray-100 flex items-center justify-center text-lg transition hover:scale-105 backdrop-blur-md"
        :class="{ 'ring-2 ring-emerald-500 bg-emerald-50': autoTourActivo }"
        @click="toggleAutoTour"
        title="Auto-Tour Cinemático por Caldas"
      >
        🔄
      </button>

      <!-- Botón Pantalla Completa / War Room -->
      <button
        class="w-10 h-10 rounded-2xl bg-white/95 hover:bg-white text-gray-800 shadow-xl border border-gray-100 flex items-center justify-center text-base font-bold transition hover:scale-105 backdrop-blur-md"
        @click="togglePantallaCompleta"
        title="Modo Pantalla Completa / Presentación"
      >
        ⛶
      </button>
    </div>

    <!-- ── Leyenda Compacta Colapsible (Esquina Inferior Derecha) ── -->
    <div class="absolute bottom-6 right-4 z-[997]">
      <div class="bg-white/95 backdrop-blur-md rounded-2xl shadow-xl border border-gray-100 transition-all duration-200 overflow-hidden min-w-[200px]">
        <!-- Cabecera de la Leyenda -->
        <button
          class="w-full px-3.5 py-2 flex items-center justify-between gap-3 text-xs font-bold text-gray-800 hover:bg-gray-50/80 transition"
          @click="leyendaAbierta = !leyendaAbierta"
        >
          <span class="flex items-center gap-1.5">
            <span>{{ modoColorConfig.icono }}</span>
            <span>{{ modoPines === 'semaforo' ? 'Semáforo de Metas' : modoColorConfig.tituloLeyenda }}</span>
          </span>
          <span class="text-[10px] text-gray-400 font-normal">
            {{ leyendaAbierta ? '▲ Ocultar' : '▼ Ver' }}
          </span>
        </button>

        <!-- Contenido expandido de la leyenda -->
        <div v-show="leyendaAbierta" class="p-3 pt-0 border-t border-gray-100 text-[11px]">
          <!-- Leyenda Semáforo de Metas -->
          <div v-if="modoPines === 'semaforo'">
            <p class="text-[10px] text-gray-400 mb-1.5">Cumplimiento de meta por puesto:</p>
            <div class="space-y-1">
              <div class="flex items-center gap-2">
                <span class="w-3 h-3 rounded-full bg-emerald-500 shadow-xs" />
                <span class="text-gray-700 font-medium">≥ 75% Meta Alcanzada</span>
              </div>
              <div class="flex items-center gap-2">
                <span class="w-3 h-3 rounded-full bg-amber-500 shadow-xs" />
                <span class="text-gray-700 font-medium">35% – 74% En Progreso</span>
              </div>
              <div class="flex items-center gap-2">
                <span class="w-3 h-3 rounded-full bg-red-500 shadow-xs" />
                <span class="text-gray-700 font-medium">&lt; 35% Crítico / Atención</span>
              </div>
            </div>
          </div>

          <!-- Leyenda Zonas de Oro / Oportunidad -->
          <div v-else-if="modoColor === 'oportunidad'">
            <p class="text-[10px] text-gray-400 mb-1.5">Potencial Electoral (Censo vs Simpatizantes):</p>
            <div class="space-y-1">
              <div class="flex items-center gap-2">
                <span class="w-3 h-3 rounded-sm bg-amber-400 shadow-xs" />
                <span class="text-gray-700 font-bold">⭐ Zona de Oro (Alto Potencial)</span>
              </div>
              <div class="flex items-center gap-2">
                <span class="w-3 h-3 rounded-sm bg-blue-500 shadow-xs" />
                <span class="text-gray-700 font-medium">Oportunidad Media</span>
              </div>
              <div class="flex items-center gap-2">
                <span class="w-3 h-3 rounded-sm bg-emerald-500 shadow-xs" />
                <span class="text-gray-700 font-medium">🛡️ Zona Blindada (Fuerte)</span>
              </div>
            </div>
          </div>

          <!-- Leyenda 5 Municipios Centro Sur -->
          <div v-else-if="modoColor === 'municipios' && esDepartamento">
            <p class="text-[10px] text-gray-400 mb-1.5">Municipios de Centro Sur (clic para explorar):</p>
            <div class="grid grid-cols-1 gap-y-1 max-h-36 overflow-y-auto pr-1 scrollbar-thin">
              <div
                v-for="m in listaMunicipiosColor"
                :key="m.nombre"
                class="flex items-center gap-1.5 cursor-pointer hover:bg-gray-50 p-0.5 rounded transition"
                @click="zoomAMunicipioPorNombre(m.nombre)"
              >
                <span class="w-2.5 h-2.5 rounded-full flex-shrink-0 shadow-2xs" :style="{ backgroundColor: m.color }" />
                <span class="text-gray-700 truncate" :title="m.nombre">{{ m.nombre }}</span>
              </div>
            </div>
          </div>

          <!-- Leyenda Calor -->
          <div v-else>
            <div v-for="item in leyenda" :key="item.label" class="flex items-center gap-2 mb-1">
              <span class="w-3.5 h-2.5 rounded-xs flex-shrink-0 border border-black/10" :style="{ background: item.color }" />
              <span class="text-gray-600">{{ item.label }}</span>
            </div>
          </div>

          <div v-if="puestosVisiblesCount > 0" class="mt-2 pt-1.5 border-t border-gray-100 flex items-center justify-between text-[11px]">
            <span class="text-gray-600 font-medium flex items-center gap-1">📍 Puestos activos:</span>
            <span class="text-blue-700 font-bold">{{ puestosVisiblesCount }}</span>
          </div>
        </div>
      </div>
    </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import L from 'leaflet'
import 'leaflet/dist/leaflet.css'
import 'leaflet.markercluster/dist/MarkerCluster.css'
import 'leaflet.markercluster/dist/MarkerCluster.Default.css'
import 'leaflet.markercluster'
import { useMapaStore } from '@/stores/mapa'
import { SUBREGIONES_CALDAS, MUNICIPIOS_CALDAS, SUBREGION_COLOR_MAP } from '@/constants/caldas'

const mapaStore = useMapaStore()

const props = defineProps({
  hijos:            { type: Array,   default: () => [] },
  puestos:          { type: Array,   default: () => [] },
  territorioActual: { type: Object,  default: null },
  estadisticas:     { type: Object,  default: null },
  loading:          { type: Boolean, default: false },
  nivel:            { type: String,  default: 'departamento' },
  panelOpen:        { type: Boolean, default: false },
  filtros:          { type: Object,  default: () => ({}) },
})
const emit = defineEmits([
  'toggle-panel', 'click-territorio', 'click-puesto', 'ver-simpatizantes-territorio',
  'nuevo-simpatizante', 'update-filtros', 'limpiar-filtros',
])

const tieneFiltrosActivos = computed(() =>
  Boolean(props.filtros?.estado || props.filtros?.ha_votado || props.filtros?.cobertura_puestos || (props.filtros?.busqueda_puesto || '').trim())
)

function toggleFiltroMapa(campo, valor) {
  const nuevo = props.filtros?.[campo] === valor ? null : valor
  emit('update-filtros', { [campo]: nuevo })
}

const wrapperRoot          = ref(null)
const mapContainer         = ref(null)
const capaBase             = ref('topo') // 'topo' | 'calles' | 'osm' | 'satelite' | 'oscuro' | 'vectorial'
const modoColor            = ref('subregiones') // 'subregiones' | 'municipios' | 'oportunidad' | 'simpatizantes'
const subregionFiltro      = ref(null)
const modoPines            = ref('estandar') // 'estandar' | 'semaforo'
const comunaFiltro         = ref(null)
const leyendaAbierta       = ref(false)
const menuModosAbierto     = ref(false)
const menuCapasAbierto     = ref(false)
const puestosVisiblesCount = ref(0)
const tarjetaResumenAbierta = ref(true)
const mostrarPinesSubregion = ref(false)

const MODOS_COLOR = {
  subregiones: {
    icono: '🗺️',
    label: '6 Subregiones',
    tituloLeyenda: '6 Subregiones de Caldas',
  },
  municipios: {
    icono: '🎨',
    label: '27 Municipios',
    tituloLeyenda: '27 Municipios de Caldas',
  },
  oportunidad: {
    icono: '⭐',
    label: 'Zonas de Oro',
    tituloLeyenda: 'Potencial Electoral',
  },
  simpatizantes: {
    icono: '📊',
    label: 'Densidad Simpatizantes',
    tituloLeyenda: 'Densidad de Simpatizantes',
  },
}

const modoColorConfig = computed(() => {
  return MODOS_COLOR[modoColor.value] || MODOS_COLOR.municipios
})

const autoTourActivo       = ref(false)
const gpsActivo            = ref(false)
const gpsInfoTexto         = ref('')

let map              = null
let baseTileLayer    = null
let geojsonLayer     = null
let clusterLayer     = null
let caldas           = null
let userGpsMarker    = null
let userGpsCircle    = null
let autoTourTimer    = null
let autoTourPaso     = 0

/* ── Proveedores de Capa Base (Ultra Rápidos, Gratuitos y Sin Restricciones) ── */
const TILE_LAYERS = {
  topo: {
    nombre: '🗺️ Relieve Topográfico & Veredas (Esri Topo)',
    url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}',
    attr: '&copy; Esri, DeLorme, USGS, NPS',
    maxZoom: 18,
  },
  calles: {
    nombre: '☀️ Calles y Ciudades (Esri)',
    url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}',
    attr: '&copy; Esri, HERE, Garmin',
    maxZoom: 19,
  },
  osm: {
    nombre: '🌍 OpenStreetMap',
    url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
    attr: '&copy; OpenStreetMap contributors',
    maxZoom: 19,
  },
  satelite: {
    nombre: '🛰️ Fotografía Satelital Real',
    url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
    attr: '&copy; Esri, Maxar, Earthstar Geographics',
    maxZoom: 19,
  },
  oscuro: {
    nombre: '🌙 Táctico War Room',
    url: 'https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png',
    attr: '&copy; OpenStreetMap &copy; CARTO',
    subdomains: 'abcd',
    maxZoom: 19,
  },
  vectorial: {
    nombre: '⚡ Modo Minimalista (Solo Polígonos)',
    url: null,
    attr: 'Mapa Vectorial Caldas',
  },
}

/* ── 6 Subregiones y 27 Municipios de Caldas ────────────────── */
const SUBREGIONES = Object.fromEntries(
  SUBREGIONES_CALDAS.map(s => [
    s.key.toLowerCase(),
    {
      nombre: s.label,
      color: s.color,
      municipios: MUNICIPIOS_CALDAS.filter(m => m.subregion === s.key).map(m => m.key.toLowerCase()),
    },
  ])
)

const listaSubregiones = Object.values(SUBREGIONES)

function getSubregionDeMunicipio(nombreMuni) {
  const n = norm(nombreMuni)
  const found = MUNICIPIOS_CALDAS.find(m => norm(m.label) === n || norm(m.key) === n)
  const subKey = (found?.subregion || 'Centro Sur').toLowerCase()
  return SUBREGIONES[subKey] || SUBREGIONES['centro sur']
}

/* ── Colores para los 27 Municipios de Caldas ───────────────── */
const MUNICIPIO_COLORES = Object.fromEntries(
  MUNICIPIOS_CALDAS.map(m => [norm(m.label), m.color])
)

const listaMunicipiosColor = MUNICIPIOS_CALDAS.map(m => ({
  nombre: m.label,
  color: m.color,
  subregion: m.subregion,
}))

const PALETA_FALLBACK = [
  '#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899', '#06b6d4',
  '#84cc16', '#f97316', '#6366f1', '#14b8a6', '#d946ef', '#eab308', '#0284c7',
  '#22c55e', '#a855f7', '#e11d48', '#059669', '#f43f5e', '#7c3aed', '#2563eb',
]

function norm(s) {
  return (s ?? '').toLowerCase()
    .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
    .replace(/[^a-z0-9 ]/g, '').trim()
}

function getColorMunicipio(nombre, index = 0) {
  const n = norm(nombre)
  return MUNICIPIO_COLORES[n] || PALETA_FALLBACK[index % PALETA_FALLBACK.length]
}

/* ── Escala de Calor para Simpatizantes ─────────────────────── */
const leyenda = [
  { color: '#f3f4f6', label: 'Sin datos' },
  { color: '#dbeafe', label: '1 – 19' },
  { color: '#93c5fd', label: '20 – 49' },
  { color: '#3b82f6', label: '50 – 99' },
  { color: '#1d4ed8', label: '100 – 199' },
  { color: '#1e3a8a', label: '200 +' },
]

function getColorDensidad(conteo) {
  if (!conteo || conteo === 0) return '#f3f4f6'
  if (conteo < 20)  return '#dbeafe'
  if (conteo < 50)  return '#93c5fd'
  if (conteo < 100) return '#3b82f6'
  if (conteo < 200) return '#1d4ed8'
  return '#1e3a8a'
}

/* ── Demografía y Población Electoral Oficial DIVIPOLE (Centro Sur) ── */
const DEMOGRAFIA_CENTRO_SUR = {
  'manizales':  { puestos: 92, mujeres: 183864, hombres: 164769, total: 348633, mesas: 1013 },
  'villamaria': { puestos: 20, mujeres: 25502,  hombres: 23019,  total: 48521,  mesas: 147 },
  'chinchina':  { puestos: 12, mujeres: 24283,  hombres: 23440,  total: 47723,  mesas: 140 },
  'neira':      { puestos: 9,  mujeres: 9557,   hombres: 10241,  total: 19798,  mesas: 60 },
  'palestina':  { puestos: 4,  mujeres: 7000,   hombres: 7895,   total: 14895,  mesas: 44 },
}

const CENSO_CENTRO_SUR = {
  'manizales':  348633,
  'villamaria': 48521,
  'chinchina':  47723,
  'neira':      19798,
  'palestina':  14895,
}

function getOportunidadInfo(nombre, conteo) {
  const n = norm(nombre)
  const demo = DEMOGRAFIA_CENTRO_SUR[n] || { puestos: 10, mujeres: 7000, hombres: 7000, total: 14000, mesas: 44 }
  const censo = demo.total
  const tasa = (conteo / censo) * 1000

  if (censo >= 20000 && tasa < 2.0) {
    return {
      categoria: 'Zona de Oro (Alto Potencial)',
      color: '#f59e0b', // Ámbar Oro
      censo,
      mujeres: demo.mujeres,
      hombres: demo.hombres,
      mesas: demo.mesas,
      puestos: demo.puestos,
      tasa: tasa.toFixed(1),
    }
  } else if (tasa >= 4.0) {
    return {
      categoria: 'Zona Blindada (Fuerte)',
      color: '#10b981', // Esmeralda
      censo,
      mujeres: demo.mujeres,
      hombres: demo.hombres,
      mesas: demo.mesas,
      puestos: demo.puestos,
      tasa: tasa.toFixed(1),
    }
  } else {
    return {
      categoria: 'Oportunidad Media',
      color: '#3b82f6', // Azul
      censo,
      mujeres: demo.mujeres,
      hombres: demo.hombres,
      mesas: demo.mesas,
      puestos: demo.puestos,
      tasa: tasa.toFixed(1),
    }
  }
}

/* ── Computed State ────────────────────────────────────────── */
const esDepartamento = computed(() => !props.territorioActual || props.territorioActual.tipo === 'departamento')
const esManizales    = computed(() => norm(props.territorioActual?.nombre) === 'manizales')

const simpatizantesCount = computed(() => {
  if (props.estadisticas?.total_simpatizantes !== undefined && props.estadisticas?.total_simpatizantes !== null) {
    return Number(props.estadisticas.total_simpatizantes)
  }
  if (props.territorioActual && !esDepartamento.value) {
    const direct = props.territorioActual.conteo ?? props.territorioActual.total_simpatizantes
    if (direct !== undefined && direct !== null && direct > 0) return direct

    const porPuestos = props.puestos.reduce((s, p) => s + (p.conteo ?? p.simpatizantes_count ?? 0), 0)
    if (porPuestos > 0) return porPuestos

    const porHijos = props.hijos.reduce((s, h) => s + (h.conteo || 0), 0)
    if (porHijos > 0) return porHijos

    return direct ?? 0
  }
  return props.hijos.reduce((s, h) => s + (h.conteo || 0), 0)
})

const colorMunicipioActual = computed(() => {
  if (!props.territorioActual) return null
  return getColorMunicipio(props.territorioActual.nombre)
})

const subregionActual = computed(() => {
  if (!esDepartamento.value && props.territorioActual) {
    const sub = getSubregionDeMunicipio(props.territorioActual.nombre)
    return { nombre: `Subregión ${sub.nombre}`, color: sub.color }
  }
  if (subregionFiltro.value) {
    return { nombre: `Subregión ${subregionFiltro.value}`, color: SUBREGION_COLOR_MAP[subregionFiltro.value] || '#2563eb' }
  }
  return { nombre: 'Departamento de Caldas (6 Subregiones)', color: '#2563eb' }
})

const censoDisplay = computed(() => {
  if (props.estadisticas?.total_censo > 0) return Number(props.estadisticas.total_censo)
  if (!esDepartamento.value && props.territorioActual) {
    const censoPuestos = props.puestos.reduce((s, p) => s + Number(p.censo_total ?? p.censo ?? 0), 0)
    if (censoPuestos > 0) return censoPuestos
    return DEMOGRAFIA_CENTRO_SUR[norm(props.territorioActual.nombre)]?.total || 0
  }
  return 828671
})
const mujeresDisplay = computed(() => {
  if (props.estadisticas?.total_mujeres > 0) return Number(props.estadisticas.total_mujeres)
  if (!esDepartamento.value && props.territorioActual) {
    const mPuestos = props.puestos.reduce((s, p) => s + Number(p.mujeres ?? 0), 0)
    if (mPuestos > 0) return mPuestos
    return DEMOGRAFIA_CENTRO_SUR[norm(props.territorioActual.nombre)]?.mujeres || 0
  }
  return 421350
})
const hombresDisplay = computed(() => {
  if (props.estadisticas?.total_hombres > 0) return Number(props.estadisticas.total_hombres)
  if (!esDepartamento.value && props.territorioActual) {
    const hPuestos = props.puestos.reduce((s, p) => s + Number(p.hombres ?? 0), 0)
    if (hPuestos > 0) return hPuestos
    return DEMOGRAFIA_CENTRO_SUR[norm(props.territorioActual.nombre)]?.hombres || 0
  }
  return 407321
})
const pctMujeres = computed(() => {
  const tot = censoDisplay.value || 1
  return Math.round((mujeresDisplay.value / tot) * 100)
})
const puestosCountDisplay = computed(() => {
  if (props.estadisticas?.total_puestos > 0) return Number(props.estadisticas.total_puestos)
  if (esDepartamento.value) return 339
  return props.puestos.length || 0
})
const mesasDisplay = computed(() => {
  if (props.estadisticas?.total_mesas > 0) return Number(props.estadisticas.total_mesas)
  if (esDepartamento.value) return 2492
  return props.puestos.reduce((s, p) => s + (p.total_mesas || 0), 0) || 0
})

const editandoMetaTerritorio = ref(false)
const metaEditValor = ref(0)
const guardandoMetaTerritorio = ref(false)

const metaTerritorio = computed(() => {
  if (props.estadisticas?.meta_votos > 0) return Number(props.estadisticas.meta_votos)
  if (props.territorioActual?.meta_votos > 0) return Number(props.territorioActual.meta_votos)
  if (esDepartamento.value) {
    const sumaHijos = props.hijos.reduce((s, h) => s + Number(h.meta_votos || 0), 0)
    return sumaHijos > 0 ? sumaHijos : 2770
  }
  if (props.puestos.length && props.puestos[0]?.meta_municipio > 0) {
    return Number(props.puestos[0].meta_municipio)
  }
  if (esManizales.value) return 1500
  return Math.max(100, (props.puestos.length || 5) * 35)
})

function iniciarEdicionMetaTerritorio() {
  metaEditValor.value = metaTerritorio.value
  editandoMetaTerritorio.value = true
}

async function guardarMetaTerritorio() {
  if (!props.territorioActual?.id || !metaEditValor.value || metaEditValor.value < 1) return
  guardandoMetaTerritorio.value = true
  try {
    await mapaStore.actualizarMetaTerritorio(props.territorioActual.id, metaEditValor.value)
    editandoMetaTerritorio.value = false
  } catch (e) {
    console.error('Error actualizando meta del municipio:', e)
  } finally {
    guardandoMetaTerritorio.value = false
  }
}

watch(() => props.territorioActual?.id, () => {
  editandoMetaTerritorio.value = false
})

const pctMetaTerritorio = computed(() => {
  if (!metaTerritorio.value) return 0
  return Math.min(100, Math.round(((simpatizantesCount.value || 0) / metaTerritorio.value) * 100))
})

const municipiosRaizCache = ref([])

const municipiosBarraRapida = computed(() => {
  const source = esDepartamento.value && props.hijos.length ? props.hijos : municipiosRaizCache.value
  return listaMunicipiosColor.map(base => {
    const found = source.find(h => norm(h.nombre) === norm(base.nombre))
    return {
      ...base,
      id: found?.id ?? null,
      conteo: found?.conteo ?? 0,
    }
  })
})

function esMunicipioActivo(nombre) {
  if (esDepartamento.value || !props.territorioActual) return false
  return norm(props.territorioActual.nombre) === norm(nombre)
}

function irAMunicipioRapido(m) {
  detenerAutoTour()
  if (m.id) {
    emit('click-territorio', m.id)
  } else {
    zoomAMunicipioPorNombre(m.nombre)
  }
}

const mostrarTodosPuestos = ref(true)

function limpiarNombreComuna(raw) {
  if (!raw) return 'Puestos Especiales (Censo / Cárceles)'
  let s = String(raw).trim()
  // Formatear p.ej. '12COMUNA 12 NUEVO HORIZONTE' -> 'Comuna 12 - Nuevo Horizonte'
  // o '19CORREGIMIENTO 1 COLOMBIA' -> 'Cgto. 1 - Colombia'
  const mComuna = s.match(/^\d*\s*COMUNA\s*(\d+)\s*[-:]?\s*(.+)$/i)
  if (mComuna) {
    const nom = mComuna[2].toLowerCase().replace(/(?:^|\s)\S/g, l => l.toUpperCase())
    return `Comuna ${mComuna[1]} · ${nom}`
  }
  const mCorr = s.match(/^\d*\s*CORREGIMIENTO\s*(\d+)?\s*[-:]?\s*(.+)$/i)
  if (mCorr) {
    const num = mCorr[1] ? `${mCorr[1]} · ` : ''
    const nom = mCorr[2].toLowerCase().replace(/(?:^|\s)\S/g, l => l.toUpperCase())
    return `Cgto. ${num}${nom}`
  }
  return s
    .replace(/^(\d+\s*[-:]?\s*)/i, '')
    .toLowerCase()
    .replace(/(?:^|\s)\S/g, l => l.toUpperCase())
    .trim() || s
}

const zonasMunicipio = computed(() => {
  if (esDepartamento.value) return []

  // 1. Si los puestos tienen comuna (como Manizales)
  const tieneComunas = props.puestos.some(p => !!p.comuna)
  if (tieneComunas) {
    const mapZonas = {}
    props.puestos.forEach(p => {
      const k = p.comuna || 'Otras Zonas'
      if (!mapZonas[k]) {
        mapZonas[k] = {
          id: k,
          nombre: limpiarNombreComuna(k),
          nombreRaw: k,
          puestos: [],
          simpatizantes: 0,
          mesas: 0,
        }
      }
      mapZonas[k].puestos.push(p)
      mapZonas[k].simpatizantes += (p.conteo ?? p.simpatizantes_count ?? 0)
      mapZonas[k].mesas += (p.total_mesas ?? 1)
    })
    return Object.values(mapZonas).sort((a, b) => b.simpatizantes - a.simpatizantes || a.nombre.localeCompare(b.nombre, 'es', { numeric: true }))
  }

  // 2. Si el municipio tiene hijos en props.hijos (veredas o barrios)
  if (props.hijos && props.hijos.length > 0) {
    return props.hijos.map(h => ({
      id: h.id,
      nombre: limpiarNombreComuna(h.nombre),
      nombreRaw: h.nombre,
      puestos: props.puestos.filter(p => p.territorio_id === h.id),
      simpatizantes: h.conteo || 0,
      mesas: 0,
    })).sort((a, b) => b.simpatizantes - a.simpatizantes || a.nombre.localeCompare(b.nombre, 'es', { numeric: true }))
  }

  // 3. Si tiene zonas registradas en puestos
  const tieneZonas = props.puestos.some(p => !!p.zona)
  if (tieneZonas) {
    const mapZ = {}
    props.puestos.forEach(p => {
      const z = p.zona || 'Sector General'
      if (!mapZ[z]) {
        mapZ[z] = {
          id: z,
          nombre: `Zona ${z}`,
          nombreRaw: z,
          puestos: [],
          simpatizantes: 0,
          mesas: 0,
        }
      }
      mapZ[z].puestos.push(p)
      mapZ[z].simpatizantes += (p.conteo ?? p.simpatizantes_count ?? 0)
      mapZ[z].mesas += (p.total_mesas ?? 1)
    })
    return Object.values(mapZ).sort((a, b) => a.nombre.localeCompare(b.nombre))
  }

  return []
})

const zonaActivaInfo = computed(() => {
  if (!comunaFiltro.value) return null
  return zonasMunicipio.value.find(z => z.nombreRaw === comunaFiltro.value || z.nombre === comunaFiltro.value || z.id === comunaFiltro.value)
})

function seleccionarZona(zona) {
  comunaFiltro.value = zona.nombreRaw
  mostrarTodosPuestos.value = false
  renderPuestos()

  if (zona.puestos && zona.puestos.length) {
    const pts = zona.puestos.filter(p => p.latitud && p.longitud).map(p => [+p.latitud, +p.longitud])
    if (pts.length > 0) {
      const bounds = L.latLngBounds(pts)
      if (bounds.isValid()) {
        map.fitBounds(bounds, { padding: [60, 60], maxZoom: 16, animate: true, duration: 1 })
      }
    }
  }
}

function verTodosPuestos() {
  comunaFiltro.value = null
  mostrarTodosPuestos.value = true
  renderPuestos()
  if (props.puestos.length) {
    const pts = props.puestos.filter(p => p.latitud && p.longitud).map(p => [+p.latitud, +p.longitud])
    if (pts.length > 0) {
      const bounds = L.latLngBounds(pts)
      if (bounds.isValid()) {
        map.fitBounds(bounds, { padding: [50, 50], animate: true, duration: 1 })
      }
    }
  }
}

function salirDeComuna() {
  comunaFiltro.value = null
  mostrarTodosPuestos.value = false
  renderPuestos()
  if (geojsonLayer && props.territorioActual) {
    geojsonLayer.eachLayer(layer => {
      if (norm(layer.feature?.properties?._nombre) === norm(props.territorioActual.nombre)) {
        map.fitBounds(layer.getBounds(), { padding: [40, 40], animate: true, duration: 1 })
      }
    })
  }
}

function filtrarPorComuna(comuna) {
  comunaFiltro.value = comuna
  mostrarTodosPuestos.value = false
  renderPuestos()
}

function seleccionarSubregionRapida(subKey) {
  if (!esDepartamento.value) {
    emit('click-territorio', 1)
  }
  subregionFiltro.value = subregionFiltro.value === subKey ? null : subKey
  renderMunicipios()
  if (geojsonLayer && map) {
    if (subregionFiltro.value) {
      const bounds = L.latLngBounds([])
      geojsonLayer.eachLayer(layer => {
        if (layer.feature?.properties?._subregion?.nombre === subregionFiltro.value) {
          bounds.extend(layer.getBounds())
        }
      })
      if (bounds.isValid()) {
        map.fitBounds(bounds, { padding: [45, 70], animate: true, duration: 0.9 })
      }
    } else {
      const b = geojsonLayer.getBounds()
      if (b.isValid()) map.fitBounds(b, { padding: [35, 65], animate: true, duration: 0.9 })
    }
  }
}

function cambiarModoColor(modo) {
  modoColor.value = modo
  menuModosAbierto.value = false
  renderMunicipios()
}

function alternarModoPines() {
  modoPines.value = modoPines.value === 'semaforo' ? 'estandar' : 'semaforo'
  renderPuestos()
}

function togglePinesSubregion() {
  mostrarPinesSubregion.value = !mostrarPinesSubregion.value
  renderPuestos()
}

function togglePanelResumen() {
  tarjetaResumenAbierta.value = !tarjetaResumenAbierta.value
  setTimeout(() => {
    map?.invalidateSize()
  }, 200)
}

function volverADepartamento() {
  detenerAutoTour()
  subregionFiltro.value = null
  emit('click-territorio', 1)
  renderMunicipios()
  if (geojsonLayer && map) {
    const b = geojsonLayer.getBounds()
    if (b.isValid()) map.fitBounds(b, { padding: [35, 65], animate: true, duration: 0.9 })
  }
}

function zoomAMunicipioPorNombre(nombre) {
  if (!geojsonLayer) return
  geojsonLayer.eachLayer(layer => {
    if (norm(layer.feature?.properties?._nombre) === norm(nombre)) {
      map.fitBounds(layer.getBounds(), { padding: [50, 50], maxZoom: 13, animate: true, duration: 1 })
      if (layer.feature.properties._id) {
        emit('click-territorio', layer.feature.properties._id)
      }
    }
  })
}

/* ── Cambio de Capa Base (Vectorial Nativo / Claro / Oscuro / Satélite) ── */
function cambiarCapaBase(capa) {
  capaBase.value = capa
  menuCapasAbierto.value = false
  if (baseTileLayer) {
    baseTileLayer.remove()
    baseTileLayer = null
  }
  const config = TILE_LAYERS[capa]
  if (capa !== 'vectorial' && config?.url) {
    const opts = {
      attribution: config.attr,
      maxZoom: config.maxZoom || 19,
    }
    if (config.subdomains) opts.subdomains = config.subdomains
    baseTileLayer = L.tileLayer(config.url, opts).addTo(map)
  }
  renderMunicipios()
}

/* ── Modo Líder en Territorio: GPS en Vivo ──────────────────── */
function toggleGPS() {
  if (gpsActivo.value) {
    desactivarGPS()
  } else {
    activarGPS()
  }
}

function activarGPS() {
  if (!navigator.geolocation) {
    alert('Tu navegador no soporta geolocalización')
    return
  }

  gpsActivo.value = true
  gpsInfoTexto.value = 'Localizando tu posición en territorio…'

  navigator.geolocation.getCurrentPosition(
    pos => {
      const lat = pos.coords.latitude
      const lng = pos.coords.longitude

      // Si está en o cerca de Colombia
      map.flyTo([lat, lng], 15, { duration: 1.5 })

      // Marcador de usuario con pulso radar
      if (userGpsMarker) userGpsMarker.remove()
      if (userGpsCircle) userGpsCircle.remove()

      userGpsCircle = L.circle([lat, lng], {
        radius: 500,
        color: '#2563eb',
        fillColor: '#3b82f6',
        fillOpacity: 0.12,
        weight: 1.5,
      }).addTo(map)

      const gpsIcon = L.divIcon({
        className: 'user-gps-dot',
        html: `<div class="relative w-5 h-5 flex items-center justify-center">
                 <div class="absolute inset-0 rounded-full bg-blue-500 animate-ping opacity-75"></div>
                 <div class="w-3.5 h-3.5 rounded-full bg-blue-600 border-2 border-white shadow-md"></div>
               </div>`,
        iconSize: [20, 20],
        iconAnchor: [10, 10],
      })
      userGpsMarker = L.marker([lat, lng], { icon: gpsIcon }).addTo(map)

      // Encontrar puesto más cercano
      let puestoCercano = null
      let menorDist = Infinity

      props.puestos.forEach(p => {
        if (p.latitud && p.longitud) {
          const dist = calcularDistancia(lat, lng, +p.latitud, +p.longitud)
          if (dist < menorDist) {
            menorDist = dist
            puestoCercano = p
          }
        }
      })

      if (puestoCercano) {
        const distStr = menorDist < 1 ? `${Math.round(menorDist * 1000)}m` : `${menorDist.toFixed(1)}km`
        gpsInfoTexto.value = `📍 Estás a ${distStr} de: ${puestoCercano.nombre}`
      } else {
        gpsInfoTexto.value = `📍 Ubicación detectada en [${lat.toFixed(3)}, ${lng.toFixed(3)}]`
      }
    },
    err => {
      console.warn('GPS no disponible o denegado', err)
      // Simular ubicación en el centro de Manizales para demostración si se deniega
      map.flyTo([5.068, -75.517], 15, { duration: 1.2 })
      gpsInfoTexto.value = '📍 Simulación GPS activa: Manizales Centro'
    },
    { enableHighAccuracy: true, timeout: 8000 }
  )
}

function desactivarGPS() {
  gpsActivo.value = false
  userGpsMarker?.remove()
  userGpsCircle?.remove()
  userGpsMarker = null
  userGpsCircle = null
}

function calcularDistancia(lat1, lon1, lat2, lon2) {
  const R = 6371 // Radio de la Tierra en km
  const dLat = (lat2 - lat1) * Math.PI / 180
  const dLon = (lon2 - lon1) * Math.PI / 180
  const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
            Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
            Math.sin(dLon/2) * Math.sin(dLon/2)
  return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a))
}

/* ── Auto-Tour Cinemático por Centro Sur ───────────────────── */
const TOUR_PARADAS = [
  { nombre: 'Manizales (Centro Sur)', coords: [5.0689, -75.5174], zoom: 13 },
  { nombre: 'Villamaría (Centro Sur)', coords: [5.0445, -75.5145], zoom: 14 },
  { nombre: 'Chinchiná (Centro Sur)', coords: [4.9835, -75.6067], zoom: 13 },
  { nombre: 'Palestina (Centro Sur)', coords: [5.0196, -75.6244], zoom: 13 },
  { nombre: 'Neira (Centro Sur)', coords: [5.1650, -75.5193], zoom: 13 },
  { nombre: 'Subregión Centro Sur Completa', coords: [5.0689, -75.5174], zoom: 11 },
]

function toggleAutoTour() {
  if (autoTourActivo.value) {
    detenerAutoTour()
  } else {
    iniciarAutoTour()
  }
}

function iniciarAutoTour() {
  autoTourActivo.value = true
  autoTourPaso = 0
  ejecutarPasoTour()
  autoTourTimer = setInterval(() => {
    autoTourPaso = (autoTourPaso + 1) % TOUR_PARADAS.length
    ejecutarPasoTour()
  }, 10000)
}

function ejecutarPasoTour() {
  if (!map) return
  const parada = TOUR_PARADAS[autoTourPaso]
  map.flyTo(parada.coords, parada.zoom, { duration: 2, easeLinearity: 0.25 })
}

function detenerAutoTour() {
  autoTourActivo.value = false
  clearInterval(autoTourTimer)
  autoTourTimer = null
}

/* ── Pantalla Completa / Presentación ──────────────────────── */
function togglePantallaCompleta() {
  if (!document.fullscreenElement) {
    wrapperRoot.value?.requestFullscreen?.().catch(() => {})
  } else {
    document.exitFullscreen?.().catch(() => {})
  }
}

/* ── Init Mapa Leaflet ─────────────────────────────────────── */
onMounted(async () => {
  map = L.map(mapContainer.value, {
    center: [5.29, -75.32],
    zoom: 9,
    minZoom: 8,
    maxZoom: 19,
    zoomControl: false,
    preferCanvas: true, // Aceleración por hardware GPU para 60 FPS
  })

  // Control zoom abajo a la izquierda
  L.control.zoom({ position: 'bottomleft' }).addTo(map)

  // Capa base solo si se seleccionó una capa online
  const configBase = TILE_LAYERS[capaBase.value]
  if (capaBase.value !== 'vectorial' && configBase?.url) {
    const opts = {
      attribution: configBase.attr,
      maxZoom: configBase.maxZoom || 19,
    }
    if (configBase.subdomains) opts.subdomains = configBase.subdomains
    baseTileLayer = L.tileLayer(configBase.url, opts).addTo(map)
  }

  try {
    const r = await fetch('/geojson/caldas_municipios.geojson')
    caldas = await r.json()
    renderMunicipios()
  } catch (e) {
    console.error('GeoJSON Caldas no disponible', e)
  }
})

onUnmounted(() => {
  detenerAutoTour()
  map?.remove()
})

/* ── Render de Municipios con Hover Peek Enriquecido ────────── */
function renderMunicipios() {
  if (!caldas || !map) return

  const byCode = {}, byName = {}
  props.hijos.forEach(h => {
    if (h.codigo) byCode[h.codigo] = h
    byName[norm(h.nombre)] = h
  })

  const enriched = {
    ...caldas,
    features: caldas.features.map((f, idx) => {
      const m = byCode[f.properties.codigo_divipola] || byName[norm(f.properties.nombre)]
      const nombre = m?.nombre ?? f.properties.nombre
      const subregion = getSubregionDeMunicipio(nombre)
      const opInfo = getOportunidadInfo(nombre, m?.conteo ?? 0)

      return {
        ...f,
        properties: {
          ...f.properties,
          _id:          m?.id     ?? null,
          _nombre:      nombre,
          _conteo:      m?.conteo ?? 0,
          _colorMuni:   getColorMunicipio(nombre, idx),
          _subregion:   subregion,
          _oportunidad: opInfo,
        },
      }
    }),
  }

  geojsonLayer?.remove()
  geojsonLayer = L.geoJSON(enriched, {
    style: f => {
      const p = f.properties
      const isMuniActive = props.territorioActual && (p._id === props.territorioActual.id || norm(p._nombre) === norm(props.territorioActual.nombre))

      // Colores de borde y relleno según modo activo
      let fillColor = p._colorMuni
      if (modoColor.value === 'subregiones') {
        fillColor = p._subregion?.color || '#3b82f6'
      } else if (modoColor.value === 'oportunidad') {
        fillColor = p._oportunidad?.color || '#3b82f6'
      } else if (modoColor.value === 'simpatizantes') {
        fillColor = getColorDensidad(p._conteo)
      }

      const isVector = capaBase.value === 'vectorial'
      const strokeColor = isVector ? '#ffffff' : (capaBase.value === 'oscuro' ? '#38bdf8' : (capaBase.value === 'satelite' ? '#ffffff' : '#ffffff'))

      if (esDepartamento.value) {
        const subCoincide = !subregionFiltro.value || p._subregion?.nombre === subregionFiltro.value
        return {
          fillColor,
          fillOpacity: subCoincide
            ? (isVector ? 0.85 : (capaBase.value === 'satelite' ? 0.25 : (capaBase.value === 'oscuro' ? 0.40 : 0.34)))
            : 0.06,
          color: strokeColor,
          weight: subCoincide ? (isVector ? 2 : 1.8) : 0.8,
          opacity: subCoincide ? 1 : 0.4,
        }
      } else {
        return {
          fillColor: isMuniActive ? '#2563eb' : (isVector ? '#e2e8f0' : '#334155'),
          fillOpacity: isMuniActive ? 0.04 : (isVector ? 0.12 : 0.22),
          color: isMuniActive ? '#1d4ed8' : (isVector ? '#cbd5e1' : '#94a3b8'),
          weight: isMuniActive ? 3.5 : 1,
          dashArray: isMuniActive ? null : '3, 4',
        }
      }
    },
    onEachFeature(feat, layer) {
      const p = feat.properties

      // Asegurar que el municipio activo siempre quede encima de los vecinos
      if (!esDepartamento.value && props.territorioActual && (p._id === props.territorioActual.id || norm(p._nombre) === norm(props.territorioActual.nombre))) {
        setTimeout(() => layer.bringToFront?.(), 0)
      }

      // ── Hover Peek: Tarjeta enriquecida SOLO a nivel departamento ──
      if (esDepartamento.value) {
        const pctBarra = Math.min(100, Math.round(((p._conteo || 0) / 400) * 100))
        const tooltipHtml = `
          <div class="p-3 min-w-[190px] text-gray-800">
            <div class="flex items-center justify-between gap-2 mb-1.5">
              <span class="text-[10px] font-bold px-1.5 py-0.2 rounded-full text-white" style="background:${p._subregion?.color || '#2563eb'}">
                ${p._subregion?.nombre || 'Caldas'}
              </span>
              <span class="text-[10px] text-gray-400 font-medium">Municipio</span>
            </div>

            <div class="flex items-center gap-1.5 mb-1">
              <span class="w-2.5 h-2.5 rounded-full inline-block shadow-xs" style="background:${p._colorMuni}"></span>
              <strong class="text-sm font-black text-gray-900 leading-tight">${p._nombre}</strong>
            </div>

            <p class="text-xs text-blue-700 font-black mb-1">👥 ${(p._conteo || 0).toLocaleString('es-CO')} simpatizantes</p>

            <div class="w-full bg-gray-100 rounded-full h-1.5 mb-2 overflow-hidden">
              <div class="bg-blue-600 h-full rounded-full" style="width: ${Math.max(pctBarra, 4)}%"></div>
            </div>

            <div class="pt-1.5 border-t border-gray-100 text-[10px] text-gray-600 space-y-0.5">
              <p>📋 Población Electoral: <strong>${(p._oportunidad?.censo || 14895).toLocaleString('es-CO')}</strong></p>
              <p>👩 Mujeres: <strong class="text-pink-700">${(p._oportunidad?.mujeres || 7000).toLocaleString('es-CO')}</strong> · 👨 Hombres: <strong class="text-blue-700">${(p._oportunidad?.hombres || 7895).toLocaleString('es-CO')}</strong></p>
              <p>📍 Puestos: <strong>${p._oportunidad?.puestos || 4}</strong> · 🗳️ Mesas: <strong>${p._oportunidad?.mesas || 44}</strong></p>
              <p class="text-blue-600 font-semibold pt-0.5">Clic para hacer zoom y ver puestos →</p>
            </div>
          </div>
        `

        layer.bindTooltip(tooltipHtml, {
          sticky: true,
          opacity: 0.98,
          className: 'custom-leaflet-tooltip',
        })
      }

      layer.on({
        mouseover(e) {
          if (esDepartamento.value) {
            e.target.setStyle({ weight: 3, fillOpacity: 0.55, color: '#ffffff' })
            e.target.bringToFront()
          }
        },
        mouseout(e) {
          if (esDepartamento.value) {
            geojsonLayer?.resetStyle(e.target)
          }
        },
        click(e) {
          if (esDepartamento.value) {
            L.DomEvent.stopPropagation(e)
            detenerAutoTour()
            map.fitBounds(e.target.getBounds(), { padding: [40, 40], maxZoom: 14, animate: true, duration: 1 })
            if (p._id) emit('click-territorio', p._id)
          }
        },
      })
    },
  }).addTo(map)

  if (esDepartamento.value) {
    try {
      map.fitBounds(geojsonLayer.getBounds(), { padding: [15, 15] })
    } catch {}
  }
}

/* ── Formateador de Nombres Claros para Pines de Puestos ──── */
function obtenerNombreCortoPuesto(nombre) {
  if (!nombre) return 'Puesto'
  let s = String(nombre).trim()
  s = s.toLowerCase().replace(/(?:^|\s|\/|-)\S/g, c => c.toUpperCase())
  s = s
    .replace(/^Institucion Educativa\s+/i, 'I.E. ')
    .replace(/^Inst\.? Educativa\s+/i, 'I.E. ')
    .replace(/^Institución Educativa\s+/i, 'I.E. ')
    .replace(/^Colegio\s+/i, 'Col. ')
    .replace(/^Escuela\s+/i, 'Esc. ')
    .replace(/^Concentracion\s+/i, 'Conc. ')
    .replace(/^Concentración\s+/i, 'Conc. ')
    .replace(/^Corregimiento\s+/i, 'Cgto. ')
    .replace(/^Vereda\s+/i, 'Vda. ')
    .replace(/^Puesto\s+/i, '')
    .trim()
  return s
}

/* ── Render de Puestos de Votación con Pines Inteligentes ──── */
function renderPuestos() {
  clusterLayer?.remove()
  clusterLayer = null
  puestosVisiblesCount.value = 0

  // En la vista general de la Subregión Centro Sur, mantenemos los polígonos limpios
  // a menos que el usuario active "Ver Pines (137)" o tenga un filtro activo.
  if (esDepartamento.value && !mostrarPinesSubregion.value && !tieneFiltrosActivos.value) {
    return
  }

  let puestosFiltrados = props.puestos.filter(p => p.latitud && p.longitud && !isNaN(+p.latitud) && !isNaN(+p.longitud))

  // Garantía estricta al filtrar un solo municipio: nunca pintar puestos de otros municipios
  if (!esDepartamento.value && props.territorioActual?.tipo === 'municipio') {
    const muniActivo = norm(props.territorioActual.nombre)
    puestosFiltrados = puestosFiltrados.filter(p =>
      norm(p.municipio) === muniActivo || Number(p.territorio_id) === Number(props.territorioActual.id)
    )
  }

  if (comunaFiltro.value) {
    puestosFiltrados = puestosFiltrados.filter(p => 
      p.comuna === comunaFiltro.value || 
      p.territorio_id === comunaFiltro.value || 
      p.zona === comunaFiltro.value ||
      limpiarNombreComuna(p.comuna) === limpiarNombreComuna(comunaFiltro.value) ||
      (zonaActivaInfo.value && zonaActivaInfo.value.puestos?.some(zp => zp.id === p.id))
    )
  }

  puestosVisiblesCount.value = puestosFiltrados.length
  if (puestosFiltrados.length === 0) return

  clusterLayer = L.markerClusterGroup({
    showCoverageOnHover: false,
    maxClusterRadius: 32,
    spiderfyOnMaxZoom: true,
    iconCreateFunction(cluster) {
      const markers = cluster.getAllChildMarkers()
      let totalSimp = 0
      markers.forEach(m => {
        totalSimp += m.options._totalSimpatizantes || 0
      })

      let ringClass = 'border-white/90 ring-1 ring-black/10'
      if (modoPines.value === 'semaforo') {
        const totalMeta = markers.length * 30
        const pct = (totalSimp / totalMeta) * 100
        if (pct >= 75) ringClass = 'border-emerald-400 ring-2 ring-emerald-500/40'
        else if (pct >= 35) ringClass = 'border-amber-400 ring-2 ring-amber-500/40'
        else ringClass = 'border-rose-400 ring-2 ring-rose-500/30'
      }

      return L.divIcon({
        html: `
          <div class="flex items-center gap-1.5 bg-slate-900/95 backdrop-blur-md text-white font-bold text-[11px] px-2.5 py-1 rounded-full shadow-xl border-2 ${ringClass} transform -translate-x-1/2 -translate-y-1/2 whitespace-nowrap hover:scale-105 transition-all">
            <span class="text-xs">🗳️</span>
            <span>${cluster.getChildCount()} puestos</span>
            ${totalSimp > 0 ? `<span class="bg-blue-600 text-white text-[10px] font-black px-1.5 py-0.2 rounded-full ml-0.5">${totalSimp} 👥</span>` : ''}
          </div>
        `,
        className: 'custom-cluster-icon',
        iconSize: [0, 0],
        iconAnchor: [0, 0],
      })
    },
  })

  puestosFiltrados.forEach(p => {
    const totalSimp = p.conteo ?? p.simpatizantes_count ?? 0
    const meta = Number(p.meta_votos || Math.max(15, (p.total_mesas || 1) * 10))
    const pctMeta = p.porcentaje_meta ?? (meta > 0 ? Math.min(100, Math.round((totalSimp / meta) * 100)) : 0)
    const nombreCorto = obtenerNombreCortoPuesto(p.nombre)

    // Color del Pin (Estándar vs Semáforo)
    let pinColor = '#2563eb' // Azul electoral
    let dotColor = '#3b82f6'
    let badgeColor = 'bg-blue-600'
    let semaforoBadge = ''

    if (modoPines.value === 'semaforo') {
      if (pctMeta >= 75) {
        pinColor = '#10b981' // Esmeralda
        dotColor = '#10b981'
        badgeColor = 'bg-emerald-600'
        semaforoBadge = '<span class="text-[9px] bg-emerald-100 text-emerald-800 font-bold px-1.5 py-0.2 rounded-full">✓ Meta 75%+</span>'
      } else if (pctMeta >= 35) {
        pinColor = '#f59e0b' // Ámbar
        dotColor = '#f59e0b'
        badgeColor = 'bg-amber-600'
        semaforoBadge = '<span class="text-[9px] bg-amber-100 text-amber-800 font-bold px-1.5 py-0.2 rounded-full">⚠️ En progreso</span>'
      } else {
        pinColor = '#e11d48' // Rosa/Rojo
        dotColor = '#e11d48'
        badgeColor = 'bg-rose-600'
        semaforoBadge = '<span class="text-[9px] bg-rose-100 text-rose-800 font-bold px-1.5 py-0.2 rounded-full">🚨 Crítico</span>'
      }
    }

    const pinHtml = `
      <div class="puesto-smart-pin group cursor-pointer -translate-x-1/2 -translate-y-full hover:scale-110 hover:z-[999] transition-all duration-150">
        <div class="relative flex flex-col items-center">
          <!-- Pastilla Informativa Superior (Nombre Escuela + Cantidad) -->
          <div class="bg-white/95 backdrop-blur-md text-gray-900 font-bold text-[10px] px-2 py-0.5 rounded-full shadow-md border border-gray-200/90 flex items-center gap-1.5 whitespace-nowrap mb-0.5 group-hover:border-blue-500 group-hover:shadow-xl transition-all">
            <span class="w-2 h-2 rounded-full flex-shrink-0" style="background-color: ${dotColor}"></span>
            <span class="max-w-[130px] truncate leading-tight">${nombreCorto}</span>
            <span class="${badgeColor} text-white font-black text-[9px] px-1.5 py-0.2 rounded-full leading-none flex-shrink-0">
              ${totalSimp}
            </span>
          </div>

          <!-- Pin con Punta Geográfica e Icono de Urna -->
          <div class="relative flex flex-col items-center -mt-0.5">
            <svg width="24" height="28" viewBox="0 0 24 28" fill="none" class="filter drop-shadow-md">
              <path d="M12 0C5.373 0 0 5.373 0 12C0 20.5 12 28 12 28C12 28 24 20.5 24 12C24 5.373 18.627 0 12 0Z" fill="${pinColor}"/>
              <circle cx="12" cy="11" r="6.5" fill="#FFFFFF"/>
              <!-- Icono Urna Electoral -->
              <path d="M8.5 9H15.5V14H8.5V9Z" fill="${pinColor}" fill-opacity="0.25"/>
              <path d="M9 8.5V7.5H15V8.5M8.5 10H15.5M10.5 12H13.5" stroke="${pinColor}" stroke-width="1.3" stroke-linecap="round"/>
            </svg>
          </div>
        </div>
      </div>
    `

    const icon = L.divIcon({
      html: pinHtml,
      className: 'custom-pin-icon',
      iconSize: [0, 0],
      iconAnchor: [0, 0],
      popupAnchor: [0, -36],
    })

    const marker = L.marker([+p.latitud, +p.longitud], {
      icon,
      _totalSimpatizantes: totalSimp,
    })

    const popupHtml = `
      <div class="p-3 min-w-[220px] font-sans">
        <div class="flex items-center justify-between gap-1 mb-1">
          <span class="text-[10px] font-bold text-blue-600 uppercase">Puesto de Votación</span>
          ${semaforoBadge}
        </div>
        <h4 class="font-extrabold text-sm text-gray-900 leading-tight mb-1">${p.nombre}</h4>
        <p class="text-xs text-gray-500 mb-2 truncate">${p.direccion || 'Sin dirección registrada'}</p>

        <div class="grid grid-cols-3 gap-1 bg-gray-50 p-1.5 rounded-lg text-center text-xs mb-1.5 border border-gray-100">
          <div>
            <p class="font-bold text-blue-700">${totalSimp}</p>
            <p class="text-[9px] text-gray-400 font-medium">Simpat.</p>
          </div>
          <div>
            <p class="font-bold text-gray-800">${p.total_mesas ?? 0}</p>
            <p class="text-[9px] text-gray-400 font-medium">Mesas</p>
          </div>
          <div>
            <p class="font-bold text-gray-800">${Number(p.censo_total ?? p.censo ?? 0).toLocaleString('es-CO')}</p>
            <p class="text-[9px] text-gray-400 font-medium">Censo Total</p>
          </div>
        </div>

        <div class="grid grid-cols-2 gap-1 text-[10px] mb-2">
          <div class="bg-pink-50 border border-pink-100 rounded px-1.5 py-0.5 flex items-center justify-between">
            <span class="text-pink-700 font-semibold">👩 Mujeres:</span>
            <span class="font-bold text-pink-900">${Number(p.mujeres ?? 0).toLocaleString('es-CO')}</span>
          </div>
          <div class="bg-blue-50 border border-blue-100 rounded px-1.5 py-0.5 flex items-center justify-between">
            <span class="text-blue-700 font-semibold">👨 Hombres:</span>
            <span class="font-bold text-blue-900">${Number(p.hombres ?? 0).toLocaleString('es-CO')}</span>
          </div>
        </div>

        <button
          onclick="window.dispatchEvent(new CustomEvent('abrir-puesto-mapa', { detail: ${p.id} }))"
          class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs py-1.5 px-3 rounded-lg shadow-xs transition"
        >
          Ver Ficha Técnica 360° →
        </button>
      </div>
    `
    marker.bindPopup(popupHtml, { maxWidth: 280 })
    marker.on('click', () => {
      emit('click-puesto', p)
    })

    clusterLayer.addLayer(marker)
  })

  map.addLayer(clusterLayer)
}

function zoomMunicipio(municipio) {
  if (!map || !municipio) return

  let bounds = null
  const nomBuscado = norm(municipio.nombre)

  // 1. Base de encuadre: el polígono oficial completo del municipio
  if (caldas && caldas.features) {
    const feat = caldas.features.find(f =>
      norm(f.properties.nombre) === nomBuscado ||
      norm(f.properties.nombre_upper) === nomBuscado ||
      f.properties.codigo_divipola === municipio.codigo_divipola
    )
    if (feat) {
      bounds = L.geoJSON(feat).getBounds()
    }
  }

  // 2. Extender bounds con los puestos válidos de ESTE municipio (por si alguno está en el límite)
  if (props.puestos && props.puestos.length > 0) {
    const pts = props.puestos
      .filter(p => p.latitud && p.longitud && (norm(p.municipio) === nomBuscado || Number(p.territorio_id) === Number(municipio.id)))
      .map(p => [+p.latitud, +p.longitud])
    if (pts.length > 0) {
      const puestosBounds = L.latLngBounds(pts)
      bounds = bounds ? bounds.extend(puestosBounds) : puestosBounds
    }
  }

  if (bounds && bounds.isValid()) {
    map.fitBounds(bounds, {
      paddingTopLeft: [35, 70],
      paddingBottomRight: [35, 35],
      maxZoom: 15,
      animate: true,
      duration: 0.9,
    })
    return
  }

  // 3. Fallback por centroide si está disponible
  if (municipio.centroide_lat && municipio.centroide_lng) {
    map.flyTo([+municipio.centroide_lat, +municipio.centroide_lng], 13, { duration: 1 })
  }
}

/* ── Watchers ──────────────────────────────────────────────── */
watch(() => props.hijos, (nuevosHijos) => {
  if (esDepartamento.value && nuevosHijos && nuevosHijos.length) {
    municipiosRaizCache.value = nuevosHijos
  }
  renderMunicipios()
}, { deep: false, immediate: true })

watch(() => props.puestos, (nuevosPuestos) => {
  renderPuestos()
  if (!esDepartamento.value && props.territorioActual?.tipo === 'municipio' && nuevosPuestos && nuevosPuestos.length > 0 && !comunaFiltro.value) {
    zoomMunicipio(props.territorioActual)
  }
}, { deep: false })

watch(() => props.territorioActual, t => {
  if (!t || !map) return
  comunaFiltro.value = null
  mostrarTodosPuestos.value = true
  renderMunicipios()

  if (t.tipo === 'municipio') {
    zoomMunicipio(t)
    renderPuestos()
  } else if (t.tipo === 'departamento') {
    clusterLayer?.remove()
    puestosVisiblesCount.value = 0
    try {
      if (geojsonLayer) map.fitBounds(geojsonLayer.getBounds(), { padding: [15, 15], animate: true })
    } catch {}
  }
})

watch(() => props.panelOpen, () => {
  setTimeout(() => {
    map?.invalidateSize()
  }, 250)
})

defineExpose({
  flyToCoords: (lat, lng, zoom = 15) => {
    map?.flyTo([lat, lng], zoom, { duration: 1.5 })
  }
})
</script>

<style>
.custom-pin-icon, .custom-cluster-icon, .marker-cluster {
  background: transparent !important;
  border: none !important;
  box-shadow: none !important;
}
.marker-cluster div {
  background: transparent !important;
  border: none !important;
}
.custom-leaflet-tooltip {
  padding: 0 !important;
  border-radius: 14px !important;
  box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15) !important;
  border: 1px solid #e5e7eb !important;
  background: white !important;
  overflow: hidden !important;
}
.leaflet-popup-content-wrapper {
  border-radius: 16px !important;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2) !important;
  padding: 0 !important;
  overflow: hidden !important;
}
.leaflet-popup-content {
  margin: 0 !important;
  line-height: normal !important;
}
.scrollbar-none::-webkit-scrollbar {
  display: none;
}
.scrollbar-none {
  -ms-overflow-style: none;
  scrollbar-width: none;
}
.dark-map .leaflet-tile-pane {
  filter: brightness(0.95);
}
.fade-slide-enter-active,
.fade-slide-leave-active {
  transition: all 0.25s ease;
}
.fade-slide-enter-from,
.fade-slide-leave-to {
  opacity: 0;
  transform: translateY(-8px) scale(0.97);
}
@keyframes bounce-short {
  0%, 100% { transform: translate(-50%, 0); }
  50% { transform: translate(-50%, -4px); }
}
.animate-bounce-short {
  animation: bounce-short 2s infinite ease-in-out;
}
</style>
