<template>
  <div class="min-h-screen bg-slate-100 flex flex-col">
    <!-- Barra Superior del Portal de Colaboradores -->
    <header class="bg-slate-900 text-white shadow-md">
      <div class="max-w-6xl mx-auto px-4 sm:px-6 py-3.5 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-9 h-9 rounded-xl bg-blue-600 flex items-center justify-center text-base font-black flex-shrink-0">
            🗳️
          </div>
          <div class="min-w-0">
            <p class="text-[10px] font-bold uppercase tracking-wider text-blue-300 truncate">
              Portal de Colaboradores · Caldas
            </p>
            <h1 class="text-sm sm:text-base font-black truncate">
              {{ resumen.colaborador?.nombre || auth.user?.name || 'Mis Referidos' }}
            </h1>
          </div>
        </div>

        <div class="flex items-center gap-2 flex-shrink-0">
          <button
            v-if="!auth.isReferidor"
            type="button"
            class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs font-bold text-slate-200 transition cursor-pointer"
            @click="$router.push('/mapa')"
          >
            ← Volver al Mapa
          </button>
          <button
            type="button"
            class="px-3 py-1.5 rounded-lg bg-rose-600/90 hover:bg-rose-600 text-xs font-bold text-white transition cursor-pointer"
            @click="cerrarSesion"
          >
            Salir
          </button>
        </div>
      </div>
    </header>

    <main class="max-w-6xl w-full mx-auto px-4 sm:px-6 py-6 space-y-6 flex-1">
      <!-- Tarjetas de Avance Personal vs Meta -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-blue-200 p-4 shadow-xs">
          <p class="text-[11px] font-extrabold uppercase tracking-wider text-blue-600">Mis Referidos Cargados</p>
          <p class="text-3xl font-black text-slate-900 mt-1 font-mono">{{ resumen.total_cargados }}</p>
          <p class="text-xs text-emerald-700 font-semibold mt-1">✓ Cargados y validados en el sistema</p>
        </div>

        <div class="bg-white rounded-2xl border border-amber-200 p-4 shadow-xs">
          <p class="text-[11px] font-extrabold uppercase tracking-wider text-amber-700">Mi Meta Asignada</p>
          <p class="text-3xl font-black text-slate-900 mt-1 font-mono">{{ resumen.meta_referidos }}</p>
          <p class="text-xs font-bold mt-1" :class="resumen.faltantes > 0 ? 'text-rose-600' : 'text-emerald-700'">
            {{ resumen.faltantes > 0 ? `Te faltan ${resumen.faltantes} referidos` : '🎉 ¡Meta cumplida!' }}
          </p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex flex-col justify-between">
          <div class="flex items-center justify-between">
            <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Cumplimiento</p>
            <span
              class="px-2 py-0.5 rounded-full text-xs font-black"
              :class="resumen.porcentaje >= 100 ? 'bg-emerald-100 text-emerald-800' : resumen.porcentaje >= 50 ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800'"
            >
              {{ resumen.porcentaje }}%
            </span>
          </div>
          <div class="w-full h-3 bg-slate-100 rounded-full overflow-hidden my-3">
            <div
              class="h-full rounded-full transition-all duration-500"
              :class="resumen.porcentaje >= 100 ? 'bg-emerald-500' : resumen.porcentaje >= 50 ? 'bg-blue-600' : 'bg-amber-500'"
              :style="{ width: Math.max(4, resumen.porcentaje) + '%' }"
            />
          </div>
          <p class="text-[11px] text-slate-500 truncate">
            📍 {{ resumen.colaborador?.municipio || 'Caldas' }}
            <span v-if="resumen.colaborador?.comuna"> · {{ resumen.colaborador.comuna }}</span>
          </p>
        </div>
      </div>

      <!-- Formulario de Nuevo Referido con Control Estricto por Cédula -->
      <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
          <div>
            <h2 class="text-base font-black text-slate-900">➕ Registrar Nuevo Referido</h2>
            <p class="text-xs text-slate-500">
              Ingresa primero la cédula para verificar automáticamente que no esté repetida en el sistema.
            </p>
          </div>
          <a
            href="https://wsp.registraduria.gov.co/censo/consultar"
            target="_blank"
            rel="noopener"
            class="px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-xs font-bold transition"
          >
            🏛️ Consultar Puesto en Registraduría ↗
          </a>
        </div>

        <form class="p-5 space-y-4" @submit.prevent="guardarReferido">
          <!-- Paso 1: Cédula con verificación en vivo -->
          <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
            <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">
              1. Número de Cédula (CC) del Referido *
            </label>
            <div class="flex flex-col sm:flex-row gap-2">
              <input
                v-model.trim="form.cedula"
                type="text"
                inputmode="numeric"
                required
                placeholder="Digita la cédula sin puntos ni espacios"
                class="flex-1 px-3.5 py-2.5 text-base font-mono font-bold border rounded-xl bg-white outline-none transition"
                :class="estadoCedula === 'duplicada'
                  ? 'border-rose-500 ring-2 ring-rose-100 text-rose-800'
                  : estadoCedula === 'disponible'
                    ? 'border-emerald-500 ring-2 ring-emerald-100 text-emerald-900'
                    : 'border-slate-300 focus:border-blue-500'"
                @input="onCedulaInput"
                @blur="verificarCedula"
              />
              <button
                type="button"
                :disabled="verificandoCC || !form.cedula"
                class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition cursor-pointer disabled:opacity-50 whitespace-nowrap"
                @click="verificarCedula"
              >
                {{ verificandoCC ? 'Consultando…' : '🔍 Verificar Cédula' }}
              </button>
            </div>

            <!-- Banner de resultado de verificación -->
            <div
              v-if="mensajeCedula"
              class="mt-2.5 px-3.5 py-2.5 rounded-xl text-xs font-bold flex items-center gap-2"
              :class="estadoCedula === 'duplicada'
                ? 'bg-rose-100 text-rose-900 border border-rose-300'
                : estadoCedula === 'disponible'
                  ? 'bg-emerald-100 text-emerald-900 border border-emerald-300'
                  : 'bg-amber-100 text-amber-900 border border-amber-300'"
            >
              <span>{{ estadoCedula === 'duplicada' ? '⛔' : estadoCedula === 'disponible' ? '✅' : '⚠️' }}</span>
              <span>{{ mensajeCedula }}</span>
            </div>
          </div>

          <!-- Alerta de éxito o error general -->
          <div v-if="alertaExito" class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-bold text-emerald-800">
            ✅ {{ alertaExito }}
          </div>
          <div v-if="alertaError" class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs font-bold text-rose-800">
            ⛔ {{ alertaError }}
          </div>

          <!-- Paso 2: Datos personales completos -->
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Nombres *</label>
              <input
                v-model.trim="form.nombres"
                type="text"
                required
                :disabled="estadoCedula === 'duplicada'"
                placeholder="Nombres completos"
                class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:border-blue-500 outline-none disabled:bg-slate-100"
              />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Apellidos *</label>
              <input
                v-model.trim="form.apellidos"
                type="text"
                required
                :disabled="estadoCedula === 'duplicada'"
                placeholder="Apellidos completos"
                class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:border-blue-500 outline-none disabled:bg-slate-100"
              />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Teléfono / Celular *</label>
              <input
                v-model.trim="form.telefono"
                type="tel"
                required
                :disabled="estadoCedula === 'duplicada'"
                placeholder="Ej. 3101234567"
                class="w-full px-3 py-2 text-sm font-mono border border-slate-300 rounded-xl focus:border-blue-500 outline-none disabled:bg-slate-100"
              />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Correo electrónico (opcional)</label>
              <input
                v-model.trim="form.correo"
                type="email"
                :disabled="estadoCedula === 'duplicada'"
                placeholder="correo@ejemplo.com"
                class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:border-blue-500 outline-none disabled:bg-slate-100"
              />
            </div>
          </div>

          <!-- Paso 3: Dirección y Ubicación Electoral (Municipio → Puesto → Mesa) -->
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Dirección / Barrio *</label>
              <input
                v-model.trim="form.direccion"
                type="text"
                required
                :disabled="estadoCedula === 'duplicada'"
                placeholder="Ej. Cra 23 # 45-10 Barrio Centro"
                class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:border-blue-500 outline-none disabled:bg-slate-100"
              />
            </div>

            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Municipio de Votación *</label>
              <select
                v-model="form.territorio_id"
                required
                :disabled="estadoCedula === 'duplicada'"
                class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl bg-white focus:border-blue-500 outline-none disabled:bg-slate-100"
                @change="onMunicipioChange"
              >
                <option value="">Selecciona municipio…</option>
                <option v-for="m in municipios" :key="m.id" :value="m.id">{{ m.nombre }}</option>
              </select>
            </div>

            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Puesto de Votación *</label>
              <select
                v-model="form.puesto_id"
                required
                :disabled="!form.territorio_id || estadoCedula === 'duplicada'"
                class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl bg-white focus:border-blue-500 outline-none disabled:bg-slate-100"
                @change="form.mesa = ''"
              >
                <option value="">
                  {{ form.territorio_id ? `Selecciona puesto (${puestosDelMunicipio.length})…` : 'Primero elige municipio' }}
                </option>
                <option v-for="p in puestosDelMunicipio" :key="p.id" :value="p.id">
                  {{ p.nombre }} ({{ p.total_mesas }} mesas)
                </option>
              </select>
            </div>

            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">
                Mesa *
                <span v-if="puestoSeleccionado" class="text-[10px] text-slate-400 font-normal">
                  (1 a {{ puestoSeleccionado.total_mesas }})
                </span>
              </label>
              <input
                v-model.number="form.mesa"
                type="number"
                min="1"
                :max="puestoSeleccionado?.total_mesas || 200"
                required
                :disabled="!form.puesto_id || estadoCedula === 'duplicada'"
                placeholder="Ej. 4"
                class="w-full px-3 py-2 text-sm font-mono border border-slate-300 rounded-xl focus:border-blue-500 outline-none disabled:bg-slate-100"
              />
            </div>
          </div>

          <div class="flex items-center justify-end pt-2 border-t border-slate-100">
            <button
              type="submit"
              :disabled="guardando || estadoCedula === 'duplicada'"
              class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-black shadow-md transition cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
            >
              {{ guardando ? 'Guardando referido…' : '💾 Guardar Referido' }}
            </button>
          </div>
        </form>
      </div>

      <!-- Tabla de Mis Referidos Registrados -->
      <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
          <h3 class="text-sm font-black text-slate-900">
            📋 Lista de Mis Referidos ({{ referidos.length }})
          </h3>
          <span class="text-xs text-slate-500">Solo tú y la coordinación pueden ver tu lista</span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-xs">
            <thead>
              <tr class="bg-slate-900 text-slate-200 text-left uppercase tracking-wider text-[10px]">
                <th class="px-4 py-3">#</th>
                <th class="px-4 py-3">Cédula</th>
                <th class="px-4 py-3">Nombre Completo</th>
                <th class="px-4 py-3">Teléfono</th>
                <th class="px-4 py-3">Municipio</th>
                <th class="px-4 py-3">Puesto y Mesa</th>
                <th class="px-4 py-3 text-center">Estado</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="(r, idx) in referidos" :key="r.id" class="hover:bg-slate-50">
                <td class="px-4 py-3 font-mono text-slate-400">{{ referidos.length - idx }}</td>
                <td class="px-4 py-3 font-mono font-bold text-slate-900">{{ r.cedula }}</td>
                <td class="px-4 py-3 font-bold text-slate-900">{{ r.nombres }} {{ r.apellidos }}</td>
                <td class="px-4 py-3 font-mono text-slate-700">{{ r.telefono || '—' }}</td>
                <td class="px-4 py-3 font-semibold text-slate-700">{{ r.territorio || '—' }}</td>
                <td class="px-4 py-3 text-slate-700">
                  <span class="font-semibold">{{ r.puesto || '—' }}</span>
                  <span v-if="r.mesa" class="ml-1.5 px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 font-mono font-bold">
                    Mesa {{ r.mesa }}
                  </span>
                </td>
                <td class="px-4 py-3 text-center">
                  <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">
                    ✓ Cargado
                  </span>
                </td>
              </tr>
              <tr v-if="!loadingLista && referidos.length === 0">
                <td colspan="7" class="px-4 py-10 text-center text-slate-400">
                  Aún no has cargado ningún referido. ¡Empieza registrando el primero arriba!
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import api from '@/services/api'

const router = useRouter()
const auth   = useAuthStore()

const municipios     = ref([])
const todosPuestos   = ref([])
const referidos      = ref([])
const loadingLista   = ref(false)
const guardando      = ref(false)
const verificandoCC  = ref(false)
const estadoCedula   = ref('') // '' | 'disponible' | 'duplicada' | 'invalida'
const mensajeCedula  = ref('')
const alertaExito    = ref('')
const alertaError    = ref('')

const resumen = reactive({
  total_cargados: 0,
  meta_referidos: 15,
  faltantes: 15,
  porcentaje: 0,
  colaborador: null,
})

const form = reactive({
  cedula: '',
  nombres: '',
  apellidos: '',
  telefono: '',
  correo: '',
  direccion: '',
  territorio_id: '',
  puesto_id: '',
  mesa: '',
})

const puestosDelMunicipio = computed(() => {
  if (!form.territorio_id) return []
  return todosPuestos.value.filter(p => Number(p.territorio_id) === Number(form.territorio_id))
})

const puestoSeleccionado = computed(() => {
  if (!form.puesto_id) return null
  return todosPuestos.value.find(p => Number(p.id) === Number(form.puesto_id)) || null
})

function onCedulaInput() {
  estadoCedula.value = ''
  mensajeCedula.value = ''
  alertaError.value = ''
}

function onMunicipioChange() {
  form.puesto_id = ''
  form.mesa = ''
}

async function verificarCedula() {
  const limpia = String(form.cedula || '').replace(/\D+/g, '')
  if (!limpia) {
    estadoCedula.value = ''
    mensajeCedula.value = ''
    return
  }
  form.cedula = limpia
  verificandoCC.value = true
  try {
    const { data } = await api.post('/referidos/verificar-cedula', { cedula: limpia })
    if (!data.valida) {
      estadoCedula.value = 'invalida'
      mensajeCedula.value = data.message
    } else if (data.existe) {
      estadoCedula.value = 'duplicada'
      mensajeCedula.value = data.message
    } else {
      estadoCedula.value = 'disponible'
      mensajeCedula.value = data.message
    }
  } catch {
    estadoCedula.value = ''
    mensajeCedula.value = ''
  } finally {
    verificandoCC.value = false
  }
}

async function guardarReferido() {
  alertaExito.value = ''
  alertaError.value = ''

  if (estadoCedula.value === 'duplicada') {
    alertaError.value = 'Esta cédula ya está registrada en el sistema. No se permiten duplicados.'
    return
  }

  guardando.value = true
  try {
    const { data } = await api.post('/referidos', {
      ...form,
      territorio_id: Number(form.territorio_id),
      puesto_id: Number(form.puesto_id),
      mesa: Number(form.mesa),
    })

    alertaExito.value = `Referido ${data.data.nombres} ${data.data.apellidos} (CC ${data.data.cedula}) cargado exitosamente.`

    // Limpiar formulario para el siguiente referido (conservando municipio para agilizar)
    form.cedula    = ''
    form.nombres   = ''
    form.apellidos = ''
    form.telefono  = ''
    form.correo    = ''
    form.direccion = ''
    form.puesto_id = ''
    form.mesa      = ''
    estadoCedula.value  = ''
    mensajeCedula.value = ''

    await cargarMisReferidos()
  } catch (e) {
    const resp = e?.response?.data
    if (resp?.duplicado) {
      estadoCedula.value = 'duplicada'
      mensajeCedula.value = resp.message
    }
    alertaError.value = resp?.message || 'No se pudo guardar el referido. Verifica los campos.'
  } finally {
    guardando.value = false
  }
}

async function cargarCatalogos() {
  try {
    const { data } = await api.get('/referidos/catalogos')
    municipios.value   = data.municipios ?? []
    todosPuestos.value = data.puestos ?? []
  } catch (e) {
    console.error('Error cargando catálogos de referidos', e)
  }
}

async function cargarMisReferidos() {
  loadingLista.value = true
  try {
    const { data } = await api.get('/referidos')
    referidos.value = data.data ?? []
    if (data.resumen) {
      Object.assign(resumen, data.resumen)
    }
  } catch (e) {
    console.error('Error cargando mis referidos', e)
  } finally {
    loadingLista.value = false
  }
}

async function cerrarSesion() {
  await auth.logout()
  router.push('/login')
}

onMounted(async () => {
  await Promise.all([cargarCatalogos(), cargarMisReferidos()])
})
</script>
