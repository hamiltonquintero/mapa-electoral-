<template>
  <div class="p-4 sm:p-6 max-w-[1700px] mx-auto space-y-5">
    <!-- ── Cabecera con Selector de Modo: Individual vs Planilla Completa ── -->
    <div class="bg-slate-900 text-white rounded-2xl p-4 sm:p-5 shadow-md flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
      <div class="flex items-center gap-3">
        <button
          type="button"
          class="w-9 h-9 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 flex items-center justify-center transition cursor-pointer"
          @click="$router.back()"
        >
          <ArrowLeftIcon class="w-5 h-5" />
        </button>
        <div>
          <span class="text-[10px] font-black uppercase tracking-wider text-emerald-400">
            Captura Electoral · Subregión Centro Sur
          </span>
          <h2 class="text-lg sm:text-xl font-black text-white leading-tight">
            {{ isEdit ? 'Editar Simpatizante y Punto de Votación' : 'Captura de Planillas y Localizador de Puestos de Votación' }}
          </h2>
        </div>
      </div>

      <!-- Conmutador de Modo (Solo cuando no es edición de 1 registro) -->
      <div v-if="!isEdit" class="inline-flex bg-slate-800 p-1 rounded-xl border border-slate-700 self-start lg:self-auto">
        <button
          type="button"
          class="px-4 py-2 rounded-lg text-xs font-bold transition flex items-center gap-2 cursor-pointer"
          :class="modoCaptura === 'planilla'
            ? 'bg-emerald-600 text-white shadow-sm'
            : 'text-slate-300 hover:text-white'"
          @click="modoCaptura = 'planilla'"
        >
          <span>📋</span>
          <span>Modo Planilla Rápida (Varios Renglones)</span>
        </button>
        <button
          type="button"
          class="px-4 py-2 rounded-lg text-xs font-bold transition flex items-center gap-2 cursor-pointer"
          :class="modoCaptura === 'individual'
            ? 'bg-blue-600 text-white shadow-sm'
            : 'text-slate-300 hover:text-white'"
          @click="modoCaptura = 'individual'"
        >
          <span>👤</span>
          <span>Registro Individual Detallado</span>
        </button>
      </div>
    </div>

    <!-- =========================================================================
         HERRAMIENTA SUPERIOR: BUSCADOR DE PUESTO + CONSULTA CÉDULA REGISTRADURÍA
         ========================================================================= -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">

      <!-- Columna Izquierda (7 cols): Formulario o Planilla Multipersona -->
      <div class="lg:col-span-7 space-y-5">

        <!-- ── ASISTENTE RÁPIDO PARA SABER DÓNDE VOTA EL SIMPATIZANTE ── -->
        <div class="bg-white rounded-2xl border border-blue-200 shadow-xs p-4 space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <span class="text-[10px] font-black uppercase tracking-wider text-blue-600">
                🔍 ¿En la planilla no dice el puesto o necesitas verificar dónde vota?
              </span>
              <h3 class="text-sm font-black text-slate-900">
                Localizador Instantáneo de Puesto de Votación (137 Puestos Centro Sur)
              </h3>
            </div>

            <button
              type="button"
              class="bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs px-3.5 py-2 rounded-xl flex items-center gap-1.5 transition shadow-2xs cursor-pointer"
              @click="abrirRegistraduriaCenso(cedulaConsultaRapida)"
            >
              <span>🏛️</span>
              <span>Consultar Cédula en Registraduría Oficial ↗</span>
            </button>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <!-- Buscador directo entre los 137 puestos por nombre, barrio, comuna o dirección -->
            <div class="relative">
              <label class="block text-[11px] font-bold text-slate-700 mb-1">
                1. Buscar colegio, vereda, comuna o dirección:
              </label>
              <input
                v-model="busquedaPuestoGlobal"
                type="search"
                placeholder="Ej: Chipre, Enea, Bosques, San Jorge, Bartolomé, Arauca..."
                class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-900 outline-none focus:border-blue-600 focus:bg-white"
              />

              <!-- Resultados instantáneos del buscador de puestos -->
              <div
                v-if="busquedaPuestoGlobal.trim().length >= 2"
                class="absolute left-0 right-0 mt-1 bg-white rounded-xl shadow-2xl border border-slate-200 max-h-64 overflow-y-auto z-30 divide-y divide-slate-100"
              >
                <button
                  v-for="p in puestosCoincidentesBusqueda"
                  :key="p.id"
                  type="button"
                  class="w-full text-left px-3.5 py-2.5 hover:bg-blue-50 transition flex items-center justify-between gap-2 cursor-pointer"
                  @click="seleccionarPuestoEnLocalizador(p)"
                >
                  <div class="min-w-0 flex-1">
                    <p class="text-xs font-black text-slate-900 truncate">
                      {{ p.nombre }}
                      <span class="text-[10px] font-bold text-blue-600 ml-1">[{{ p.municipio }}]</span>
                    </p>
                    <p class="text-[11px] text-slate-500 truncate">
                      📍 {{ p.direccion || 'Cabecera' }} · {{ p.comuna || 'Zona General' }}
                    </p>
                  </div>
                  <div class="text-right flex-shrink-0">
                    <span class="px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 font-black text-[10px]">
                      {{ p.total_mesas }} mesas
                    </span>
                  </div>
                </button>
                <div v-if="puestosCoincidentesBusqueda.length === 0" class="p-3 text-center text-xs text-slate-400">
                  No se encontró ningún puesto en Centro Sur con "{{ busquedaPuestoGlobal }}".
                </div>
              </div>
            </div>

            <!-- Pegado inteligente desde Registraduría -->
            <div>
              <label class="block text-[11px] font-bold text-slate-700 mb-1">
                2. O pega aquí el texto de la Registraduría (Autodetecta):
              </label>
              <input
                v-model="textoPegadoRegistraduria"
                type="text"
                placeholder="Pega aquí Puesto/Dirección/Mesa de Registraduría..."
                class="w-full bg-emerald-50/50 border border-emerald-300 rounded-xl px-3.5 py-2 text-xs text-slate-800 outline-none focus:border-emerald-600 focus:bg-white"
                @input="interpretarTextoRegistraduria"
              />
            </div>
          </div>

          <p v-if="mensajeAutodeteccion" class="text-xs font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-1.5">
            {{ mensajeAutodeteccion }}
          </p>
        </div>

        <!-- =====================================================================
             MODO A: DIGITACIÓN RÁPIDA DE PLANILLA (VARIOS RENGLONES A LA VEZ)
             ===================================================================== -->
        <div v-if="modoCaptura === 'planilla' && !isEdit" class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
          <!-- Cabecera de la Planilla: Puesto Fijo opcional para toda la hoja -->
          <div class="bg-slate-800 text-white px-4 py-3 flex flex-wrap items-center justify-between gap-3">
            <div>
              <h3 class="text-xs font-black uppercase tracking-wider text-emerald-400">
                📋 Hoja de Planilla Física ({{ filasPlanilla.length }} renglones)
              </h3>
              <p class="text-[11px] text-slate-300">
                Si toda la planilla pertenece a un mismo colegio/puesto, fíjalo aquí arriba o cámbialo fila por fila:
              </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
              <select
                v-model="puestoFijoPlanillaId"
                class="bg-slate-900 border border-slate-600 text-white text-xs font-bold rounded-xl px-3 py-1.5 outline-none focus:border-emerald-400 max-w-[350px]"
                @change="aplicarPuestoFijoATodasLasFilas"
              >
                <option :value="null">🔓 Puesto libre por fila ({{ todosLosPuestos.length }})</option>
                <option v-for="p in todosLosPuestos" :key="p.id" :value="p.id">
                  📌 Fijar: [{{ p.municipio }}] {{ p.nombre }}
                </option>
              </select>

              <button
                type="button"
                class="bg-slate-700 hover:bg-slate-600 text-white text-xs font-bold px-3 py-1.5 rounded-xl transition cursor-pointer"
                @click="agregarFilasPlanilla(5)"
              >
                ➕ +5 Renglones
              </button>
            </div>
          </div>

          <!-- Tabla tipo Planilla Física -->
          <div class="overflow-x-auto">
            <table class="w-full border-collapse text-xs">
              <thead class="bg-slate-100 text-slate-700 uppercase font-extrabold text-[10px] border-b border-slate-200">
                <tr>
                  <th class="px-2 py-2.5 text-center w-8">#</th>
                  <th class="px-2 py-2.5 text-left min-w-[165px]">Cédula *</th>
                  <th class="px-2 py-2.5 text-left">Nombres *</th>
                  <th class="px-2 py-2.5 text-left">Apellidos *</th>
                  <th class="px-2 py-2.5 text-left w-28">Teléfono</th>
                  <th class="px-2 py-2.5 text-left min-w-[210px]">Punto de Votación (Centro Sur) *</th>
                  <th class="px-2 py-2.5 text-center w-16">Mesa</th>
                  <th class="px-2 py-2.5 text-center w-16">Ver</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-200">
                <tr
                  v-for="(fila, idx) in filasPlanilla"
                  :key="idx"
                  class="hover:bg-blue-50/40 transition"
                  :class="filaActivaIdx === idx ? 'bg-blue-50/70' : ''"
                  @focusin="seleccionarFilaPlanilla(idx)"
                >
                  <td class="px-2 py-2 text-center font-mono font-bold text-slate-400">
                    {{ idx + 1 }}
                  </td>
                  <td class="px-1.5 py-1.5">
                    <div class="flex items-center gap-1">
                      <input
                        v-model="fila.cedula"
                        type="text"
                        placeholder="Cédula..."
                        class="w-full border border-slate-300 rounded-lg px-2 py-1.5 font-mono font-bold text-slate-900 outline-none focus:border-blue-500"
                      />
                      <button
                        type="button"
                        class="px-1.5 py-1 rounded bg-amber-100 hover:bg-amber-300 text-amber-900 font-bold text-[10px] cursor-pointer flex-shrink-0"
                        title="Copiar esta cédula y consultar su puesto en la Registraduría"
                        @click="abrirRegistraduriaCenso(fila.cedula, idx)"
                      >
                        🔍
                      </button>
                    </div>
                  </td>
                  <td class="px-1.5 py-1.5">
                    <input
                      v-model="fila.nombres"
                      type="text"
                      placeholder="Nombres..."
                      class="w-full border border-slate-300 rounded-lg px-2 py-1.5 font-semibold text-slate-900 outline-none focus:border-blue-500"
                    />
                  </td>
                  <td class="px-1.5 py-1.5">
                    <input
                      v-model="fila.apellidos"
                      type="text"
                      placeholder="Apellidos..."
                      class="w-full border border-slate-300 rounded-lg px-2 py-1.5 font-semibold text-slate-900 outline-none focus:border-blue-500"
                    />
                  </td>
                  <td class="px-1.5 py-1.5">
                    <input
                      v-model="fila.telefono"
                      type="text"
                      placeholder="Celular..."
                      class="w-full border border-slate-300 rounded-lg px-2 py-1.5 font-mono text-slate-800 outline-none focus:border-blue-500"
                    />
                  </td>
                  <td class="px-1.5 py-1.5">
                    <select
                      v-model="fila.puesto_id"
                      class="w-full border border-slate-300 rounded-lg px-2 py-1.5 font-bold text-slate-800 outline-none focus:border-blue-500"
                      @change="onPuestoFilaChange(fila, idx)"
                    >
                      <option :value="null">Seleccionar puesto...</option>
                      <option v-for="p in todosLosPuestos" :key="p.id" :value="p.id">
                        [{{ p.municipio }}] {{ p.nombre }}
                      </option>
                    </select>
                  </td>
                  <td class="px-1.5 py-1.5">
                    <input
                      v-model.number="fila.mesa"
                      type="number"
                      min="1"
                      max="150"
                      placeholder="N°"
                      class="w-full border border-slate-300 rounded-lg px-1.5 py-1.5 text-center font-mono font-bold text-blue-700 outline-none focus:border-blue-500"
                    />
                  </td>
                  <td class="px-1.5 py-1.5 text-center">
                    <button
                      v-if="fila.puesto_id"
                      type="button"
                      class="px-2 py-1 rounded-lg bg-blue-50 hover:bg-blue-600 text-blue-700 hover:text-white font-bold text-[10px] transition cursor-pointer"
                      title="Ver este puesto en el mapa de la derecha"
                      @click="enfocarPuestoDeFila(fila)"
                    >
                      📍 Ver
                    </button>
                    <span v-else class="text-slate-300">—</span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Pie de guardado de la Planilla -->
          <div class="px-4 py-3 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs text-slate-600">
              Renglones listos para guardar:
              <strong class="text-blue-700">{{ filasValidasPlanilla.length }} simpatizantes</strong>
              <span v-if="mensajeGuardadoPlanilla" class="ml-2 text-emerald-700 font-bold">{{ mensajeGuardadoPlanilla }}</span>
            </div>
            <div class="flex items-center gap-2">
              <button
                type="button"
                class="px-4 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold cursor-pointer"
                @click="limpiarPlanilla"
              >
                Limpiar Hoja
              </button>
              <button
                type="button"
                :disabled="saving || filasValidasPlanilla.length === 0"
                class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black shadow-sm transition cursor-pointer disabled:opacity-50"
                @click="guardarPlanillaCompleta"
              >
                {{ saving ? 'Guardando planilla...' : `💾 Guardar ${filasValidasPlanilla.length} Simpatizantes de la Planilla` }}
              </button>
            </div>
          </div>
        </div>

        <!-- =====================================================================
             MODO B: REGISTRO INDIVIDUAL DETALLADO
             ===================================================================== -->
        <form v-else class="space-y-5" @submit.prevent="guardar" novalidate>
          <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4 shadow-xs">
            <h3 class="text-sm font-black text-slate-800 uppercase tracking-wider">Datos del Simpatizante</h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <FormField label="Nombres *" :error="errors.nombres">
                <input v-model="form.nombres" class="input" :class="{ 'input-error': errors.nombres }"
                  placeholder="Ej: Juan Carlos" @input="limpiarError('nombres')" />
              </FormField>
              <FormField label="Apellidos *" :error="errors.apellidos">
                <input v-model="form.apellidos" class="input" :class="{ 'input-error': errors.apellidos }"
                  placeholder="Ej: Gómez Pérez" @input="limpiarError('apellidos')" />
              </FormField>
            </div>

            <FormField label="Número de cédula *" :error="errors.cedula">
              <div class="flex gap-2">
                <div class="relative flex-1">
                  <input
                    v-model="form.cedula"
                    type="text"
                    inputmode="numeric"
                    class="input pr-24"
                    :class="{ 'input-error': errors.cedula }"
                    placeholder="1053812345"
                    @blur="verificarDuplicado"
                    @input="limpiarError('cedula')"
                  />
                  <span
                    v-if="estadoCedula"
                    class="absolute right-2 top-1/2 -translate-y-1/2 text-xs font-bold"
                    :class="estadoCedula === 'duplicado' ? 'text-red-600' : 'text-green-600'"
                  >
                    {{ estadoCedula === 'duplicado' ? '⚠ Duplicado' : '✓ Disponible' }}
                  </span>
                </div>
                <button
                  type="button"
                  class="px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs whitespace-nowrap cursor-pointer"
                  @click="abrirRegistraduriaCenso(form.cedula)"
                >
                  🔍 Ver dónde vota (Registraduría)
                </button>
              </div>
            </FormField>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <FormField label="Teléfono / WhatsApp" :error="errors.telefono">
                <input v-model="form.telefono" type="tel" class="input"
                  :class="{ 'input-error': errors.telefono }" placeholder="3104528910" />
              </FormField>
              <FormField label="Correo electrónico">
                <input v-model="form.correo" type="email" class="input" placeholder="usuario@correo.com" />
              </FormField>
            </div>

            <FormField label="Dirección de residencia o barrio">
              <input v-model="form.direccion" type="text" class="input" placeholder="Carrera 5 #10-20, Barrio Chipre" />
            </FormField>
          </div>

          <!-- Ubicación Electoral -->
          <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4 shadow-xs">
            <h3 class="text-sm font-black text-slate-800 uppercase tracking-wider">Punto de Votación y Mesa (Centro Sur)</h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
              <FormField label="Municipio *" :error="errors.territorio_id">
                <select
                  v-model="form.territorio_id"
                  class="input"
                  :class="{ 'input-error': errors.territorio_id }"
                  @change="onMunicipioChange"
                >
                  <option value="">Selecciona municipio…</option>
                  <option v-for="m in municipiosDisponibles" :key="m.id" :value="m.id">
                    {{ m.nombre }}
                  </option>
                </select>
              </FormField>

              <FormField label="Puesto de votación" class="sm:col-span-2">
                <select
                  v-model="form.puesto_id"
                  class="input font-bold"
                  @change="onPuestoIndividualChange"
                >
                  <option value="">Seleccionar entre los {{ puestosDisponibles.length || todosLosPuestos.length }} puestos…</option>
                  <option v-for="p in (puestosDisponibles.length ? puestosDisponibles : todosLosPuestos)" :key="p.id" :value="p.id">
                    [{{ p.municipio }}] {{ p.nombre }} ({{ p.total_mesas }} mesas · {{ p.comuna || 'Cabecera' }})
                  </option>
                </select>
              </FormField>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <FormField :label="maxMesasPuesto ? `Mesa de votación (1 a ${maxMesasPuesto})` : 'Mesa de votación'">
                <input
                  v-model.number="form.mesa"
                  type="number"
                  min="1"
                  :max="maxMesasPuesto > 0 ? maxMesasPuesto : undefined"
                  class="input font-mono font-bold text-blue-700"
                  placeholder="Ej: 1"
                />
              </FormField>
              <FormField label="Observaciones / Líder que refirió">
                <input v-model="form.observaciones" type="text" class="input" placeholder="Ej: Planilla Líder Diana Loaiza" />
              </FormField>
            </div>
          </div>

          <div v-if="errors.general" class="rounded-xl bg-red-50 border border-red-200 p-3 text-xs text-red-700 font-bold">
            {{ errors.general }}
          </div>

          <div class="flex justify-end gap-3">
            <button type="button" class="btn-secondary" @click="$router.back()">Cancelar</button>
            <button type="submit" class="btn-primary" :disabled="saving">
              <LoadingSpinner v-if="saving" size="sm" />
              {{ saving ? 'Guardando…' : isEdit ? 'Guardar cambios' : '💾 Guardar Simpatizante' }}
            </button>
          </div>
        </form>
      </div>

      <!-- =========================================================================
           COLUMNA DERECHA (5 cols): MAPA INTERACTIVO Y FICHA DEL PUNTO DE VOTACIÓN
           ========================================================================= -->
      <div class="lg:col-span-5 space-y-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden sticky top-4">
          <div class="bg-slate-900 text-white px-4 py-3 flex items-center justify-between">
            <div>
              <span class="text-[10px] font-black uppercase tracking-wider text-emerald-400">
                📍 Visor Geográfico de Verificación en Vivo
              </span>
              <h3 class="text-sm font-black text-white truncate">
                {{ puestoSeleccionadoInfo ? puestoSeleccionadoInfo.nombre : 'Selecciona un Puesto para ver su Ubicación' }}
              </h3>
            </div>
            <button
              v-if="puestoSeleccionadoInfo"
              type="button"
              class="px-2.5 py-1 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-[11px] font-bold cursor-pointer"
              @click="$router.push({ name: 'mapa', query: { puesto_id: puestoSeleccionadoInfo.id } })"
            >
              🗺️ Abrir en Mapa Grande ↗
            </button>
          </div>

          <!-- Contenedor del Mapa Leaflet del Puesto -->
          <div ref="miniMapRef" class="w-full h-72 bg-slate-100" />

          <!-- Tarjeta de Información Completa del Puesto Seleccionado -->
          <div v-if="puestoSeleccionadoInfo" class="p-4 space-y-3 text-xs">
            <div class="flex items-start justify-between gap-2 pb-2 border-b border-slate-100">
              <div>
                <span class="px-2 py-0.5 rounded bg-blue-100 text-blue-800 font-black text-[10px] uppercase">
                  {{ puestoSeleccionadoInfo.municipio }} · {{ puestoSeleccionadoInfo.comuna || 'Cabecera' }}
                </span>
                <h4 class="text-base font-black text-slate-900 mt-1">{{ puestoSeleccionadoInfo.nombre }}</h4>
                <p class="text-xs text-slate-600">📍 Dirección: <strong>{{ puestoSeleccionadoInfo.direccion || 'Cabecera Municipal' }}</strong></p>
              </div>
              <span class="font-mono text-[11px] bg-slate-100 text-slate-700 font-bold px-2 py-1 rounded">
                {{ puestoSeleccionadoInfo.codigo }}
              </span>
            </div>

            <!-- Demografía y Mesas del Puesto en 4 recuadros claros -->
            <div class="grid grid-cols-4 gap-2 text-center">
              <div class="bg-pink-50 border border-pink-200 rounded-xl p-2">
                <p class="text-[9px] font-bold uppercase text-pink-700">👩 Mujeres</p>
                <p class="text-xs font-black text-pink-900 font-mono mt-0.5">{{ Number(puestoSeleccionadoInfo.mujeres || 0).toLocaleString('es-CO') }}</p>
              </div>
              <div class="bg-blue-50 border border-blue-200 rounded-xl p-2">
                <p class="text-[9px] font-bold uppercase text-blue-700">👨 Hombres</p>
                <p class="text-xs font-black text-blue-900 font-mono mt-0.5">{{ Number(puestoSeleccionadoInfo.hombres || 0).toLocaleString('es-CO') }}</p>
              </div>
              <div class="bg-amber-50 border border-amber-200 rounded-xl p-2">
                <p class="text-[9px] font-bold uppercase text-amber-800">📋 Censo</p>
                <p class="text-xs font-black text-slate-900 font-mono mt-0.5">{{ Number(puestoSeleccionadoInfo.censo_total || 0).toLocaleString('es-CO') }}</p>
              </div>
              <div class="bg-slate-50 border border-slate-200 rounded-xl p-2">
                <p class="text-[9px] font-bold uppercase text-slate-600">🗳️ Mesas</p>
                <p class="text-xs font-black text-slate-900 font-mono mt-0.5">1 a {{ puestoSeleccionadoInfo.total_mesas }}</p>
              </div>
            </div>

            <!-- Balance y Líder Encargado de ese Puesto -->
            <div class="bg-slate-50 rounded-xl p-3 border border-slate-200 flex items-center justify-between gap-2">
              <div>
                <p class="text-[10px] font-extrabold uppercase text-slate-400">👤 Líder Encargado del Puesto:</p>
                <p class="font-black text-slate-900">
                  {{ puestoSeleccionadoInfo.lider_puesto?.nombre || puestoSeleccionadoInfo.lider_comuna?.nombre || 'Sin jefe de puesto asignado' }}
                </p>
                <p v-if="puestoSeleccionadoInfo.lider_puesto || puestoSeleccionadoInfo.lider_comuna" class="text-[11px] font-mono text-blue-700">
                  📞 {{ (puestoSeleccionadoInfo.lider_puesto || puestoSeleccionadoInfo.lider_comuna).telefono }}
                </p>
              </div>
              <div class="text-right">
                <p class="text-[10px] font-bold uppercase text-blue-600">Simpatizantes allí</p>
                <p class="text-base font-black text-blue-800 font-mono">
                  {{ puestoSeleccionadoInfo.conteo ?? 0 }} / {{ puestoSeleccionadoInfo.meta_votos ?? Math.max(15, (puestoSeleccionadoInfo.total_mesas || 1) * 10) }}
                </p>
              </div>
            </div>
          </div>

          <div v-else class="p-5 text-center text-xs text-slate-500">
            Busca o selecciona cualquier puesto de votación a la izquierda para ver aquí su ubicación exacta en el mapa, dirección, rango de mesas y líder responsable.
          </div>
        </div>
      </div>

    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, onUnmounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ArrowLeftIcon } from '@heroicons/vue/24/outline'
import L from 'leaflet'
import 'leaflet/dist/leaflet.css'
import { simpatizanteService } from '@/services/simpatizanteService'
import { useToastStore }       from '@/stores/toast'
import { useMapaStore }        from '@/stores/mapa'
import FormField               from '@/components/ui/FormField.vue'
import LoadingSpinner          from '@/components/ui/LoadingSpinner.vue'
import api                     from '@/services/api'

const route  = useRoute()
const router = useRouter()
const toasts = useToastStore()
const mapa   = useMapaStore()

const id     = route.params.id
const isEdit = computed(() => !!id)

const modoCaptura = ref('planilla') // 'planilla' | 'individual'

/* ── Estado del Localizador Instantáneo de Puestos ── */
const busquedaPuestoGlobal     = ref('')
const textoPegadoRegistraduria = ref('')
const mensajeAutodeteccion     = ref('')
const cedulaConsultaRapida     = ref('')
const puestoSeleccionadoInfo   = ref(null)
const filaActivaIdx            = ref(0)
const puestoFijoPlanillaId     = ref(null)
const mensajeGuardadoPlanilla  = ref('')

/* ── Mapa Leaflet Integrado para ver el Punto de Votación ── */
const miniMapRef = ref(null)
let miniMap      = null
let miniMarker   = null

function initMiniMap() {
  if (!miniMapRef.value || miniMap) return
  miniMap = L.map(miniMapRef.value, {
    center: [5.0689, -75.5174],
    zoom: 12,
    zoomControl: true,
  })
  L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
    attribution: '&copy; Esri',
    maxZoom: 19,
  }).addTo(miniMap)
}

function centrarMiniMapaEnPuesto(puesto) {
  if (!puesto) return
  puestoSeleccionadoInfo.value = puesto
  if (!miniMap) initMiniMap()
  const lat = Number(puesto.latitud)
  const lng = Number(puesto.longitud)
  if (lat && lng && miniMap) {
    miniMap.flyTo([lat, lng], 16, { duration: 0.9 })
    if (miniMarker) miniMarker.remove()
    const customPinIcon = L.divIcon({
      className: 'bg-transparent border-0',
      html: `<div style="transform:translate(-50%,-100%);filter:drop-shadow(0 4px 6px rgba(0,0,0,0.35));">
        <svg width="30" height="36" viewBox="0 0 24 28" fill="none">
          <path d="M12 0C5.373 0 0 5.373 0 12C0 20.5 12 28 12 28C12 28 24 20.5 24 12C24 5.373 18.627 0 12 0Z" fill="#2563eb"/>
          <circle cx="12" cy="11" r="5.5" fill="#ffffff"/>
          <circle cx="12" cy="11" r="2.5" fill="#2563eb"/>
        </svg>
      </div>`,
      iconSize: [0, 0],
      iconAnchor: [0, 0],
      popupAnchor: [0, -34],
    })
    miniMarker = L.marker([lat, lng], { icon: customPinIcon })
      .addTo(miniMap)
      .bindPopup(`<strong>${puesto.nombre}</strong><br>${puesto.direccion || ''}<br><span style="color:#2563eb;font-weight:bold;">Mesas: 1 a ${puesto.total_mesas}</span>`)
      .openPopup()
  }
}

/* ── Catálogo Completo de los 137 Puestos de Centro Sur ── */
const todosLosPuestos = computed(() => mapa.puestos || [])

function norm(s) {
  return String(s || '')
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .trim()
}

const puestosCoincidentesBusqueda = computed(() => {
  const q = norm(busquedaPuestoGlobal.value)
  if (q.length < 2) return []
  return todosLosPuestos.value.filter(p =>
    norm(p.nombre).includes(q) ||
    norm(p.direccion).includes(q) ||
    norm(p.comuna).includes(q) ||
    norm(p.municipio).includes(q) ||
    norm(p.codigo).includes(q)
  ).slice(0, 12)
})

function seleccionarPuestoEnLocalizador(p) {
  busquedaPuestoGlobal.value = ''
  centrarMiniMapaEnPuesto(p)

  // Aplicarlo tanto al formulario individual como a la fila activa de la planilla
  if (p.territorio_id) {
    form.territorio_id = p.territorio_id
  }
  form.puesto_id = p.id

  if (modoCaptura.value === 'planilla' && filasPlanilla.value[filaActivaIdx.value]) {
    filasPlanilla.value[filaActivaIdx.value].puesto_id     = p.id
    filasPlanilla.value[filaActivaIdx.value].territorio_id = p.territorio_id
  }

  mensajeAutodeteccion.value = `✓ Punto ubicado: [${p.municipio}] ${p.nombre} — (${p.direccion || 'Cabecera'}) · Mesas 1 a ${p.total_mesas}`
}

/* ── Autodetección pegando el texto de la Registraduría ── */
function interpretarTextoRegistraduria() {
  const txt = norm(textoPegadoRegistraduria.value)
  if (txt.length < 4) return

  // 1. Detectar número de mesa si viene "mesa 14" o "mesa: 14"
  const matchMesa = txt.match(/mesa\s*[:#-]?\s*(\d{1,3})/i)
  const numMesa = matchMesa ? Number(matchMesa[1]) : null

  // 2. Buscar el puesto cuyos términos coincidan con el texto pegado
  let mejorPuesto = null
  let mejorPuntaje = 0

  todosLosPuestos.value.forEach(p => {
    const nomPuesto = norm(p.nombre)
    if (txt.includes(nomPuesto)) {
      mejorPuesto = p
      mejorPuntaje = 100
      return
    }
    const palabras = nomPuesto.split(/\s+/).filter(w => w.length > 3 && !['institucion', 'educativa', 'sede', 'colegio', 'escuela'].includes(w))
    let coincidencias = 0
    palabras.forEach(w => {
      if (txt.includes(w)) coincidencias++
    })
    if (coincidencias > mejorPuntaje) {
      mejorPuntaje = coincidencias
      mejorPuesto = p
    }
  })

  if (mejorPuesto && mejorPuntaje >= 1) {
    seleccionarPuestoEnLocalizador(mejorPuesto)
    if (numMesa) {
      form.mesa = numMesa
      if (filasPlanilla.value[filaActivaIdx.value]) {
        filasPlanilla.value[filaActivaIdx.value].mesa = numMesa
      }
      mensajeAutodeteccion.value += ` · Mesa #${numMesa} asignada`
    }
  }
}

/* ── Abrir Registraduría Oficial copiando la Cédula al Portapapeles ── */
function abrirRegistraduriaCenso(cedula, idxFila = null) {
  if (idxFila !== null) {
    filaActivaIdx.value = idxFila
  }
  const cedLimpia = String(cedula || form.cedula || '').replace(/\D/g, '')
  if (cedLimpia) {
    navigator.clipboard?.writeText(cedLimpia).catch(() => {})
    toasts.success(`Cédula ${cedLimpia} copiada al portapapeles. Pégala en la ventana de la Registraduría.`)
  }
  window.open(
    'https://wsp.registraduria.gov.co/censo/consultar/',
    'RegistraduriaCenso',
    'width=980,height=740,left=120,top=80'
  )
}

/* ── Modo Planilla Rápida (Varios Renglones) ── */
function crearFilaVacia() {
  const pFijo = puestoFijoPlanillaId.value
    ? todosLosPuestos.value.find(p => p.id === puestoFijoPlanillaId.value)
    : null
  return {
    cedula: '',
    nombres: '',
    apellidos: '',
    telefono: '',
    puesto_id: pFijo ? pFijo.id : null,
    territorio_id: pFijo ? pFijo.territorio_id : null,
    mesa: null,
  }
}

const filasPlanilla = ref(Array.from({ length: 8 }, () => ({
  cedula: '',
  nombres: '',
  apellidos: '',
  telefono: '',
  puesto_id: null,
  territorio_id: null,
  mesa: null,
})))

function agregarFilasPlanilla(cantidad = 5) {
  for (let i = 0; i < cantidad; i++) {
    filasPlanilla.value.push(crearFilaVacia())
  }
}

function limpiarPlanilla() {
  filasPlanilla.value = Array.from({ length: 8 }, () => crearFilaVacia())
  mensajeGuardadoPlanilla.value = ''
}

function aplicarPuestoFijoATodasLasFilas() {
  const p = todosLosPuestos.value.find(x => x.id === puestoFijoPlanillaId.value)
  if (!p) return
  centrarMiniMapaEnPuesto(p)
  filasPlanilla.value.forEach(f => {
    if (!f.puesto_id) {
      f.puesto_id     = p.id
      f.territorio_id = p.territorio_id
    }
  })
}

function seleccionarFilaPlanilla(idx) {
  filaActivaIdx.value = idx
  const fila = filasPlanilla.value[idx]
  if (fila?.puesto_id) {
    const p = todosLosPuestos.value.find(x => x.id === fila.puesto_id)
    if (p) centrarMiniMapaEnPuesto(p)
  }
}

function onPuestoFilaChange(fila, idx) {
  filaActivaIdx.value = idx
  const p = todosLosPuestos.value.find(x => x.id === fila.puesto_id)
  if (p) {
    fila.territorio_id = p.territorio_id
    centrarMiniMapaEnPuesto(p)
  }
}

function enfocarPuestoDeFila(fila) {
  const p = todosLosPuestos.value.find(x => x.id === fila.puesto_id)
  if (p) centrarMiniMapaEnPuesto(p)
}

const filasValidasPlanilla = computed(() =>
  filasPlanilla.value.filter(f =>
    f.cedula.trim().length >= 5 &&
    f.nombres.trim().length >= 2 &&
    f.apellidos.trim().length >= 2 &&
    f.puesto_id
  )
)

async function guardarPlanillaCompleta() {
  if (!filasValidasPlanilla.value.length || saving.value) return
  saving.value = true
  let guardados = 0
  let errores = 0

  for (const fila of filasValidasPlanilla.value) {
    const p = todosLosPuestos.value.find(x => x.id === fila.puesto_id)
    const territorioId = fila.territorio_id || p?.territorio_id || municipiosDisponibles.value[0]?.id || 2
    try {
      await simpatizanteService.create({
        campana_id: form.campana_id || 1,
        territorio_id: territorioId,
        puesto_id: fila.puesto_id,
        mesa: fila.mesa || 1,
        cedula: fila.cedula.trim(),
        nombres: fila.nombres.trim(),
        apellidos: fila.apellidos.trim(),
        telefono: fila.telefono.trim() || null,
      })
      guardados++
      // Limpiar la fila que ya se guardó con éxito
      fila.cedula = ''
      fila.nombres = ''
      fila.apellidos = ''
      fila.telefono = ''
      fila.mesa = null
    } catch {
      errores++
    }
  }

  saving.value = false
  await mapa.cargarPuestos(mapa.territorioActual?.id ?? null)

  if (guardados > 0) {
    mensajeGuardadoPlanilla.value = `✓ Se guardaron ${guardados} simpatizantes correctamente.`
    toasts.success(`Planilla procesada: ${guardados} simpatizantes registrados.`)
  }
  if (errores > 0) {
    toasts.error(`${errores} renglones no se pudieron guardar (verifique si la cédula ya estaba registrada).`)
  }
}

/* ── Formulario Individual ── */
const form = reactive({
  nombres: '', apellidos: '', cedula: '', telefono: '', correo: '',
  direccion: '', territorio_id: '', puesto_id: '', mesa: null,
  observaciones: '', campana_id: 1,
})
const errors = reactive({})
const saving = ref(false)
const estadoCedula = ref(null)

const municipiosDisponibles = ref([])
const puestosDisponibles    = ref([])
const loadingPuestos        = ref(false)

const maxMesasPuesto = computed(() => {
  if (!form.puesto_id) return null
  const p = todosLosPuestos.value.find(item => Number(item.id) === Number(form.puesto_id))
  return p?.total_mesas ?? null
})

function onPuestoIndividualChange() {
  const p = todosLosPuestos.value.find(item => Number(item.id) === Number(form.puesto_id))
  if (p) {
    if (p.territorio_id) form.territorio_id = p.territorio_id
    centrarMiniMapaEnPuesto(p)
  }
}

async function cargarCatalogosIniciales() {
  try {
    if (!mapa.puestos.length) {
      await mapa.cargarPuestos(null)
    }

    const campRes = await api.get('/campanas')
    const campanas = campRes.data?.data ?? []
    const activa = campanas.find(c => c.activa) ?? campanas[0]
    if (activa) form.campana_id = activa.id

    const raizRes = await api.get('/mapa')
    const raices = raizRes.data?.data ?? []
    if (raices.length === 1 && raices[0].tipo === 'departamento') {
      const hijosRes = await api.get(`/mapa/territorios/${raices[0].id}/hijos`)
      municipiosDisponibles.value = hijosRes.data?.data ?? []
    } else {
      municipiosDisponibles.value = raices
    }
  } catch (e) {
    console.error('Error cargando catálogos de ubicación', e)
  }
}

async function cargarPuestosDeTerritorio(territorioId) {
  if (!territorioId) {
    puestosDisponibles.value = []
    return
  }
  loadingPuestos.value = true
  try {
    const { data } = await api.get(`/mapa/territorios/${territorioId}/puestos`)
    puestosDisponibles.value = data.data ?? []
  } catch {
    puestosDisponibles.value = []
  } finally {
    loadingPuestos.value = false
  }
}

async function onMunicipioChange() {
  limpiarError('territorio_id')
  form.puesto_id = ''
  form.mesa = null
  await cargarPuestosDeTerritorio(form.territorio_id)
}

function limpiarError(field) { errors[field] = undefined }

async function verificarDuplicado() {
  if (!form.cedula || form.cedula.length < 5) return
  estadoCedula.value = 'verificando'
  try {
    const { data } = await simpatizanteService.buscarDuplicados(form.cedula, form.campana_id)
    estadoCedula.value = data.data?.length ? 'duplicado' : 'disponible'
  } catch {
    estadoCedula.value = null
  }
}

function validar() {
  Object.keys(errors).forEach((k) => delete errors[k])
  let ok = true
  if (!form.nombres.trim())   { errors.nombres   = 'Requerido'; ok = false }
  if (!form.apellidos.trim()) { errors.apellidos = 'Requerido'; ok = false }
  if (!form.cedula.trim())    { errors.cedula    = 'Requerido'; ok = false }
  if (!form.territorio_id)    { errors.territorio_id = 'Selecciona el municipio o el puesto'; ok = false }
  return ok
}

async function guardar() {
  if (!validar() || saving.value) return
  saving.value = true
  try {
    const payload = { ...form }
    if (isEdit.value) {
      await simpatizanteService.update(id, payload)
      toasts.success('Simpatizante actualizado correctamente')
    } else {
      await simpatizanteService.create(payload)
      toasts.success('Simpatizante creado correctamente')
    }
    router.push('/simpatizantes')
  } catch (e) {
    const data = e?.response?.data
    if (data?.errors) {
      Object.assign(errors, data.errors)
    } else {
      errors.general = data?.message ?? 'Error al guardar'
    }
  } finally {
    saving.value = false
  }
}

onMounted(async () => {
  initMiniMap()
  await cargarCatalogosIniciales()

  if (isEdit.value) {
    modoCaptura.value = 'individual'
    try {
      const { data } = await simpatizanteService.get(id)
      const s = data.data ?? data
      Object.assign(form, {
        nombres:       s.nombres,
        apellidos:     s.apellidos,
        cedula:        s.cedula,
        telefono:      s.telefono,
        correo:        s.correo,
        direccion:     s.direccion,
        territorio_id: s.territorio_id,
        puesto_id:     s.puesto_id ?? '',
        mesa:          s.mesa,
        observaciones: s.observaciones,
        campana_id:    s.campana_id ?? form.campana_id,
      })
      if (form.territorio_id) {
        await cargarPuestosDeTerritorio(form.territorio_id)
      }
      if (form.puesto_id) {
        const p = todosLosPuestos.value.find(x => Number(x.id) === Number(form.puesto_id))
        if (p) centrarMiniMapaEnPuesto(p)
      }
    } catch {
      toasts.error('Error al cargar el registro')
    }
  } else {
    if (route.query.territorio_id) {
      form.territorio_id = Number(route.query.territorio_id)
      await cargarPuestosDeTerritorio(form.territorio_id)
    }
    if (route.query.puesto_id) {
      const pId = Number(route.query.puesto_id)
      form.puesto_id = pId
      puestoFijoPlanillaId.value = pId
      aplicarPuestoFijoATodasLasFilas()
    }
    if (route.query.mesa) {
      form.mesa = Number(route.query.mesa)
    }
  }
})

onUnmounted(() => {
  miniMap?.remove()
  miniMap = null
})
</script>
