/**
 * Composable para cargar y acceder a las campañas disponibles del usuario.
 * Cachea el resultado para evitar múltiples llamadas a la API.
 */
import { ref } from 'vue'
import api from '@/services/api'

const campanas        = ref([])
const campanaActiva   = ref(null)
const cargando        = ref(false)
let   cargaPromesa    = null  // singleton de carga

export function useCampanas() {
  async function cargar() {
    if (campanas.value.length) return  // ya cargadas
    if (cargaPromesa) return cargaPromesa  // evitar doble fetch

    cargando.value = true
    cargaPromesa = api.get('/campanas')
      .then(({ data }) => {
        campanas.value      = data.data ?? []
        // Seleccionar la primera campaña activa como predeterminada
        campanaActiva.value = campanas.value.find(c => c.activa) ?? campanas.value[0] ?? null
      })
      .catch(() => { campanas.value = [] })
      .finally(() => { cargando.value = false; cargaPromesa = null })

    return cargaPromesa
  }

  function setCampanaActiva(campana) {
    campanaActiva.value = campana
  }

  return {
    campanas,
    campanaActiva,
    cargando,
    cargar,
    setCampanaActiva,
  }
}
