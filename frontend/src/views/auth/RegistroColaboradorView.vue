<template>
  <div class="min-h-screen bg-gradient-to-br from-slate-900 via-blue-950 to-slate-900 flex items-center justify-center p-4 py-8">
    <div class="w-full max-w-xl bg-white rounded-2xl shadow-2xl overflow-hidden border border-slate-200/80">
      <!-- Encabezado -->
      <div class="bg-slate-900 px-6 py-5 text-white">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-blue-600 flex items-center justify-center text-lg font-black shadow">
            🗳️
          </div>
          <div>
            <p class="text-[11px] font-bold uppercase tracking-wider text-blue-300">
              Mapa Electoral Caldas · Portal de Referidos
            </p>
            <h1 class="text-xl font-black tracking-tight">
              Registro de Colaborador
            </h1>
          </div>
        </div>
        <p class="text-xs text-slate-300 mt-2">
          Crea tu cuenta en 1 minuto para empezar a cargar tus referidos con control automático por cédula.
        </p>
      </div>

      <!-- Formulario -->
      <form class="p-6 space-y-4" @submit.prevent="registrar">
        <div
          v-if="errorGeneral"
          class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs font-semibold text-rose-800"
        >
          ⚠️ {{ errorGeneral }}
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Nombres *</label>
            <input
              v-model.trim="form.nombres"
              type="text"
              required
              placeholder="Ej. Carlos Andrés"
              class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none"
            />
            <p v-if="errores.nombres" class="text-[11px] text-rose-600 mt-1">{{ errores.nombres[0] }}</p>
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Apellidos *</label>
            <input
              v-model.trim="form.apellidos"
              type="text"
              required
              placeholder="Ej. Gómez Restrepo"
              class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none"
            />
            <p v-if="errores.apellidos" class="text-[11px] text-rose-600 mt-1">{{ errores.apellidos[0] }}</p>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Cédula (CC) *</label>
            <input
              v-model.trim="form.cedula"
              type="text"
              inputmode="numeric"
              required
              placeholder="Solo números, sin puntos"
              class="w-full px-3 py-2 text-sm font-mono border border-slate-300 rounded-xl focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none"
            />
            <p v-if="errores.cedula" class="text-[11px] text-rose-600 mt-1">{{ errores.cedula[0] }}</p>
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Teléfono / WhatsApp *</label>
            <input
              v-model.trim="form.telefono"
              type="tel"
              required
              placeholder="Ej. 3101234567"
              class="w-full px-3 py-2 text-sm font-mono border border-slate-300 rounded-xl focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none"
            />
            <p v-if="errores.telefono" class="text-[11px] text-rose-600 mt-1">{{ errores.telefono[0] }}</p>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Municipio (Caldas) *</label>
            <select
              v-model="form.municipio"
              required
              class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none"
            >
              <option value="">Selecciona tu municipio…</option>
              <option v-for="m in municipios" :key="m.id || m.label" :value="m.nombre || m.label">
                {{ m.nombre || m.label }}
              </option>
            </select>
            <p v-if="errores.municipio" class="text-[11px] text-rose-600 mt-1">{{ errores.municipio[0] }}</p>
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Comuna / Corregimiento / Barrio *</label>
            <input
              v-model.trim="form.comuna"
              type="text"
              required
              placeholder="Ej. Comuna 8 Palogrande / Centro"
              class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none"
            />
            <p v-if="errores.comuna" class="text-[11px] text-rose-600 mt-1">{{ errores.comuna[0] }}</p>
          </div>
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Dependencia / Entidad / Área (opcional)</label>
          <input
            v-model.trim="form.dependencia"
            type="text"
            placeholder="Ej. Secretaría, Oficina, Grupo o Coordinador"
            class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none"
          />
        </div>

        <div class="border-t border-slate-100 pt-3 space-y-4">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Correo electrónico (para iniciar sesión) *</label>
            <input
              v-model.trim="form.email"
              type="email"
              required
              placeholder="tucorreo@ejemplo.com"
              class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none"
            />
            <p v-if="errores.email" class="text-[11px] text-rose-600 mt-1">{{ errores.email[0] }}</p>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Contraseña (mín. 6 caracteres) *</label>
              <input
                v-model="form.password"
                type="password"
                required
                minlength="6"
                placeholder="••••••••"
                class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none"
              />
              <p v-if="errores.password" class="text-[11px] text-rose-600 mt-1">{{ errores.password[0] }}</p>
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Confirmar contraseña *</label>
              <input
                v-model="form.password_confirmation"
                type="password"
                required
                minlength="6"
                placeholder="••••••••"
                class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none"
              />
            </div>
          </div>
        </div>

        <button
          type="submit"
          :disabled="loading"
          class="w-full py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-black text-sm shadow-lg transition cursor-pointer disabled:opacity-50"
        >
          {{ loading ? 'Creando tu cuenta…' : '✅ Registrarme y empezar a cargar referidos' }}
        </button>

        <p class="text-center text-xs text-slate-500 pt-1">
          ¿Ya tienes cuenta?
          <RouterLink to="/login" class="font-bold text-blue-600 hover:underline">
            Inicia sesión aquí
          </RouterLink>
        </p>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useRouter, RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { MUNICIPIOS_CALDAS } from '@/constants/caldas'
import api from '@/services/api'

const router = useRouter()
const auth   = useAuthStore()

const municipios   = ref(MUNICIPIOS_CALDAS.map(m => ({ nombre: m.label })))
const loading      = ref(false)
const errorGeneral = ref('')
const errores      = ref({})

const form = reactive({
  nombres: '',
  apellidos: '',
  cedula: '',
  telefono: '',
  municipio: '',
  comuna: '',
  dependencia: '',
  email: '',
  password: '',
  password_confirmation: '',
})

async function cargarMunicipios() {
  try {
    const { data } = await api.get('/publico/municipios')
    if (Array.isArray(data?.data) && data.data.length) {
      municipios.value = data.data
    }
  } catch {
    // Fallback a lista estática MUNICIPIOS_CALDAS
  }
}

async function registrar() {
  errorGeneral.value = ''
  errores.value = {}
  loading.value = true
  try {
    const { data } = await api.post('/auth/registro-colaborador', form)
    auth.setSession(data)
    router.push('/mis-referidos')
  } catch (e) {
    const resp = e?.response?.data
    if (resp?.errors) {
      errores.value = resp.errors
      errorGeneral.value = resp.message || 'Revisa los campos marcados en rojo.'
    } else {
      errorGeneral.value = resp?.message || 'No se pudo completar el registro. Intenta nuevamente.'
    }
  } finally {
    loading.value = false
  }
}

onMounted(cargarMunicipios)
</script>
