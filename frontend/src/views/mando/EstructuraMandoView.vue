<template>
  <div class="min-h-full bg-slate-100 flex flex-col">
    <!-- ── Encabezado Ejecutivo: Estructura de Mando y Directorio de Líderes ── -->
    <div class="bg-slate-900 text-white px-6 py-4 border-b border-slate-800 shadow-md">
      <div class="max-w-[1800px] mx-auto flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
          <div class="flex items-center gap-2.5">
            <span class="px-2.5 py-0.5 rounded-md bg-blue-500/20 border border-blue-400/30 text-blue-300 text-[11px] font-black uppercase tracking-wider">
              Cadena de Mando · Centro Sur
            </span>
            <span class="text-xs text-slate-400 font-medium">
              Control de Responsables por Municipio, Comuna, Puesto y Mesa
            </span>
          </div>
          <h1 class="text-xl font-black tracking-tight text-white mt-1">
            Directorio de Líderes, Asignación de Sectores y Balance de Trabajo
          </h1>
        </div>

        <!-- Selector de Nivel Jerárquico + Botón Nuevo Responsable -->
        <div class="flex flex-wrap items-center gap-2.5">
          <div class="inline-flex bg-slate-800 p-1 rounded-xl border border-slate-700">
            <button
              type="button"
              class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-2 cursor-pointer"
              :class="tabActiva === 'municipios'
                ? 'bg-blue-600 text-white shadow-sm'
                : 'text-slate-300 hover:text-white hover:bg-slate-700/60'"
              @click="tabActiva = 'municipios'"
            >
              <span>🏛️</span>
              <span>Municipios (5)</span>
            </button>

            <button
              type="button"
              class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-2 cursor-pointer"
              :class="tabActiva === 'comunas'
                ? 'bg-blue-600 text-white shadow-sm'
                : 'text-slate-300 hover:text-white hover:bg-slate-700/60'"
              @click="tabActiva = 'comunas'"
            >
              <span>🏘️</span>
              <span>Comunas y Zonas ({{ balanceComunas.length }})</span>
            </button>

            <button
              type="button"
              class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-2 cursor-pointer"
              :class="tabActiva === 'puestos'
                ? 'bg-blue-600 text-white shadow-sm'
                : 'text-slate-300 hover:text-white hover:bg-slate-700/60'"
              @click="tabActiva = 'puestos'"
            >
              <span>📍</span>
              <span>Puestos de Votación ({{ puestosFiltrados.length }})</span>
            </button>

            <button
              type="button"
              class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-2 cursor-pointer"
              :class="tabActiva === 'mesas'
                ? 'bg-blue-600 text-white shadow-sm'
                : 'text-slate-300 hover:text-white hover:bg-slate-700/60'"
              @click="tabActiva = 'mesas'"
            >
              <span>🗳️</span>
              <span>Mesas y Testigos ({{ responsablesMesas.length }})</span>
            </button>

            <button
              type="button"
              class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-2 cursor-pointer"
              :class="tabActiva === 'lideres'
                ? 'bg-emerald-600 text-white shadow-sm'
                : 'text-emerald-300 hover:text-white hover:bg-slate-700/60'"
              @click="tabActiva = 'lideres'"
            >
              <span>👥</span>
              <span>Por Líder ({{ lideresAgrupados.length }})</span>
            </button>
          </div>

          <button
            type="button"
            class="bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold px-4 py-2 rounded-xl flex items-center gap-2 transition shadow-sm cursor-pointer"
            @click="abrirModalAsignar({ nivel: tabActiva === 'municipios' ? 'municipio' : tabActiva === 'comunas' ? 'comuna' : tabActiva === 'mesas' ? 'mesa' : 'puesto' })"
          >
            <span>⚡</span>
            <span>Asignación Rápida / Masiva</span>
          </button>
        </div>
      </div>
    </div>

    <!-- ── Contenido Principal ──────────────────────────────────── -->
    <div class="max-w-[1800px] w-full mx-auto px-6 py-5 space-y-5 flex-1 flex flex-col">

      <!-- 1. TARJETAS DE COBERTURA DE MANDO Y BALANCE GLOBAL -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Censo vs Base de Datos</span>
            <span class="text-xs font-black px-2 py-0.5 rounded-full bg-blue-50 text-blue-700">{{ resumenGlobal.pctCenso }}% censo</span>
          </div>
          <p class="text-2xl font-black text-slate-900 mt-2">
            {{ resumenGlobal.simpatizantes.toLocaleString('es-CO') }}
            <span class="text-sm font-semibold text-slate-400">/ {{ resumenGlobal.censo.toLocaleString('es-CO') }}</span>
          </p>
          <p class="text-xs text-slate-500 mt-1">
            Simpatizantes frente al censo total habilitado
          </p>
        </div>

        <div class="bg-white rounded-2xl border border-amber-200 p-4 shadow-xs">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-amber-700">Trabajo por Hacer (Brecha)</span>
            <span class="text-xs font-black px-2 py-0.5 rounded-full bg-amber-50 text-amber-800">{{ resumenGlobal.pctMeta }}% de la meta</span>
          </div>
          <p class="text-2xl font-black text-amber-900 mt-2">
            Faltan {{ resumenGlobal.faltantes.toLocaleString('es-CO') }}
          </p>
          <p class="text-xs text-slate-500 mt-1">
            Para alcanzar la meta operativa de <strong>{{ resumenGlobal.meta.toLocaleString('es-CO') }}</strong> simpatizantes
          </p>
        </div>

        <div class="bg-white rounded-2xl border border-rose-200 p-4 shadow-xs">
          <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-rose-700">Puestos Críticos (Prioridad)</span>
            <span class="text-xs font-black px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 whitespace-nowrap flex-shrink-0">🔴 Meter trabajo</span>
          </div>
          <p class="text-2xl font-black text-rose-900 mt-2">
            {{ resumenGlobal.puestosCriticos }} <span class="text-sm font-semibold text-slate-400">de {{ mapa.puestos.length }} puestos</span>
          </p>
          <p class="text-xs text-slate-500 mt-1">
            Con menos del 35% de su meta cumplida
          </p>
        </div>

        <div class="bg-white rounded-2xl border border-indigo-200 p-4 shadow-xs">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-indigo-700">Comunas con Líder</span>
            <span class="text-xs font-black px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700">
              {{ resumenGlobal.comunasCubiertas }} / {{ balanceComunas.length }}
            </span>
          </div>
          <p class="text-2xl font-black text-indigo-950 mt-2">
            {{ balanceComunas.length ? Math.round((resumenGlobal.comunasCubiertas / balanceComunas.length) * 100) : 0 }}%
          </p>
          <p class="text-xs text-slate-500 mt-1">
            Comunas y corregimientos con responsable asignado
          </p>
        </div>

        <div class="bg-white rounded-2xl border border-emerald-200 p-4 shadow-xs">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700">Líderes en Directorio</span>
            <span class="text-xs font-black px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700">📞 Activos</span>
          </div>
          <p class="text-2xl font-black text-emerald-900 mt-2">
            {{ listaResponsables.length }}
          </p>
          <p class="text-xs text-slate-500 mt-1">
            Coordinadores, jefes de puesto y testigos listos para llamar
          </p>
        </div>
      </div>

      <!-- 2. BARRA DE FILTROS Y SEGMENTACIÓN -->
      <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5">
          <span class="text-xs font-extrabold uppercase tracking-wider text-slate-400 mr-2">Municipio:</span>
          <button
            type="button"
            class="px-3 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer border"
            :class="!filtroMunicipio
              ? 'bg-slate-900 text-white border-slate-900'
              : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
            @click="filtroMunicipio = ''"
          >
            Todos Centro Sur
          </button>
          <button
            v-for="m in MUNICIPIOS_META"
            :key="m.key"
            type="button"
            class="px-3 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer border flex items-center gap-1.5"
            :class="filtroMunicipio === m.key
              ? 'bg-blue-600 text-white border-blue-600'
              : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'"
            @click="filtroMunicipio = filtroMunicipio === m.key ? '' : m.key"
          >
            <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: m.color }" />
            <span>{{ m.label }}</span>
          </button>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 flex-1 max-w-xl">
          <select
            v-if="tabActiva === 'puestos'"
            v-model="filtroDiagnostico"
            class="bg-slate-50 border border-slate-300 text-slate-800 text-xs font-semibold rounded-xl px-3 py-2 outline-none focus:border-blue-500"
          >
            <option value="">Todos los niveles de avance</option>
            <option value="critico">🔴 Críticos (Meter trabajo urgente)</option>
            <option value="progreso">🟡 En Desarrollo (Reforzar)</option>
            <option value="consolidado">🟢 Consolidados (Buen ritmo)</option>
            <option value="sin_lider">⚠️ Sin Jefe de Puesto Asignado</option>
          </select>

          <input
            v-model="busqueda"
            type="search"
            placeholder="🔍 Buscar sector, colegio, comuna, nombre de líder o teléfono..."
            class="flex-1 bg-slate-50 border border-slate-300 text-slate-900 placeholder-slate-400 text-xs rounded-xl px-3.5 py-2 outline-none focus:border-blue-500 focus:bg-white"
          />
        </div>
      </div>

      <!-- =========================================================
           TAB 1: COORDINADORES MUNICIPALES Y BALANCE POR MUNICIPIO
           ========================================================= -->
      <div v-if="tabActiva === 'municipios'" class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-5">
        <div
          v-for="m in balanceMunicipios"
          :key="m.key"
          class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden flex flex-col justify-between"
        >
          <div>
            <!-- Cabecera del Municipio -->
            <div class="p-4 border-b border-slate-100 flex items-start justify-between gap-3 bg-slate-50/60">
              <div class="flex items-center gap-2.5">
                <span class="w-3.5 h-3.5 rounded-full flex-shrink-0 shadow-xs" :style="{ backgroundColor: m.color }" />
                <div>
                  <h3 class="text-base font-black text-slate-900 leading-tight">{{ m.label }}</h3>
                  <p class="text-xs text-slate-500">{{ m.puestos }} puestos · {{ m.mesas.toLocaleString('es-CO') }} mesas</p>
                </div>
              </div>
              <span
                class="px-2.5 py-1 rounded-full text-[11px] font-black"
                :class="m.pctMeta >= 75 ? 'bg-emerald-100 text-emerald-800' : m.pctMeta >= 35 ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800'"
              >
                {{ m.pctMeta >= 75 ? '🟢 Buen Ritmo' : m.pctMeta >= 35 ? '🟡 Reforzar Trabajo' : '🔴 Meterle Trabajo' }}
              </span>
            </div>

            <!-- Bloque de Balance Electoral (Censo, Mujeres, Hombres vs Nuestra Base de Datos) -->
            <div class="p-4 space-y-3">
              <!-- Fila 1: Población Electoral en 3 columnas separadas (Mujeres | Hombres | Total Censo) -->
              <div class="grid grid-cols-3 gap-2 text-center">
                <div class="bg-pink-50/70 border border-pink-200/80 rounded-xl p-2.5">
                  <p class="text-[10px] font-extrabold uppercase text-pink-700">👩 Mujeres</p>
                  <p class="text-sm font-black text-pink-900 mt-0.5 font-mono">{{ m.mujeres.toLocaleString('es-CO') }}</p>
                </div>
                <div class="bg-blue-50/70 border border-blue-200/80 rounded-xl p-2.5">
                  <p class="text-[10px] font-extrabold uppercase text-blue-700">👨 Hombres</p>
                  <p class="text-sm font-black text-blue-900 mt-0.5 font-mono">{{ m.hombres.toLocaleString('es-CO') }}</p>
                </div>
                <div class="bg-amber-50/80 border border-amber-200/90 rounded-xl p-2.5">
                  <p class="text-[10px] font-extrabold uppercase text-amber-800">📋 Total Censo</p>
                  <p class="text-sm font-black text-slate-900 mt-0.5 font-mono">{{ m.censo.toLocaleString('es-CO') }}</p>
                </div>
              </div>

              <!-- Fila 2: Nuestra Base de Datos vs Meta y Brecha -->
              <div class="grid grid-cols-2 gap-2 text-center bg-slate-50 rounded-xl p-3 border border-slate-100">
                <div class="border-r border-slate-200 pr-2">
                  <p class="text-[10px] font-bold uppercase text-blue-600">En Nuestra BD</p>
                  <p class="text-lg font-black text-blue-700 mt-0.5 font-mono">{{ m.simpatizantes.toLocaleString('es-CO') }}</p>
                  <p class="text-[10px] text-emerald-700 font-semibold">{{ m.pctCenso }}% del censo</p>
                </div>
                <div class="pl-2">
                  <p class="text-[10px] font-bold uppercase text-amber-700">Meta / Trabajo</p>
                  <form
                    v-if="editandoMetaMuniKey === m.key"
                    class="mt-1 flex items-center justify-center gap-1"
                    @submit.prevent="guardarMetaMunicipioInline(m)"
                  >
                    <input
                      v-model.number="metaMuniValor"
                      type="number"
                      min="1"
                      max="500000"
                      class="w-20 px-1.5 py-0.5 text-xs font-mono font-bold text-right border border-blue-400 rounded bg-white focus:outline-none focus:ring-1 focus:ring-blue-500"
                      autofocus
                    />
                    <button
                      type="submit"
                      :disabled="guardandoMetaInline"
                      class="px-1.5 py-0.5 text-[10px] font-bold bg-blue-600 text-white rounded hover:bg-blue-700 disabled:opacity-50 cursor-pointer"
                    >✓</button>
                    <button
                      type="button"
                      class="px-1.5 py-0.5 text-[10px] font-bold bg-slate-200 text-slate-700 rounded hover:bg-slate-300 cursor-pointer"
                      @click="editandoMetaMuniKey = null"
                    >✕</button>
                  </form>
                  <div v-else class="flex items-center justify-center gap-1 mt-0.5">
                    <p class="text-sm font-black text-slate-900 font-mono">Meta: {{ m.meta.toLocaleString('es-CO') }}</p>
                    <button
                      v-if="m.territorio_id"
                      type="button"
                      title="Cambiar meta de este municipio"
                      class="px-1 py-0.5 rounded hover:bg-blue-100 text-blue-600 text-[11px] transition cursor-pointer"
                      @click="iniciarEdicionMetaMunicipio(m)"
                    >✏️</button>
                  </div>
                  <p class="text-[11px] font-black text-rose-600">Faltan {{ m.faltantes.toLocaleString('es-CO') }}</p>
                </div>
              </div>

              <!-- Barra de progreso de la Meta Municipal -->
              <div class="space-y-1">
                <div class="flex items-center justify-between text-xs">
                  <span class="font-bold text-slate-600">Avance hacia la meta del municipio:</span>
                  <span class="font-black text-blue-700">{{ m.pctMeta }}% ({{ m.simpatizantes }} / {{ m.meta }})</span>
                </div>
                <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                  <div
                    class="h-full rounded-full transition-all duration-500"
                    :class="m.pctMeta >= 75 ? 'bg-emerald-500' : m.pctMeta >= 35 ? 'bg-blue-600' : 'bg-rose-500'"
                    :style="{ width: Math.max(4, m.pctMeta) + '%' }"
                  />
                </div>
              </div>

              <!-- Tarjeta del Coordinador Municipal a Cargo -->
              <div class="pt-2 border-t border-slate-100">
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-2">
                  👤 Coordinador Municipal Responsable (A quién llamar)
                </p>

                <div v-if="m.responsable" class="bg-blue-50/60 border border-blue-200/80 rounded-xl p-3 space-y-2">
                  <div class="flex items-start justify-between gap-2">
                    <div>
                      <p class="text-sm font-black text-slate-900">{{ m.responsable.nombre }}</p>
                      <p class="text-xs text-blue-700 font-semibold">{{ m.responsable.cargo || 'Coordinador Municipal' }}</p>
                      <p v-if="m.responsable.notas" class="text-[11px] text-slate-600 mt-1">{{ m.responsable.notas }}</p>
                    </div>
                    <button
                      type="button"
                      class="text-xs font-bold text-slate-500 hover:text-blue-700 px-2 py-1 rounded-lg hover:bg-white transition cursor-pointer"
                      @click="abrirModalEditar(m.responsable)"
                    >
                      ✏️ Editar
                    </button>
                  </div>

                  <div class="flex flex-wrap items-center gap-2 pt-1">
                    <a
                      :href="`tel:${m.responsable.telefono}`"
                      class="flex-1 bg-white hover:bg-slate-50 text-slate-800 border border-slate-300 font-bold text-xs py-1.5 px-3 rounded-lg flex items-center justify-center gap-1.5 transition shadow-2xs"
                    >
                      <span>📞</span>
                      <span>{{ m.responsable.telefono }}</span>
                    </a>
                    <a
                      :href="generarLinkWhatsApp(m.responsable, `el municipio de ${m.label}`)"
                      target="_blank"
                      rel="noopener"
                      class="flex-1 bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs py-1.5 px-3 rounded-lg flex items-center justify-center gap-1.5 transition shadow-2xs"
                    >
                      <span>💬</span>
                      <span>Pedir Reporte WhatsApp</span>
                    </a>
                  </div>
                </div>

                <div v-else class="bg-rose-50/60 border border-dashed border-rose-300 rounded-xl p-3 flex items-center justify-between">
                  <span class="text-xs font-bold text-rose-700">⚠️ Sin Coordinador Municipal asignado</span>
                  <button
                    type="button"
                    class="bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold px-3 py-1.5 rounded-lg transition cursor-pointer"
                    @click="abrirModalAsignar({ nivel: 'municipio', municipio: m.key, cargo: `Coordinador Municipal ${m.label}`, meta_votos: m.meta })"
                  >
                    ➕ Asignar Ahora
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Footer de navegación rápida a sus comunas y puestos -->
          <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-100 flex items-center justify-between text-xs">
            <button
              type="button"
              class="font-bold text-blue-600 hover:text-blue-800 cursor-pointer"
              @click="filtroMunicipio = m.key; tabActiva = 'comunas'"
            >
              🏘️ Ver sus comunas →
            </button>
            <button
              type="button"
              class="font-bold text-slate-700 hover:text-blue-700 cursor-pointer"
              @click="filtroMunicipio = m.key; tabActiva = 'puestos'"
            >
              📍 Ver sus {{ m.puestos }} puestos →
            </button>
          </div>
        </div>
      </div>

      <!-- =========================================================
           TAB 2: LÍDERES DE COMUNA / CORREGIMIENTO Y BALANCE
           ========================================================= -->
      <div v-else-if="tabActiva === 'comunas'" class="space-y-3">
        <!-- Barra de Acción Masiva cuando hay comunas seleccionadas con checkbox -->
        <div
          v-if="comunasSeleccionadas.length > 0"
          class="bg-slate-900 text-white px-4 py-3 rounded-2xl shadow-lg flex flex-wrap items-center justify-between gap-3 border border-emerald-500/40"
        >
          <div class="flex items-center gap-2.5 text-xs">
            <span class="px-2.5 py-1 rounded-full bg-emerald-500 text-slate-950 font-black">
              ✓ {{ comunasSeleccionadas.length }} comunas / zonas seleccionadas
            </span>
            <span class="text-slate-300">
              Puedes asignarles un mismo líder o coordinador en un solo paso:
            </span>
          </div>
          <div class="flex items-center gap-2">
            <button
              type="button"
              class="bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-xs px-4 py-2 rounded-xl transition cursor-pointer shadow-xs"
              @click="abrirModalMasivoComunas"
            >
              👤 Asignar Líder a las {{ comunasSeleccionadas.length }} Comunas Seleccionadas
            </button>
            <button
              type="button"
              class="bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold px-3 py-2 rounded-xl transition cursor-pointer"
              @click="comunasSeleccionadas = []"
            >
              ✕ Limpiar selección
            </button>
          </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full border-collapse text-xs">
              <thead class="bg-slate-800 text-white uppercase tracking-wider font-extrabold text-[11px]">
                <tr>
                  <th class="border-r border-slate-700 px-2.5 py-3 text-center w-10">
                    <input
                      type="checkbox"
                      :checked="todasComunasSeleccionadas"
                      class="w-4 h-4 rounded accent-emerald-500 cursor-pointer"
                      title="Seleccionar todas las comunas visibles"
                      @change="toggleTodasComunas"
                    />
                  </th>
                  <th class="border-r border-slate-700 px-3.5 py-3 text-left">Municipio</th>
                  <th class="border-r border-slate-700 px-3.5 py-3 text-left">Comuna / Corregimiento / Zona</th>
                  <th class="border-r border-slate-700 px-2.5 py-3 text-right">Puestos</th>
                  <th class="border-r border-slate-700 px-3 py-3 text-right text-pink-200 whitespace-nowrap">👩 Mujeres</th>
                  <th class="border-r border-slate-700 px-3 py-3 text-right text-blue-200 whitespace-nowrap">👨 Hombres</th>
                  <th class="border-r border-slate-700 px-3 py-3 text-right bg-amber-500/20 text-amber-200 whitespace-nowrap">Total Censo</th>
                  <th class="border-r border-slate-700 px-3 py-3 text-right bg-blue-500/20 text-cyan-200 whitespace-nowrap">Nuestros Simp.</th>
                  <th class="border-r border-slate-700 px-3 py-3 text-right whitespace-nowrap">Meta Sector</th>
                  <th class="border-r border-slate-700 px-3 py-3 text-right text-amber-200 whitespace-nowrap">Faltan (Brecha)</th>
                  <th class="border-r border-slate-700 px-3.5 py-3 text-center">Diagnóstico de Trabajo</th>
                  <th class="border-r border-slate-700 px-4 py-3 text-left min-w-[230px]">👤 Líder de Comuna / Zona</th>
                  <th class="px-3.5 py-3 text-center">Contacto y Gestión</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-200">
                <tr
                  v-for="(c, idx) in balanceComunasFiltradas"
                  :key="c.key"
                  class="hover:bg-blue-50/60 transition-colors"
                  :class="comunasSeleccionadas.includes(c.key) ? 'bg-emerald-50/70' : (idx % 2 === 1 ? 'bg-slate-50/60' : 'bg-white')"
                >
                  <td class="border-r border-slate-200 px-2.5 py-2.5 text-center">
                    <input
                      v-model="comunasSeleccionadas"
                      type="checkbox"
                      :value="c.key"
                      class="w-4 h-4 rounded accent-emerald-600 cursor-pointer"
                    />
                  </td>
                  <td class="border-r border-slate-200 px-3.5 py-2.5 font-extrabold text-slate-800 whitespace-nowrap">
                    {{ c.municipio }}
                  </td>
                <td class="border-r border-slate-200 px-3.5 py-2.5 font-bold text-slate-900">
                  {{ c.comuna }}
                </td>
                <td class="border-r border-slate-200 px-2.5 py-2.5 text-right font-mono font-bold text-slate-700 whitespace-nowrap">
                  {{ c.puestos }}
                </td>
                <td class="border-r border-slate-200 px-3 py-2.5 text-right font-mono font-semibold text-pink-800 bg-pink-50/30 whitespace-nowrap">
                  {{ c.mujeres.toLocaleString('es-CO') }}
                </td>
                <td class="border-r border-slate-200 px-3 py-2.5 text-right font-mono font-semibold text-blue-800 bg-blue-50/30 whitespace-nowrap">
                  {{ c.hombres.toLocaleString('es-CO') }}
                </td>
                <td class="border-r border-slate-200 px-3 py-2.5 text-right font-mono font-black text-slate-900 bg-amber-50/40 whitespace-nowrap">
                  {{ c.censo.toLocaleString('es-CO') }}
                </td>
                <td class="border-r border-slate-200 px-3 py-2.5 text-right font-mono font-black text-blue-700 bg-blue-50/40 text-sm whitespace-nowrap">
                  {{ c.simpatizantes.toLocaleString('es-CO') }}
                  <span class="block text-[10px] font-semibold text-slate-500">{{ c.pctCenso }}% del censo</span>
                </td>
                <td class="border-r border-slate-200 px-3 py-2.5 text-right font-mono font-bold text-slate-800">
                  {{ c.meta.toLocaleString('es-CO') }}
                </td>
                <td class="border-r border-slate-200 px-3 py-2.5 text-right font-mono font-black text-rose-700">
                  {{ c.faltantes > 0 ? `Faltan ${c.faltantes.toLocaleString('es-CO')}` : '✓ Cumplida' }}
                </td>
                <td class="border-r border-slate-200 px-3.5 py-2.5">
                  <div class="flex flex-col gap-1">
                    <div class="flex items-center justify-between text-[10px] font-bold">
                      <span :class="c.pctMeta >= 75 ? 'text-emerald-700' : c.pctMeta >= 35 ? 'text-amber-700' : 'text-rose-700'">
                        {{ c.pctMeta >= 75 ? '🟢 Consolidado' : c.pctMeta >= 35 ? '🟡 Reforzar' : '🔴 Meter Trabajo' }}
                      </span>
                      <span class="font-mono text-slate-700">{{ c.pctMeta }}%</span>
                    </div>
                    <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
                      <div
                        class="h-full rounded-full"
                        :class="c.pctMeta >= 75 ? 'bg-emerald-500' : c.pctMeta >= 35 ? 'bg-amber-500' : 'bg-rose-500'"
                        :style="{ width: Math.max(5, c.pctMeta) + '%' }"
                      />
                    </div>
                  </div>
                </td>
                <td class="border-r border-slate-200 px-4 py-2.5">
                  <div v-if="c.responsable">
                    <p class="font-black text-slate-900">{{ c.responsable.nombre }}</p>
                    <p class="text-[11px] text-slate-500 font-mono">📞 {{ c.responsable.telefono }}</p>
                  </div>
                  <span v-else class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 font-bold text-[11px]">
                    ⚠️ Sin líder asignado
                  </span>
                </td>
                <td class="px-3.5 py-2.5 text-center whitespace-nowrap">
                  <div v-if="c.responsable" class="inline-flex items-center gap-1.5">
                    <a
                      :href="`tel:${c.responsable.telefono}`"
                      class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-[11px] transition"
                      title="Llamar por teléfono"
                    >
                      📞 Llamar
                    </a>
                    <a
                      :href="generarLinkWhatsApp(c.responsable, `la comuna/zona ${c.comuna} (${c.municipio})`)"
                      target="_blank"
                      rel="noopener"
                      class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-[11px] transition"
                      title="Solicitar información por WhatsApp"
                    >
                      💬 WhatsApp
                    </a>
                    <button
                      type="button"
                      class="px-2 py-1 rounded-lg text-slate-500 hover:text-blue-700 hover:bg-blue-50 font-bold text-[11px] cursor-pointer"
                      @click="abrirModalEditar(c.responsable)"
                    >
                      ✏️
                    </button>
                  </div>
                  <button
                    v-else
                    type="button"
                    class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-[11px] transition cursor-pointer shadow-2xs"
                    @click="abrirModalAsignar({ nivel: 'comuna', municipio: c.municipio, comuna: c.comuna, cargo: `Líder ${c.comuna}`, meta_votos: c.meta })"
                  >
                    ➕ Asignar Líder
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
          </div>
        </div>
      </div>

      <!-- =========================================================
           TAB 3: BALANCE Y JEFE DE CADA PUESTO DE VOTACIÓN (137)
           ========================================================= -->
      <div v-else-if="tabActiva === 'puestos'" class="space-y-3">
        <!-- Barra de Acción Masiva cuando hay puestos seleccionados con checkbox -->
        <div
          v-if="puestosSeleccionadosIds.length > 0"
          class="bg-slate-900 text-white px-4 py-3 rounded-2xl shadow-lg flex flex-wrap items-center justify-between gap-3 border border-emerald-500/40"
        >
          <div class="flex items-center gap-2.5 text-xs">
            <span class="px-2.5 py-1 rounded-full bg-emerald-500 text-slate-950 font-black">
              ✓ {{ puestosSeleccionadosIds.length }} puestos de votación seleccionados
            </span>
            <span class="text-slate-300">
              Asígnalos todos al mismo líder o coordinador en un solo clic:
            </span>
          </div>
          <div class="flex items-center gap-2">
            <button
              type="button"
              class="bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-xs px-4 py-2 rounded-xl transition cursor-pointer shadow-xs"
              @click="abrirModalMasivoPuestos"
            >
              👤 Asignar Líder a los {{ puestosSeleccionadosIds.length }} Puestos Seleccionados
            </button>
            <button
              type="button"
              class="bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold px-3 py-2 rounded-xl transition cursor-pointer"
              @click="puestosSeleccionadosIds = []"
            >
              ✕ Limpiar selección
            </button>
          </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full border-collapse text-xs">
              <thead class="bg-slate-800 text-white uppercase tracking-wider font-extrabold text-[11px]">
                <tr>
                  <th class="border-r border-slate-700 px-2.5 py-3 text-center w-10">
                    <input
                      type="checkbox"
                      :checked="todosPuestosSeleccionados"
                      class="w-4 h-4 rounded accent-emerald-500 cursor-pointer"
                      title="Seleccionar todos los puestos visibles en la tabla"
                      @change="toggleTodosPuestos"
                    />
                  </th>
                  <th class="border-r border-slate-700 px-3 py-3 text-left">Municipio</th>
                  <th class="border-r border-slate-700 px-3.5 py-3 text-left min-w-[230px]">Puesto de Votación</th>
                  <th class="border-r border-slate-700 px-3 py-3 text-left">Comuna / Zona</th>
                  <th class="border-r border-slate-700 px-2 py-3 text-center">Mesas</th>
                  <th class="border-r border-slate-700 px-3 py-3 text-right text-pink-200 whitespace-nowrap">👩 Mujeres</th>
                  <th class="border-r border-slate-700 px-3 py-3 text-right text-blue-200 whitespace-nowrap">👨 Hombres</th>
                  <th class="border-r border-slate-700 px-3 py-3 text-right bg-amber-500/20 text-amber-200 whitespace-nowrap">Total Censo</th>
                  <th class="border-r border-slate-700 px-3 py-3 text-right bg-blue-500/20 text-cyan-200 whitespace-nowrap">Nuestros Simp. (BD)</th>
                  <th class="border-r border-slate-700 px-2.5 py-3 text-right whitespace-nowrap">Meta Puesto</th>
                  <th class="border-r border-slate-700 px-3 py-3 text-right text-rose-200 whitespace-nowrap">Faltan (Trabajo)</th>
                  <th class="border-r border-slate-700 px-3.5 py-3 text-center min-w-[160px]">Estado de Avance</th>
                  <th class="border-r border-slate-700 px-3.5 py-3 text-left min-w-[220px]">👤 Jefe de Puesto Asignado</th>
                  <th class="px-3.5 py-3 text-center">Llamar / Acciones</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-200">
                <tr
                  v-for="(p, idx) in puestosFiltrados"
                  :key="p.id"
                  class="hover:bg-blue-50/60 transition-colors"
                  :class="puestosSeleccionadosIds.includes(p.id) ? 'bg-emerald-50/70' : (idx % 2 === 1 ? 'bg-slate-50/60' : 'bg-white')"
                >
                  <td class="border-r border-slate-200 px-2.5 py-2.5 text-center">
                    <input
                      v-model="puestosSeleccionadosIds"
                      type="checkbox"
                      :value="p.id"
                      class="w-4 h-4 rounded accent-emerald-600 cursor-pointer"
                    />
                  </td>
                  <td class="border-r border-slate-200 px-3 py-2.5 font-extrabold text-slate-800 whitespace-nowrap">
                    {{ p.municipio }}
                  </td>
                <td class="border-r border-slate-200 px-3.5 py-2.5">
                  <p class="font-bold text-slate-900">{{ p.nombre }}</p>
                  <p class="text-[11px] text-slate-500">{{ p.codigo }} · {{ p.direccion }}</p>
                </td>
                <td class="border-r border-slate-200 px-3 py-2.5 text-slate-700 font-medium">
                  {{ p.comuna || 'CABECERA' }}
                </td>
                <td class="border-r border-slate-200 px-2 py-2.5 text-center font-mono font-bold text-slate-800 whitespace-nowrap">
                  {{ p.total_mesas }}
                </td>
                <td class="border-r border-slate-200 px-3 py-2.5 text-right font-mono font-semibold text-pink-800 bg-pink-50/30 whitespace-nowrap">
                  {{ Number(p.mujeres || 0).toLocaleString('es-CO') }}
                </td>
                <td class="border-r border-slate-200 px-3 py-2.5 text-right font-mono font-semibold text-blue-800 bg-blue-50/30 whitespace-nowrap">
                  {{ Number(p.hombres || 0).toLocaleString('es-CO') }}
                </td>
                <td class="border-r border-slate-200 px-3 py-2.5 text-right font-mono font-black text-slate-900 bg-amber-50/40 whitespace-nowrap">
                  {{ Number(p.censo_total || 0).toLocaleString('es-CO') }}
                </td>
                <td class="border-r border-slate-200 px-3 py-2.5 text-right font-mono font-black text-blue-700 bg-blue-50/40 text-sm whitespace-nowrap">
                  {{ p.conteo }}
                  <span class="block text-[10px] font-semibold text-slate-500">{{ p.pctCenso }}% del censo</span>
                </td>
                <td class="border-r border-slate-200 px-2.5 py-2.5 text-right font-mono font-bold text-slate-800 whitespace-nowrap">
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
                      :disabled="guardandoMetaInline"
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
                    <span>{{ p.meta }}</span>
                    <span class="text-[10px] opacity-40 group-hover:opacity-100">✏️</span>
                  </button>
                </td>
                <td class="border-r border-slate-200 px-3 py-2.5 text-right font-mono font-black whitespace-nowrap" :class="p.faltantes > 0 ? 'text-rose-700' : 'text-emerald-700'">
                  {{ p.faltantes > 0 ? `Faltan ${p.faltantes}` : '✓ Meta lograda' }}
                </td>
                <td class="border-r border-slate-200 px-3.5 py-2.5">
                  <div class="flex flex-col gap-1">
                    <div class="flex items-center justify-between text-[10px] font-bold">
                      <span :class="p.pctMeta >= 75 ? 'text-emerald-700' : p.pctMeta >= 35 ? 'text-amber-700' : 'text-rose-700'">
                        {{ p.pctMeta >= 75 ? '🟢 Buen ritmo' : p.pctMeta >= 35 ? '🟡 Reforzar' : '🔴 Meter trabajo' }}
                      </span>
                      <span class="font-mono text-slate-700">{{ p.pctMeta }}%</span>
                    </div>
                    <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
                      <div
                        class="h-full rounded-full"
                        :class="p.pctMeta >= 75 ? 'bg-emerald-500' : p.pctMeta >= 35 ? 'bg-amber-500' : 'bg-rose-500'"
                        :style="{ width: Math.max(5, p.pctMeta) + '%' }"
                      />
                    </div>
                  </div>
                </td>
                <td class="border-r border-slate-200 px-3.5 py-2.5">
                  <div v-if="p.responsable">
                    <p class="font-black text-slate-900">{{ p.responsable.nombre }}</p>
                    <p class="text-[11px] text-slate-500 font-mono">📞 {{ p.responsable.telefono }}</p>
                  </div>
                  <div v-else class="space-y-0.5">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 font-bold text-[10px]">
                      ⚠️ Sin Jefe de Puesto
                    </span>
                    <p v-if="p.liderComuna" class="text-[10px] text-slate-500">
                      Resp. Comuna: <strong>{{ p.liderComuna.nombre }}</strong> ({{ p.liderComuna.telefono }})
                    </p>
                  </div>
                </td>
                <td class="px-3.5 py-2.5 text-center whitespace-nowrap">
                  <div class="inline-flex items-center gap-1.5">
                    <template v-if="p.responsable">
                      <a
                        :href="`tel:${p.responsable.telefono}`"
                        class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-[11px] transition"
                        title="Llamar al Jefe de Puesto"
                      >
                        📞 Llamar
                      </a>
                      <a
                        :href="generarLinkWhatsApp(p.responsable, `el puesto ${p.nombre} (${p.municipio})`)"
                        target="_blank"
                        rel="noopener"
                        class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-[11px] transition"
                        title="Pedir reporte por WhatsApp"
                      >
                        💬 WhatsApp
                      </a>
                      <button
                        type="button"
                        class="px-2 py-1 rounded-lg text-slate-500 hover:text-blue-700 hover:bg-blue-50 font-bold text-[11px] cursor-pointer"
                        @click="abrirModalEditar(p.responsable)"
                        title="Editar Jefe de Puesto"
                      >
                        ✏️
                      </button>
                    </template>
                    <button
                      v-else
                      type="button"
                      class="px-2.5 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-[11px] transition cursor-pointer"
                      @click="abrirModalAsignar({ nivel: 'puesto', municipio: p.municipio, comuna: p.comuna, puesto_id: p.id, cargo: 'Jefe de Puesto de Votación', meta_votos: p.meta })"
                    >
                      ➕ Asignar Jefe
                    </button>

                    <button
                      type="button"
                      class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white font-bold text-[11px] transition cursor-pointer"
                      @click="verMesasDePuesto(p)"
                      title="Asignar y ver responsables de las mesas de este puesto"
                    >
                      🗳️ Mesas ({{ p.total_mesas }})
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
          </div>
        </div>
      </div>

      <!-- =========================================================
           TAB 4: RESPONSABLES Y TESTIGOS DE MESA POR PUESTO
           ========================================================= -->
      <div v-else-if="tabActiva === 'mesas'" class="space-y-4">
        <!-- Selector del Puesto para gestionar su cuadrícula de Mesas -->
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex flex-wrap items-center justify-between gap-4">
          <div class="flex flex-wrap items-center gap-3 flex-1">
            <label class="text-xs font-extrabold uppercase tracking-wider text-slate-600">
              Seleccionar Puesto de Votación:
            </label>
            <select
              v-model="puestoMesaSeleccionadoId"
              class="bg-slate-50 border border-slate-300 text-slate-900 text-xs font-bold rounded-xl px-3.5 py-2 outline-none focus:border-blue-500 min-w-[340px]"
            >
              <option v-for="p in puestosFiltrados" :key="p.id" :value="p.id">
                [{{ p.municipio }}] {{ p.nombre }} — ({{ p.total_mesas }} mesas · Censo: {{ Number(p.censo_total || 0).toLocaleString('es-CO') }})
              </option>
            </select>
          </div>

          <div v-if="puestoMesaActual" class="flex items-center gap-3 text-xs">
            <span class="px-3 py-1 rounded-lg bg-slate-100 text-slate-700 font-semibold">
              👤 Jefe de Puesto:
              <strong class="text-slate-900">{{ puestoMesaActual.responsable?.nombre || 'Sin asignar' }}</strong>
            </span>
            <button
              type="button"
              class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-3.5 py-2 rounded-xl transition cursor-pointer"
              @click="abrirModalAsignar({ nivel: 'mesa', municipio: puestoMesaActual.municipio, comuna: puestoMesaActual.comuna, puesto_id: puestoMesaActual.id, mesa: 1, cargo: 'Testigo / Líder de Mesa', meta_votos: 15 })"
            >
              ➕ Asignar Testigo a una Mesa
            </button>
          </div>
        </div>

        <!-- Cuadrícula Interactiva de Mesas del Puesto Seleccionado -->
        <div v-if="puestoMesaActual" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3.5">
          <div
            v-for="m in grillaMesasPuestoActual"
            :key="m.numero"
            class="bg-white rounded-2xl border p-4 shadow-2xs flex flex-col justify-between transition"
            :class="m.responsable ? 'border-emerald-300 bg-emerald-50/20' : 'border-slate-200'"
          >
            <div>
              <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                <div class="flex items-center gap-2">
                  <span class="w-7 h-7 rounded-lg bg-slate-900 text-white font-black text-xs flex items-center justify-center">
                    M{{ m.numero }}
                  </span>
                  <div>
                    <h4 class="text-xs font-black text-slate-900">Mesa #{{ m.numero }}</h4>
                    <p class="text-[10px] text-slate-400 truncate max-w-[150px]">{{ puestoMesaActual.nombre }}</p>
                  </div>
                </div>
                <span
                  class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                  :class="m.responsable ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'"
                >
                  {{ m.responsable ? '✓ Cubierta' : 'Sin Testigo' }}
                </span>
              </div>

              <div v-if="m.responsable" class="py-3 space-y-1.5">
                <p class="text-xs font-black text-slate-900">{{ m.responsable.nombre }}</p>
                <p class="text-[11px] text-slate-600 font-mono">📞 {{ m.responsable.telefono }}</p>
                <p v-if="m.responsable.cedula" class="text-[10px] text-slate-400">CC: {{ m.responsable.cedula }}</p>
                <p v-if="m.responsable.notas" class="text-[11px] text-slate-500 italic">{{ m.responsable.notas }}</p>
              </div>
              <div v-else class="py-4 text-center">
                <p class="text-xs text-slate-400 mb-2">Mesa sin líder o testigo asignado</p>
              </div>
            </div>

            <div class="pt-2 border-t border-slate-100 flex items-center gap-1.5">
              <template v-if="m.responsable">
                <a
                  :href="`tel:${m.responsable.telefono}`"
                  class="flex-1 bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-[11px] py-1.5 px-2 rounded-lg text-center transition"
                >
                  📞 Llamar
                </a>
                <a
                  :href="generarLinkWhatsApp(m.responsable, `la Mesa #${m.numero} del puesto ${puestoMesaActual.nombre}`)"
                  target="_blank"
                  rel="noopener"
                  class="flex-1 bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-[11px] py-1.5 px-2 rounded-lg text-center transition"
                >
                  💬 WhatsApp
                </a>
                <button
                  type="button"
                  class="px-2 py-1.5 rounded-lg text-slate-500 hover:text-blue-700 hover:bg-blue-50 text-xs font-bold cursor-pointer"
                  @click="abrirModalEditar(m.responsable)"
                >
                  ✏️
                </button>
              </template>
              <button
                v-else
                type="button"
                class="w-full bg-blue-50 hover:bg-blue-600 text-blue-700 hover:text-white font-bold text-xs py-1.5 px-3 rounded-lg transition cursor-pointer"
                @click="abrirModalAsignar({ nivel: 'mesa', municipio: puestoMesaActual.municipio, comuna: puestoMesaActual.comuna, puesto_id: puestoMesaActual.id, mesa: m.numero, cargo: `Testigo Mesa #${m.numero}`, meta_votos: 15 })"
              >
                ➕ Asignar Responsable Mesa #{{ m.numero }}
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- =========================================================
           TAB 5: CONSOLIDADO POR LÍDER (UN LÍDER CON VARIOS SECTORES)
           ========================================================= -->
      <div v-else-if="tabActiva === 'lideres'" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        <div
          v-for="lider in lideresAgrupados"
          :key="lider.key"
          class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex flex-col justify-between space-y-3"
        >
          <div>
            <div class="flex items-start justify-between gap-2 pb-3 border-b border-slate-100">
              <div>
                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-black uppercase">
                  {{ lider.asignaciones.length }} {{ lider.asignaciones.length === 1 ? 'sector a cargo' : 'sectores a cargo' }}
                </span>
                <h3 class="text-sm font-black text-slate-900 mt-1">{{ lider.nombre }}</h3>
                <p class="text-xs font-mono text-slate-600">📞 {{ lider.telefono }} <span v-if="lider.cedula" class="text-slate-400">· CC {{ lider.cedula }}</span></p>
              </div>
              <div class="flex items-center gap-1">
                <a
                  :href="`tel:${lider.telefono}`"
                  class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs"
                  title="Llamar a este líder"
                >
                  📞
                </a>
                <a
                  :href="generarLinkWhatsApp(lider, `tus ${lider.asignaciones.length} sectores asignados`)"
                  target="_blank"
                  rel="noopener"
                  class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs"
                  title="Escribir por WhatsApp"
                >
                  💬
                </a>
              </div>
            </div>

            <!-- Lista de todos los sectores que maneja este líder -->
            <div class="py-3 space-y-1.5 max-h-52 overflow-y-auto pr-1">
              <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                Sectores bajo su responsabilidad:
              </p>
              <div
                v-for="asig in lider.asignaciones"
                :key="asig.id"
                class="flex items-center justify-between gap-2 bg-slate-50 border border-slate-200/80 rounded-xl px-3 py-1.5 text-xs"
              >
                <div class="min-w-0 flex-1">
                  <span class="text-[10px] font-black uppercase px-1.5 py-0.2 rounded mr-1.5"
                    :class="asig.nivel === 'municipio' ? 'bg-blue-100 text-blue-800' : asig.nivel === 'comuna' ? 'bg-purple-100 text-purple-800' : asig.nivel === 'puesto' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800'"
                  >
                    {{ asig.nivel }}
                  </span>
                  <strong class="text-slate-800 truncate">
                    <template v-if="asig.nivel === 'municipio'">{{ asig.municipio }}</template>
                    <template v-else-if="asig.nivel === 'comuna'">{{ asig.comuna }} ({{ asig.municipio }})</template>
                    <template v-else-if="asig.nivel === 'puesto'">{{ asig.puesto?.nombre || (asig.puesto_id ? (mapa.puestos.find(x => Number(x.id) === Number(asig.puesto_id))?.nombre || `Puesto #${asig.puesto_id}`) : (asig.comuna || asig.municipio || 'Puesto sin vincular')) }}</template>
                    <template v-else>Mesa #{{ asig.mesa }} — {{ asig.puesto?.nombre || (asig.puesto_id ? (mapa.puestos.find(x => Number(x.id) === Number(asig.puesto_id))?.nombre || `Puesto #${asig.puesto_id}`) : (asig.municipio || 'Puesto')) }}</template>
                  </strong>
                </div>
                <button
                  type="button"
                  class="text-slate-400 hover:text-rose-600 font-bold text-xs cursor-pointer"
                  title="Quitar este sector"
                  @click="quitarSectorIndividual(asig.id)"
                >
                  ✕
                </button>
              </div>
            </div>
          </div>

          <!-- Botón Rápido para sumarle más comunas, puestos o mesas a este mismo líder -->
          <div class="pt-2 border-t border-slate-100 flex items-center gap-2">
            <button
              type="button"
              class="flex-1 bg-blue-50 hover:bg-blue-600 text-blue-700 hover:text-white font-bold text-xs py-2 px-3 rounded-xl transition cursor-pointer"
              @click="abrirModalParaLiderExistente(lider, 'puesto')"
            >
              ➕ Agregarle Puestos
            </button>
            <button
              type="button"
              class="flex-1 bg-purple-50 hover:bg-purple-600 text-purple-700 hover:text-white font-bold text-xs py-2 px-3 rounded-xl transition cursor-pointer"
              @click="abrirModalParaLiderExistente(lider, 'comuna')"
            >
              ➕ Agregarle Comunas
            </button>
          </div>
        </div>
      </div>

    </div>

    <!-- ── MODAL DE ASIGNACIÓN RÁPIDA / MULTISECTOR ───────── -->
    <div
      v-if="modal.abierto"
      class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
      @click.self="modal.abierto = false"
    >
      <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-2xl max-h-[92vh] flex flex-col overflow-hidden">
        <div class="bg-slate-900 text-white px-5 py-4 flex items-center justify-between flex-shrink-0">
          <div>
            <span class="text-[10px] font-black uppercase tracking-wider text-emerald-400">
              Asignación Rápida · Un Líder para Uno o Varios Sectores
            </span>
            <h3 class="text-base font-black">
              {{ modal.id ? 'Editar Responsable / Líder' : 'Asignar Líder a Uno o Múltiples Sectores' }}
            </h3>
          </div>
          <button
            type="button"
            class="w-7 h-7 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-300 flex items-center justify-center text-xs font-bold cursor-pointer"
            @click="modal.abierto = false"
          >
            ✕
          </button>
        </div>

        <form class="p-5 space-y-4 text-xs overflow-y-auto flex-1" @submit.prevent="guardarResponsable">

          <!-- 1. AUTOCOMPLETAR CON UN LÍDER EXISTENTE (Ahorra digitar de nuevo) -->
          <div class="bg-emerald-50/70 border border-emerald-200 rounded-xl p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
              <p class="font-black text-emerald-950 text-xs">⚡ ¿El líder ya está registrado en otro sector?</p>
              <p class="text-[11px] text-emerald-700">Elígelo aquí para autocompletar sus datos en 1 clic sin volver a escribir:</p>
            </div>
            <select
              class="bg-white border border-emerald-300 rounded-xl px-3 py-2 font-bold text-slate-800 outline-none focus:border-emerald-600 min-w-[240px]"
              @change="autocompletarDesdeLider($event.target.value); $event.target.value = ''"
            >
              <option value="">👤 Seleccionar líder existente...</option>
              <option v-for="l in lideresAgrupados" :key="l.key" :value="l.key">
                {{ l.nombre }} ({{ l.telefono }}) — {{ l.asignaciones.length }} sect.
              </option>
            </select>
          </div>

          <!-- 2. DATOS DE LA PERSONA LÍDER / RESPONSABLE -->
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
            <div class="sm:col-span-2">
              <label class="block font-bold text-slate-700 mb-1">Nombre Completo del Líder / Responsable *</label>
              <input
                v-model="modal.form.nombre"
                type="text"
                placeholder="Ej. Juan Carlos Restrepo Giraldo"
                class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 font-semibold text-slate-900 outline-none focus:border-blue-500"
                required
              />
            </div>

            <div>
              <label class="block font-bold text-slate-700 mb-1">Teléfono / WhatsApp *</label>
              <input
                v-model="modal.form.telefono"
                type="text"
                placeholder="Ej. 3104528910"
                class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 font-mono font-bold text-slate-900 outline-none focus:border-blue-500"
                required
              />
            </div>

            <div>
              <label class="block font-bold text-slate-700 mb-1">Cédula</label>
              <input
                v-model="modal.form.cedula"
                type="text"
                placeholder="Ej. 1053812345"
                class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 font-mono text-slate-800 outline-none focus:border-blue-500"
              />
            </div>

            <div>
              <label class="block font-bold text-slate-700 mb-1">Cargo / Rol</label>
              <input
                v-model="modal.form.cargo"
                type="text"
                placeholder="Ej. Coordinador / Jefe de Puesto"
                class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800 outline-none focus:border-blue-500"
              />
            </div>

            <div>
              <label class="block font-bold text-slate-700 mb-1">🎯 Meta Votos (por sector)</label>
              <input
                v-model.number="modal.form.meta_votos"
                type="number"
                min="0"
                class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 font-mono font-bold text-blue-700 outline-none focus:border-blue-500"
              />
            </div>
          </div>

          <!-- 3. SELECCIÓN DE NIVEL Y MÚLTIPLES SECTORES A ASIGNAR -->
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-bold text-slate-700 mb-1">¿Qué tipo de sectores va a liderar? *</label>
              <select
                v-model="modal.form.nivel"
                class="w-full border border-slate-300 rounded-xl px-3 py-2 font-bold text-slate-800 outline-none focus:border-blue-500"
                required
              >
                <option value="puesto">📍 Uno o varios Puestos de Votación</option>
                <option value="comuna">🏘️ Una o varias Comunas / Corregimientos</option>
                <option value="municipio">🏛️ Uno o varios Municipios</option>
                <option value="mesa">🗳️ Una o varias Mesas de un Puesto</option>
              </select>
            </div>

            <div>
              <label class="block font-bold text-slate-700 mb-1">Municipio Base *</label>
              <select
                v-model="modal.form.municipio"
                class="w-full border border-slate-300 rounded-xl px-3 py-2 font-bold text-slate-800 outline-none focus:border-blue-500"
                required
              >
                <option v-for="m in MUNICIPIOS_META" :key="m.key" :value="m.key">{{ m.label }}</option>
              </select>
            </div>
          </div>

          <!-- A) MULTI-SELECTOR DE MUNICIPIOS -->
          <div v-if="modal.form.nivel === 'municipio' && !modal.id" class="border border-slate-200 rounded-xl p-3 space-y-2">
            <div class="flex items-center justify-between">
              <span class="font-bold text-slate-700">Marca el o los municipios a su cargo ({{ modal.form.municipios.length }}):</span>
              <button
                type="button"
                class="text-[11px] font-bold text-blue-600 hover:underline cursor-pointer"
                @click="modal.form.municipios = MUNICIPIOS_META.map(m => m.key)"
              >
                ✓ Marcar los 5 municipios
              </button>
            </div>
            <div class="flex flex-wrap gap-2">
              <label
                v-for="m in MUNICIPIOS_META"
                :key="m.key"
                class="px-3 py-1.5 rounded-xl border text-xs font-bold flex items-center gap-2 cursor-pointer transition"
                :class="modal.form.municipios.includes(m.key) ? 'bg-blue-600 text-white border-blue-600' : 'bg-slate-50 text-slate-700 border-slate-200'"
              >
                <input v-model="modal.form.municipios" type="checkbox" :value="m.key" class="hidden" />
                <span>{{ modal.form.municipios.includes(m.key) ? '✓' : '+' }} {{ m.label }}</span>
              </label>
            </div>
          </div>

          <!-- B) MULTI-SELECTOR DE COMUNAS / CORREGIMIENTOS / ZONAS -->
          <div v-if="modal.form.nivel === 'comuna' && !modal.id" class="border border-slate-200 rounded-xl p-3 space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <span class="font-bold text-slate-700">
                Marca las Comunas / Corregimientos de {{ modal.form.municipio }} ({{ modal.form.comunas.length }} seleccionadas):
              </span>
              <div class="flex items-center gap-2">
                <button
                  type="button"
                  class="text-[11px] font-bold text-blue-600 hover:underline cursor-pointer"
                  @click="modal.form.comunas = [...comunasDelMunicipioModal]"
                >
                  ✓ Todas ({{ comunasDelMunicipioModal.length }})
                </button>
                <button
                  type="button"
                  class="text-[11px] font-bold text-slate-500 hover:underline cursor-pointer"
                  @click="modal.form.comunas = []"
                >
                  Ninguna
                </button>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 max-h-48 overflow-y-auto p-1">
              <label
                v-for="c in comunasDelMunicipioModal"
                :key="c"
                class="px-3 py-2 rounded-lg border text-xs font-semibold flex items-center gap-2 cursor-pointer transition"
                :class="modal.form.comunas.includes(c) ? 'bg-blue-50 border-blue-500 text-blue-900 font-bold' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'"
              >
                <input v-model="modal.form.comunas" type="checkbox" :value="c" class="w-4 h-4 rounded accent-blue-600" />
                <span class="truncate">{{ c }}</span>
              </label>
            </div>
          </div>

          <!-- C) MULTI-SELECTOR DE PUESTOS DE VOTACIÓN (Permite elegir por Comuna o varios puestos a la vez) -->
          <div v-if="modal.form.nivel === 'puesto' && !modal.id" class="border border-slate-200 rounded-xl p-3 space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <span class="font-bold text-slate-800">
                📍 Puestos de Votación seleccionados:
                <strong class="text-blue-600">{{ modal.form.puesto_ids.length }} puestos</strong>
              </span>
              <div class="flex items-center gap-2">
                <button
                  type="button"
                  class="px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-[11px] cursor-pointer"
                  @click="seleccionarTodosPuestosDelFiltroModal"
                >
                  ✓ Marcar los {{ puestosFiltradosEnModal.length }} puestos visibles
                </button>
                <button
                  type="button"
                  class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-[11px] cursor-pointer"
                  @click="modal.form.puesto_ids = []"
                >
                  Limpiar
                </button>
              </div>
            </div>

            <!-- Filtro rápido por Comuna o texto dentro del Modal -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
              <select
                v-model="filtroComunaModal"
                class="bg-slate-50 border border-slate-300 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-700 outline-none"
              >
                <option value="">Todas las comunas de {{ modal.form.municipio }}</option>
                <option v-for="c in comunasDelMunicipioModal" :key="c" :value="c">{{ c }}</option>
              </select>
              <input
                v-model="busquedaPuestoModal"
                type="search"
                placeholder="🔍 Filtrar colegio o vereda..."
                class="bg-slate-50 border border-slate-300 rounded-lg px-2.5 py-1.5 text-xs text-slate-800 outline-none"
              />
            </div>

            <!-- Lista de Puestos con Checkbox -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 max-h-52 overflow-y-auto p-1 border-t border-slate-100 pt-2">
              <label
                v-for="p in puestosFiltradosEnModal"
                :key="p.id"
                class="px-2.5 py-2 rounded-lg border text-xs flex items-start gap-2 cursor-pointer transition"
                :class="modal.form.puesto_ids.includes(p.id) ? 'bg-blue-50 border-blue-500 text-blue-950 font-bold' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'"
              >
                <input v-model="modal.form.puesto_ids" type="checkbox" :value="p.id" class="w-4 h-4 mt-0.5 rounded accent-blue-600 flex-shrink-0" />
                <div class="min-w-0 flex-1">
                  <p class="truncate leading-tight">{{ p.nombre }}</p>
                  <p class="text-[10px] text-slate-400 font-normal truncate">{{ p.comuna || 'Cabecera' }} · {{ p.total_mesas }} mesas</p>
                </div>
              </label>
            </div>
          </div>

          <!-- D) MULTI-SELECTOR DE MESAS DE UN PUESTO -->
          <div v-if="modal.form.nivel === 'mesa' && !modal.id" class="border border-slate-200 rounded-xl p-3 space-y-2.5">
            <div>
              <label class="block font-bold text-slate-700 mb-1">Puesto de Votación *</label>
              <select
                v-model="modal.form.puesto_id"
                class="w-full border border-slate-300 rounded-xl px-3 py-2 font-semibold text-slate-800 outline-none focus:border-blue-500"
                required
                @change="modal.form.mesas = [1]"
              >
                <option :value="null">Seleccione puesto...</option>
                <option v-for="p in puestosDelMunicipioModal" :key="p.id" :value="p.id">
                  {{ p.nombre }} ({{ p.total_mesas }} mesas — {{ p.comuna || 'Cabecera' }})
                </option>
              </select>
            </div>

            <div v-if="totalMesasPuestoModal > 0" class="space-y-2">
              <div class="flex items-center justify-between">
                <span class="font-bold text-slate-700">
                  Selecciona las mesas a su cargo ({{ modal.form.mesas.length }} de {{ totalMesasPuestoModal }}):
                </span>
                <div class="flex items-center gap-2">
                  <button
                    type="button"
                    class="text-[11px] font-bold text-blue-600 hover:underline cursor-pointer"
                    @click="modal.form.mesas = Array.from({ length: totalMesasPuestoModal }, (_, i) => i + 1)"
                  >
                    ✓ Todas las {{ totalMesasPuestoModal }} mesas
                  </button>
                  <button
                    type="button"
                    class="text-[11px] font-bold text-slate-500 hover:underline cursor-pointer"
                    @click="modal.form.mesas = []"
                  >
                    Limpiar
                  </button>
                </div>
              </div>

              <div class="flex flex-wrap gap-1.5 max-h-36 overflow-y-auto p-1">
                <button
                  v-for="num in totalMesasPuestoModal"
                  :key="num"
                  type="button"
                  class="px-2.5 py-1 rounded-lg font-mono text-xs font-bold border transition cursor-pointer"
                  :class="modal.form.mesas.includes(num)
                    ? 'bg-blue-600 text-white border-blue-600 shadow-2xs'
                    : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                  @click="toggleMesaEnModal(num)"
                >
                  Mesa {{ num }}
                </button>
              </div>
            </div>
          </div>

          <div>
            <label class="block font-bold text-slate-700 mb-1">Observaciones / Notas del Sector</label>
            <input
              v-model="modal.form.notas"
              type="text"
              placeholder="Ej. Coordina transporte, logística y testigos de estos sectores..."
              class="w-full border border-slate-300 rounded-xl px-3.5 py-2 text-slate-800 outline-none focus:border-blue-500"
            />
          </div>

          <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
            <button
              v-if="modal.id"
              type="button"
              class="px-3.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white font-bold transition cursor-pointer"
              @click="eliminarResponsableModal"
            >
              🗑️ Eliminar Asignación
            </button>
            <div class="flex items-center gap-2 ml-auto">
              <button
                type="button"
                class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition cursor-pointer"
                @click="modal.abierto = false"
              >
                Cancelar
              </button>
              <button
                type="submit"
                :disabled="guardando"
                class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold shadow-sm transition cursor-pointer disabled:opacity-50"
              >
                {{ guardando ? 'Guardando...' : '💾 Guardar Asignación' }}
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>

  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useMapaStore } from '@/stores/mapa'
import api from '@/services/api'

const mapa = useMapaStore()

const tabActiva                = ref('puestos') // 'municipios' | 'comunas' | 'puestos' | 'mesas'
const filtroMunicipio          = ref('')
const filtroDiagnostico        = ref('')
const busqueda                 = ref('')
const listaResponsables        = ref([])
const guardando                = ref(false)
const puestoMesaSeleccionadoId = ref(null)
const editandoMetaMuniKey      = ref(null)
const metaMuniValor            = ref(0)
const editandoMetaPuestoId     = ref(null)
const metaPuestoValor          = ref(0)
const guardandoMetaInline      = ref(false)

function iniciarEdicionMetaMunicipio(m) {
  editandoMetaMuniKey.value = m.key
  metaMuniValor.value = Number(m.meta || m.metaBase || 200)
}

async function guardarMetaMunicipioInline(m) {
  if (!m.territorio_id || !metaMuniValor.value || metaMuniValor.value < 1) return
  guardandoMetaInline.value = true
  try {
    await mapa.actualizarMetaTerritorio(m.territorio_id, metaMuniValor.value)
    // Sincronizar también en la lista local de responsables si existe coordinador municipal
    const r = respPorMunicipio.value[m.key]
    if (r) r.meta_votos = Number(metaMuniValor.value)
    editandoMetaMuniKey.value = null
  } catch (e) {
    console.error('Error actualizando meta del municipio:', e)
  } finally {
    guardandoMetaInline.value = false
  }
}

function iniciarEdicionMetaPuesto(p) {
  editandoMetaPuestoId.value = p.id
  metaPuestoValor.value = Number(p.meta || Math.max(15, Number(p.total_mesas || 1) * 10))
}

async function guardarMetaPuestoInline(puestoId) {
  if (!metaPuestoValor.value || metaPuestoValor.value < 1) return
  guardandoMetaInline.value = true
  try {
    await mapa.actualizarMetaPuesto(puestoId, metaPuestoValor.value)
    const r = respPorPuesto.value[puestoId]
    if (r) r.meta_votos = Number(metaPuestoValor.value)
    editandoMetaPuestoId.value = null
  } catch (e) {
    console.error('Error actualizando meta del puesto:', e)
  } finally {
    guardandoMetaInline.value = false
  }
}

const MUNICIPIOS_META = [
  { key: 'MANIZALES',  label: 'Manizales',  color: '#2563eb', metaBase: 1500 },
  { key: 'VILLAMARIA', label: 'Villamaría', color: '#16a34a', metaBase: 450 },
  { key: 'CHINCHINA',  label: 'Chinchiná',  color: '#8b5cf6', metaBase: 420 },
  { key: 'NEIRA',      label: 'Neira',      color: '#0284c7', metaBase: 220 },
  { key: 'PALESTINA',  label: 'Palestina',  color: '#e11d48', metaBase: 180 },
]

function norm(s) {
  return String(s || '')
    .toUpperCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .trim()
}

/* ── Cargar Responsables desde Backend ── */
async function cargarResponsables() {
  try {
    const { data } = await api.get('/responsables')
    listaResponsables.value = data.data ?? []
  } catch (e) {
    console.error('Error cargando responsables electorales', e)
  }
}

/* ── Índices rápidos de Responsables por Nivel ── */
const respPorMunicipio = computed(() => {
  const map = {}
  listaResponsables.value.filter(r => r.nivel === 'municipio').forEach(r => {
    map[norm(r.municipio)] = r
  })
  return map
})

const respPorComuna = computed(() => {
  const map = {}
  listaResponsables.value.filter(r => r.nivel === 'comuna').forEach(r => {
    map[`${norm(r.municipio)}__${String(r.comuna || '').trim()}`] = r
  })
  return map
})

const respPorPuesto = computed(() => {
  const map = {}
  listaResponsables.value.filter(r => r.nivel === 'puesto').forEach(r => {
    if (r.puesto_id) map[r.puesto_id] = r
  })
  return map
})

const responsablesMesas = computed(() =>
  listaResponsables.value.filter(r => r.nivel === 'mesa')
)

/* ── Balance por Municipio (5 Municipios Centro Sur) ── */
const balanceMunicipios = computed(() => {
  return MUNICIPIOS_META
    .filter(m => !filtroMunicipio.value || m.key === filtroMunicipio.value)
    .map(m => {
      const puestosMuni = mapa.puestos.filter(p => norm(p.municipio) === m.key)
      const censo       = puestosMuni.reduce((s, p) => s + Number(p.censo_total || 0), 0)
      const mujeres     = puestosMuni.reduce((s, p) => s + Number(p.mujeres || 0), 0)
      const hombres     = puestosMuni.reduce((s, p) => s + Number(p.hombres || 0), 0)
      const mesas       = puestosMuni.reduce((s, p) => s + Number(p.total_mesas || 0), 0)
      const simp        = puestosMuni.reduce((s, p) => s + Number(p.conteo || 0), 0)
      const resp        = respPorMunicipio.value[m.key] || null
      const metaDesdeApi = puestosMuni[0]?.meta_municipio > 0 ? Number(puestosMuni[0].meta_municipio) : 0
      const meta        = metaDesdeApi > 0 ? metaDesdeApi : (resp?.meta_votos > 0 ? resp.meta_votos : m.metaBase)
      const faltantes   = Math.max(0, meta - simp)
      const pctMeta     = meta > 0 ? Math.min(100, Math.round((simp / meta) * 100)) : 0
      const pctCenso    = censo > 0 ? ((simp / censo) * 100).toFixed(2) : '0.00'

      return {
        ...m,
        territorio_id: puestosMuni[0]?.territorio_id ?? null,
        puestos: puestosMuni.length,
        censo,
        mujeres,
        hombres,
        mesas,
        simpatizantes: simp,
        meta,
        faltantes,
        pctMeta,
        pctCenso,
        responsable: resp,
      }
    })
})

/* ── Balance por Comuna / Corregimiento / Zona ── */
const balanceComunas = computed(() => {
  const grupos = {}
  mapa.puestos.forEach(p => {
    const muni = norm(p.municipio || 'MANIZALES')
    const com  = String(p.comuna || 'ZONA ESPECIAL / CABECERA').trim()
    const key  = `${muni}__${com}`
    if (!grupos[key]) {
      grupos[key] = {
        key,
        municipio: muni,
        comuna: com,
        puestos: 0,
        censo: 0,
        mujeres: 0,
        hombres: 0,
        mesas: 0,
        simpatizantes: 0,
      }
    }
    grupos[key].puestos       += 1
    grupos[key].censo         += Number(p.censo_total || 0)
    grupos[key].mujeres       += Number(p.mujeres || 0)
    grupos[key].hombres       += Number(p.hombres || 0)
    grupos[key].mesas         += Number(p.total_mesas || 0)
    grupos[key].simpatizantes += Number(p.conteo || 0)
  })

  return Object.values(grupos).map(g => {
    const resp      = respPorComuna.value[g.key] || null
    const meta      = resp?.meta_votos > 0 ? resp.meta_votos : Math.max(40, g.mesas * 6)
    const faltantes = Math.max(0, meta - g.simpatizantes)
    const pctMeta   = meta > 0 ? Math.min(100, Math.round((g.simpatizantes / meta) * 100)) : 0
    const pctCenso  = g.censo > 0 ? ((g.simpatizantes / g.censo) * 100).toFixed(2) : '0.00'
    return {
      ...g,
      meta,
      faltantes,
      pctMeta,
      pctCenso,
      responsable: resp,
    }
  }).sort((a, b) => a.municipio.localeCompare(b.municipio) || a.comuna.localeCompare(b.comuna, 'es', { numeric: true }))
})

const balanceComunasFiltradas = computed(() => {
  let rows = balanceComunas.value
  if (filtroMunicipio.value) {
    rows = rows.filter(c => c.municipio === filtroMunicipio.value)
  }
  const q = busqueda.value.trim().toLowerCase()
  if (q) {
    rows = rows.filter(c =>
      c.comuna.toLowerCase().includes(q) ||
      c.municipio.toLowerCase().includes(q) ||
      (c.responsable?.nombre || '').toLowerCase().includes(q) ||
      (c.responsable?.telefono || '').toLowerCase().includes(q)
    )
  }
  return rows
})

/* ── Balance por Puesto de Votación (137 Puestos) ── */
const puestosEnriquecidos = computed(() => {
  return mapa.puestos.map(p => {
    const muniKey     = norm(p.municipio || 'MANIZALES')
    const comKey      = `${muniKey}__${String(p.comuna || '').trim()}`
    const resp        = respPorPuesto.value[p.id] || null
    const liderComuna = respPorComuna.value[comKey] || null
    const conteo      = Number(p.conteo || 0)
    const censo       = Number(p.censo_total || 0)
    const meta        = Number(p.meta_votos || 0) > 0
      ? Number(p.meta_votos)
      : (resp?.meta_votos > 0 ? resp.meta_votos : Math.max(15, Number(p.total_mesas || 1) * 10))
    const faltantes   = Math.max(0, meta - conteo)
    const pctMeta     = meta > 0 ? Math.min(100, Math.round((conteo / meta) * 100)) : 0
    const pctCenso    = censo > 0 ? ((conteo / censo) * 100).toFixed(2) : '0.00'

    return {
      ...p,
      municipio: muniKey,
      conteo,
      meta,
      faltantes,
      pctMeta,
      pctCenso,
      responsable: resp,
      liderComuna,
    }
  })
})

const puestosFiltrados = computed(() => {
  let rows = puestosEnriquecidos.value

  if (filtroMunicipio.value) {
    rows = rows.filter(p => p.municipio === filtroMunicipio.value)
  }

  if (filtroDiagnostico.value === 'critico') {
    rows = rows.filter(p => p.pctMeta < 35)
  } else if (filtroDiagnostico.value === 'progreso') {
    rows = rows.filter(p => p.pctMeta >= 35 && p.pctMeta < 75)
  } else if (filtroDiagnostico.value === 'consolidado') {
    rows = rows.filter(p => p.pctMeta >= 75)
  } else if (filtroDiagnostico.value === 'sin_lider') {
    rows = rows.filter(p => !p.responsable)
  }

  const q = busqueda.value.trim().toLowerCase()
  if (q) {
    rows = rows.filter(p =>
      (p.nombre || '').toLowerCase().includes(q) ||
      (p.comuna || '').toLowerCase().includes(q) ||
      (p.direccion || '').toLowerCase().includes(q) ||
      (p.responsable?.nombre || '').toLowerCase().includes(q) ||
      (p.responsable?.telefono || '').toLowerCase().includes(q)
    )
  }

  return rows
})

/* ── Resumen Global Ejecutivo ── */
const resumenGlobal = computed(() => {
  const censo = puestosEnriquecidos.value.reduce((s, p) => s + Number(p.censo_total || 0), 0)
  const simp  = puestosEnriquecidos.value.reduce((s, p) => s + Number(p.conteo || 0), 0)
  const meta  = balanceMunicipios.value.reduce((s, m) => s + m.meta, 0)
  const faltantes = Math.max(0, meta - simp)
  const pctCenso = censo > 0 ? ((simp / censo) * 100).toFixed(2) : '0.00'
  const pctMeta  = meta > 0 ? Math.min(100, Math.round((simp / meta) * 100)) : 0
  const puestosCriticos = puestosEnriquecidos.value.filter(p => p.pctMeta < 35).length
  const comunasCubiertas = balanceComunas.value.filter(c => !!c.responsable).length

  return {
    censo,
    simpatizantes: simp,
    meta,
    faltantes,
    pctCenso,
    pctMeta,
    puestosCriticos,
    comunasCubiertas,
  }
})

/* ── Gestión de Mesas del Puesto Seleccionado ── */
const puestoMesaActual = computed(() => {
  return puestosEnriquecidos.value.find(p => p.id === puestoMesaSeleccionadoId.value) || puestosFiltrados.value[0] || null
})

const grillaMesasPuestoActual = computed(() => {
  if (!puestoMesaActual.value) return []
  const total = Math.max(1, Number(puestoMesaActual.value.total_mesas || 1))
  const list = []
  for (let i = 1; i <= total; i++) {
    const resp = responsablesMesas.value.find(
      r => Number(r.puesto_id) === Number(puestoMesaActual.value.id) && Number(r.mesa) === i
    )
    list.push({
      numero: i,
      responsable: resp || null,
    })
  }
  return list
})

function verMesasDePuesto(puesto) {
  puestoMesaSeleccionadoId.value = puesto.id
  tabActiva.value = 'mesas'
}

/* ── Selección Múltiple en Tablas y Modal de Asignación Masiva ── */
const comunasSeleccionadas    = ref([])
const puestosSeleccionadosIds = ref([])
const filtroComunaModal       = ref('')
const busquedaPuestoModal     = ref('')

const todasComunasSeleccionadas = computed(() =>
  balanceComunasFiltradas.value.length > 0 &&
  balanceComunasFiltradas.value.every(c => comunasSeleccionadas.value.includes(c.key))
)

function toggleTodasComunas(e) {
  if (e.target.checked) {
    comunasSeleccionadas.value = balanceComunasFiltradas.value.map(c => c.key)
  } else {
    comunasSeleccionadas.value = []
  }
}

const todosPuestosSeleccionados = computed(() =>
  puestosFiltrados.value.length > 0 &&
  puestosFiltrados.value.every(p => puestosSeleccionadosIds.value.includes(p.id))
)

function toggleTodosPuestos(e) {
  if (e.target.checked) {
    puestosSeleccionadosIds.value = puestosFiltrados.value.map(p => p.id)
  } else {
    puestosSeleccionadosIds.value = []
  }
}

/* ── Agrupación por Persona Líder (Un líder con múltiples sectores) ── */
const lideresAgrupados = computed(() => {
  const map = {}
  listaResponsables.value.forEach(r => {
    const key = String(r.telefono || r.nombre).replace(/\D/g, '') || norm(r.nombre)
    if (!map[key]) {
      map[key] = {
        key,
        nombre: r.nombre,
        telefono: r.telefono,
        cedula: r.cedula,
        cargo: r.cargo,
        municipioBase: norm(r.municipio || 'MANIZALES'),
        asignaciones: [],
      }
    }
    map[key].asignaciones.push(r)
  })
  return Object.values(map).sort((a, b) => b.asignaciones.length - a.asignaciones.length || a.nombre.localeCompare(b.nombre))
})

/* ── Modal de Creación / Edición / Asignación Masiva ── */
const modal = reactive({
  abierto: false,
  id: null,
  form: {
    nivel: 'puesto',
    municipio: 'MANIZALES',
    municipios: ['MANIZALES'],
    comuna: '',
    comunas: [],
    puesto_id: null,
    puesto_ids: [],
    mesa: 1,
    mesas: [1],
    nombre: '',
    cedula: '',
    telefono: '',
    cargo: '',
    meta_votos: 50,
    notas: '',
  },
})

const comunasDelMunicipioModal = computed(() => {
  const set = new Set()
  mapa.puestos.forEach(p => {
    if (norm(p.municipio) === modal.form.municipio && p.comuna) {
      set.add(p.comuna)
    }
  })
  return Array.from(set).sort()
})

const puestosDelMunicipioModal = computed(() => {
  return mapa.puestos.filter(p => norm(p.municipio) === modal.form.municipio)
})

const puestosFiltradosEnModal = computed(() => {
  let rows = puestosDelMunicipioModal.value
  if (filtroComunaModal.value) {
    rows = rows.filter(p => (p.comuna || '') === filtroComunaModal.value)
  }
  const q = busquedaPuestoModal.value.trim().toLowerCase()
  if (q) {
    rows = rows.filter(p =>
      (p.nombre || '').toLowerCase().includes(q) ||
      (p.comuna || '').toLowerCase().includes(q) ||
      (p.direccion || '').toLowerCase().includes(q)
    )
  }
  return rows
})

function seleccionarTodosPuestosDelFiltroModal() {
  const idsVisibles = puestosFiltradosEnModal.value.map(p => p.id)
  const union = new Set([...modal.form.puesto_ids, ...idsVisibles])
  modal.form.puesto_ids = Array.from(union)
}

const totalMesasPuestoModal = computed(() => {
  const p = mapa.puestos.find(x => Number(x.id) === Number(modal.form.puesto_id))
  return p ? Math.max(1, Number(p.total_mesas || 1)) : 0
})

function toggleMesaEnModal(num) {
  const idx = modal.form.mesas.indexOf(num)
  if (idx >= 0) {
    modal.form.mesas.splice(idx, 1)
  } else {
    modal.form.mesas.push(num)
  }
}

function autocompletarDesdeLider(liderKey) {
  const found = lideresAgrupados.value.find(l => l.key === liderKey)
  if (!found) return
  modal.form.nombre   = found.nombre
  modal.form.telefono = found.telefono
  modal.form.cedula   = found.cedula || ''
  modal.form.cargo    = found.cargo || modal.form.cargo
}

function abrirModalParaLiderExistente(lider, nivel = 'puesto') {
  abrirModalAsignar({
    nivel,
    municipio: lider.municipioBase || 'MANIZALES',
    cargo: lider.cargo,
  })
  modal.form.nombre   = lider.nombre
  modal.form.telefono = lider.telefono
  modal.form.cedula   = lider.cedula || ''
}

function abrirModalMasivoComunas() {
  if (!comunasSeleccionadas.value.length) return
  const primeraKey = comunasSeleccionadas.value[0]
  const [muni] = primeraKey.split('__')
  const listaNombresComuna = comunasSeleccionadas.value.map(k => k.split('__')[1]).filter(Boolean)

  abrirModalAsignar({
    nivel: 'comuna',
    municipio: muni || 'MANIZALES',
    cargo: 'Coordinador de Comunas / Zonas',
    meta_votos: 150,
  })
  modal.form.comunas = listaNombresComuna
}

function abrirModalMasivoPuestos() {
  if (!puestosSeleccionadosIds.value.length) return
  const primerPuesto = mapa.puestos.find(p => p.id === puestosSeleccionadosIds.value[0])
  abrirModalAsignar({
    nivel: 'puesto',
    municipio: primerPuesto ? norm(primerPuesto.municipio) : 'MANIZALES',
    cargo: 'Coordinador / Jefe de Puestos',
    meta_votos: 80,
  })
  modal.form.puesto_ids = [...puestosSeleccionadosIds.value]
}

function abrirModalAsignar(defaults = {}) {
  modal.id               = null
  filtroComunaModal.value   = ''
  busquedaPuestoModal.value = ''
  const muni = defaults.municipio ? norm(defaults.municipio) : (filtroMunicipio.value || 'MANIZALES')

  modal.form.nivel       = defaults.nivel || 'puesto'
  modal.form.municipio   = muni
  modal.form.municipios  = [muni]
  modal.form.comuna      = defaults.comuna || ''
  modal.form.comunas     = defaults.comuna ? [defaults.comuna] : []
  modal.form.puesto_id   = defaults.puesto_id || null
  modal.form.puesto_ids  = defaults.puesto_id ? [defaults.puesto_id] : []
  modal.form.mesa        = defaults.mesa || 1
  modal.form.mesas       = defaults.mesa ? [defaults.mesa] : [1]
  modal.form.nombre      = ''
  modal.form.cedula      = ''
  modal.form.telefono    = ''
  modal.form.cargo       = defaults.cargo || ''
  modal.form.meta_votos  = defaults.meta_votos ?? 50
  modal.form.notas       = ''
  modal.abierto          = true
}

function abrirModalEditar(resp) {
  modal.id               = resp.id
  modal.form.nivel       = resp.nivel
  modal.form.municipio   = norm(resp.municipio)
  modal.form.municipios  = [norm(resp.municipio)]
  modal.form.comuna      = resp.comuna || ''
  modal.form.comunas     = resp.comuna ? [resp.comuna] : []
  modal.form.puesto_id   = resp.puesto_id || null
  modal.form.puesto_ids  = resp.puesto_id ? [resp.puesto_id] : []
  modal.form.mesa        = resp.mesa || 1
  modal.form.mesas       = resp.mesa ? [resp.mesa] : [1]
  modal.form.nombre      = resp.nombre || ''
  modal.form.cedula      = resp.cedula || ''
  modal.form.telefono    = resp.telefono || ''
  modal.form.cargo       = resp.cargo || ''
  modal.form.meta_votos  = resp.meta_votos ?? 0
  modal.form.notas       = resp.notas || ''
  modal.abierto          = true
}

async function guardarResponsable() {
  guardando.value = true
  try {
    if (modal.id) {
      await api.put(`/responsables/${modal.id}`, modal.form)
    } else {
      await api.post('/responsables/masivo', modal.form)
    }
    comunasSeleccionadas.value    = []
    puestosSeleccionadosIds.value = []
    await cargarResponsables()
    await mapa.cargarPuestos(null)
    modal.abierto = false
  } catch (e) {
    console.error('Error guardando responsable', e)
    alert(e.response?.data?.message || 'Verifique que haya seleccionado al menos un sector y completado el nombre y teléfono.')
  } finally {
    guardando.value = false
  }
}

async function quitarSectorIndividual(id) {
  try {
    await api.delete(`/responsables/${id}`)
    await cargarResponsables()
    await mapa.cargarPuestos(null)
  } catch (e) {
    console.error('Error quitando sector', e)
  }
}

async function eliminarResponsableModal() {
  if (!modal.id) return
  try {
    await api.delete(`/responsables/${modal.id}`)
    await cargarResponsables()
    await mapa.cargarPuestos(null)
    modal.abierto = false
  } catch (e) {
    console.error('Error eliminando responsable', e)
  }
}

function generarLinkWhatsApp(resp, sectorTexto) {
  const numLimpio = String(resp.telefono || '').replace(/\D/g, '')
  const numFinal = numLimpio.startsWith('57') ? numLimpio : `57${numLimpio}`
  const msg = encodeURIComponent(
    `Hola ${resp.nombre}, te escribimos desde el Comando Central Electoral (Centro Sur) para solicitar balance y reporte actualizado de ${sectorTexto}.`
  )
  return `https://wa.me/${numFinal}?text=${msg}`
}

onMounted(async () => {
  await mapa.cargarPuestos(null)
  await cargarResponsables()
  if (mapa.puestos.length > 0) {
    puestoMesaSeleccionadoId.value = mapa.puestos[0].id
  }
})
</script>

