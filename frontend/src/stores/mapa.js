import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { mapaService } from '@/services/mapaService'
import { estadisticasService } from '@/services/estadisticasService'
import api from '@/services/api'

export const useMapaStore = defineStore('mapa', () => {
  /* ── Estado ───────────────────────────────────────────────── */
  const breadcrumb       = ref([])
  const territorioActual = ref(null)
  const hijos            = ref([])
  const puestos          = ref([])
  const estadisticas     = ref(null)
  const loading          = ref(false)
  const error            = ref(null)
  const campanas         = ref([])   // campañas disponibles para el usuario

  // campana_id se resuelve dinámicamente desde la API, no hardcodeado
  const filtros = ref({
    campana_id:        null,
    candidato_id:      null,
    estado:            null, // null | 'validado' | 'borrador' | 'pendiente_evidencia'
    ha_votado:         null, // null | 'votaron' | 'pendientes'
    cobertura_puestos: null, // null | 'con_votantes' | 'sin_votantes' | 'criticos' | 'meta_cumplida'
    busqueda_puesto:   '',
  })

  /* ── Parámetros limpios para enviar al backend ────────────── */
  const apiParams = computed(() => {
    const p = {}
    if (filtros.value.campana_id)   p.campana_id   = filtros.value.campana_id
    if (filtros.value.candidato_id) p.candidato_id = filtros.value.candidato_id
    if (filtros.value.estado)       p.estado       = filtros.value.estado
    if (filtros.value.ha_votado)    p.ha_votado    = filtros.value.ha_votado
    return p
  })

  /* ── Puestos filtrados en vivo (Cross-Filtering Mapa + Lista) ── */
  const puestosFiltrados = computed(() => {
    let lista = puestos.value
    const q = (filtros.value.busqueda_puesto || '').trim().toLowerCase()
    if (q) {
      lista = lista.filter(p =>
        (p.nombre || '').toLowerCase().includes(q) ||
        (p.direccion || '').toLowerCase().includes(q) ||
        (p.comuna || '').toLowerCase().includes(q)
      )
    }

    const cob = filtros.value.cobertura_puestos
    if (cob === 'con_votantes') {
      lista = lista.filter(p => (p.conteo ?? 0) > 0)
    } else if (cob === 'sin_votantes') {
      lista = lista.filter(p => (p.conteo ?? 0) === 0)
    } else if (cob === 'criticos') {
      lista = lista.filter(p => {
        const meta = Number(p.meta_votos || Math.max(15, (p.total_mesas || 1) * 10))
        return ((p.conteo ?? 0) / meta) * 100 < 35
      })
    } else if (cob === 'meta_cumplida') {
      lista = lista.filter(p => {
        const meta = Number(p.meta_votos || Math.max(15, (p.total_mesas || 1) * 10))
        return ((p.conteo ?? 0) / meta) * 100 >= 75
      })
    }

    return lista
  })

  /* ── Contador de filtros activos (excluyendo campana_id base) ── */
  const filtrosActivosCount = computed(() => {
    let c = 0
    if (filtros.value.estado)            c++
    if (filtros.value.ha_votado)         c++
    if (filtros.value.cobertura_puestos) c++
    if ((filtros.value.busqueda_puesto || '').trim()) c++
    if (filtros.value.candidato_id)      c++
    return c
  })

  /* ── Computed ─────────────────────────────────────────────── */
  const nivel       = computed(() => territorioActual.value?.tipo ?? 'departamento')
  const esMunicipio = computed(() => nivel.value === 'municipio')
  const esZona      = computed(() => ['vereda', 'barrio', 'corregimiento'].includes(nivel.value))
  const campanaActual = computed(() =>
    campanas.value.find(c => c.id === filtros.value.campana_id) ?? campanas.value[0] ?? null
  )

  /* ── Cargar campañas disponibles ───────────────────────────── */
  async function _cargarCampanas() {
    if (campanas.value.length) return   // ya cargadas
    try {
      const { data } = await api.get('/campanas')
      campanas.value = data.data ?? []
      // Seleccionar automáticamente la primera campaña activa
      const activa = campanas.value.find(c => c.activa) ?? campanas.value[0] ?? null
      if (activa && !filtros.value.campana_id) {
        filtros.value = { ...filtros.value, campana_id: activa.id }
      }
    } catch {
      // Sin campañas disponibles — el sistema funciona igual pero sin filtro de campaña
      campanas.value = []
    }
  }

  /* ── Acción principal: navegar ─────────────────────────────── */
  async function navegar(territorioId = null) {
    loading.value = true
    error.value   = null

    try {
      // Asegurar que las campañas estén cargadas antes de cualquier petición
      await _cargarCampanas()

      if (!territorioId) {
        await _cargarRaiz()
        return
      }
      await _cargarTerritorio(territorioId)
    } catch (e) {
      error.value = e?.response?.data?.message ?? 'Error al cargar datos'
      console.error('[mapa store]', e)
    } finally {
      loading.value = false
    }
  }

  /* ── Cargar nivel raíz (departamento → municipios) ────────── */
  async function _cargarRaiz() {
    puestos.value = []

    const [resumenRes, statsRes] = await Promise.allSettled([
      mapaService.resumen(apiParams.value),
      estadisticasService.generales(apiParams.value),
    ])

    if (resumenRes.status === 'rejected') throw resumenRes.reason

    const departamentos = resumenRes.value.data.data ?? []
    const generalStats  = statsRes.status === 'fulfilled' ? (statsRes.value.data.data ?? null) : null

    // Stats reales desde la API — sin fallbacks hardcodeados
    estadisticas.value = generalStats ?? {
      total_simpatizantes: 0, total_validados: 0, total_pendientes: 0,
      total_votaron: 0, sin_puesto: 0, porcentaje_validacion: 0,
    }

    if (departamentos.length === 1) {
      const caldas = departamentos[0]
      territorioActual.value = { ...caldas, tipo: 'departamento' }
      breadcrumb.value       = []
      const [hijosRes] = await Promise.all([
        mapaService.hijos(caldas.id, apiParams.value),
        _cargarPuestos(caldas.id),
      ])
      hijos.value = hijosRes.data.data ?? []
    } else {
      territorioActual.value = null
      breadcrumb.value       = []
      hijos.value            = departamentos
    }
  }

  /* ── Cargar un territorio específico (drill-down) ─────────── */
  async function _cargarTerritorio(id) {
    const [jerarquiaRes, hijosRes, statsRes] = await Promise.all([
      mapaService.jerarquia(id),
      mapaService.hijos(id, apiParams.value),
      mapaService.estadisticas(id, apiParams.value),
    ])

    const jerarquia = jerarquiaRes.data.data ?? []
    const actual    = jerarquia[jerarquia.length - 1] ?? null

    territorioActual.value = actual
    breadcrumb.value       = jerarquia.slice(0, -1)
    hijos.value            = hijosRes.data.data ?? []

    const raw = statsRes.data ?? {}
    const totalPorEstado = Object.values(raw.por_estado ?? {}).reduce((a, b) => a + Number(b), 0)
    const validados = Number(raw.por_estado?.validado ?? raw.total_validados ?? 0)
    const pendientes = totalPorEstado > 0
      ? Math.max(0, totalPorEstado - validados)
      : Number(raw.por_estado?.borrador ?? raw.total_pendientes ?? 0)

    estadisticas.value = {
      total_simpatizantes:   raw.total_simpatizantes ?? 0,
      total_validados:       validados,
      total_pendientes:      pendientes,
      total_votaron:         raw.total_votaron ?? 0,
      total_censo:           raw.total_censo ?? 0,
      total_mujeres:         raw.total_mujeres ?? 0,
      total_hombres:         raw.total_hombres ?? 0,
      total_mesas:           raw.total_mesas ?? 0,
      total_puestos:         raw.total_puestos ?? 0,
      meta_votos:            raw.meta_votos ?? 0,
      sin_puesto:            (raw.total_simpatizantes ?? 0) - (raw.con_puesto_mesa ?? 0),
      porcentaje_validacion: raw.total_simpatizantes > 0 ? Math.round((validados / raw.total_simpatizantes) * 100) : 0,
    }

    if (actual?.tipo === 'municipio' || esZona.value || hijos.value.length === 0) {
      await _cargarPuestos(id)
    } else {
      puestos.value = []
    }
  }

  /* ── Cargar puestos de un territorio ──────────────────────── */
  async function _cargarPuestos(territorioId) {
    try {
      const { data } = await mapaService.puestos(territorioId, apiParams.value)
      puestos.value = data.data ?? []
    } catch {
      puestos.value = []
    }
  }

  /* ── Acción pública para cargar puestos (usada en Power BI, Mando y Planillas) ── */
  async function cargarPuestos(territorioId = null) {
    await _cargarCampanas()
    let targetId = territorioId
    if (!targetId) {
      // Siempre cargar desde el territorio raíz (Subregión Centro Sur completa = 137 puestos)
      const raiz = breadcrumb.value.find(b => b.tipo === 'departamento')
      if (raiz?.id) {
        targetId = raiz.id
      } else {
        try {
          const { data } = await mapaService.resumen(apiParams.value)
          targetId = data.data?.[0]?.id ?? 1
        } catch {
          targetId = 1
        }
      }
    }
    await _cargarPuestos(targetId)
  }

  /* ── Cambiar filtros y recargar (solo recarga API si cambian filtros de servidor) ── */
  function setFiltros(nuevos) {
    const prevApi = JSON.stringify(apiParams.value)
    filtros.value = { ...filtros.value, ...nuevos }
    const nextApi = JSON.stringify(apiParams.value)

    if (prevApi !== nextApi) {
      navegar(territorioActual.value?.id ?? null)
    }
  }

  /* ── Alternar un filtro en 1 clic (Cross-Filter Widget) ───── */
  function toggleFiltro(campo, valor) {
    const nuevoValor = filtros.value[campo] === valor ? null : valor
    setFiltros({ [campo]: nuevoValor })
  }

  /* ── Limpiar filtros conservando la campaña activa ─────────── */
  function limpiarFiltros() {
    setFiltros({
      candidato_id:      null,
      estado:            null,
      ha_votado:         null,
      cobertura_puestos: null,
      busqueda_puesto:   '',
    })
  }

  /* ── Actualizar meta de un municipio / territorio ─────────── */
  async function actualizarMetaTerritorio(territorioId, metaVotos) {
    const { data } = await api.patch(`/mapa/territorios/${territorioId}/meta`, {
      meta_votos: Number(metaVotos),
    })
    const nuevaMeta = Number(data?.data?.meta_votos ?? metaVotos)

    // Actualizar en hijos (si estamos en vista Centro Sur)
    const hijo = hijos.value.find(h => Number(h.id) === Number(territorioId))
    if (hijo) hijo.meta_votos = nuevaMeta

    // Actualizar en territorioActual y estadisticas
    if (territorioActual.value && Number(territorioActual.value.id) === Number(territorioId)) {
      territorioActual.value = { ...territorioActual.value, meta_votos: nuevaMeta }
      if (estadisticas.value) {
        estadisticas.value = { ...estadisticas.value, meta_votos: nuevaMeta }
      }
    } else if (estadisticas.value && hijos.value.length > 0 && territorioActual.value?.tipo === 'departamento') {
      const suma = hijos.value.reduce((s, h) => s + Number(h.meta_votos || 0), 0)
      if (suma > 0) estadisticas.value = { ...estadisticas.value, meta_votos: suma }
    }

    // Actualizar meta_municipio en los puestos cargados de ese territorio
    puestos.value = puestos.value.map(p =>
      Number(p.territorio_id) === Number(territorioId)
        ? { ...p, meta_municipio: nuevaMeta }
        : p
    )

    return data?.data
  }

  /* ── Actualizar meta de un puesto de votación ─────────────── */
  async function actualizarMetaPuesto(puestoId, metaVotos) {
    const { data } = await api.patch(`/mapa/puestos/${puestoId}/meta`, {
      meta_votos: Number(metaVotos),
      ...apiParams.value,
    })
    const res = data?.data
    if (res) {
      puestos.value = puestos.value.map(p => {
        if (Number(p.id) !== Number(puestoId)) return p
        const conteo = Number(p.conteo ?? res.conteo ?? 0)
        const meta = Number(res.meta_votos)
        const faltantes = Math.max(0, meta - conteo)
        const pctMeta = meta > 0 ? Math.min(100, Math.round((conteo / meta) * 100)) : 0
        return {
          ...p,
          meta_votos: meta,
          faltantes,
          porcentaje_meta: pctMeta,
          lider_puesto: p.lider_puesto ? { ...p.lider_puesto, meta_votos: meta } : null,
        }
      })
    }
    return res
  }

  /* ── Reset ────────────────────────────────────────────────── */
  function reset() {
    breadcrumb.value       = []
    territorioActual.value = null
    hijos.value            = []
    puestos.value          = []
    estadisticas.value     = null
    error.value            = null
  }

  return {
    breadcrumb, territorioActual, hijos, puestos, puestosFiltrados,
    estadisticas, loading, error, filtros, filtrosActivosCount,
    campanas, campanaActual,
    nivel, esMunicipio, esZona,
    navegar, cargarPuestos, actualizarMetaTerritorio, actualizarMetaPuesto,
    setFiltros, toggleFiltro, limpiarFiltros, reset,
  }
})
