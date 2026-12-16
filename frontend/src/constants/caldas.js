/**
 * Catálogo oficial del Departamento de Caldas: 6 Subregiones y 27 Municipios (DIVIPOLE 2026).
 * Fuente única de verdad para /mapa, /power-bi y /estructura-mando.
 */

export const SUBREGIONES_CALDAS = [
  { key: 'Centro Sur',         label: 'Centro Sur',         color: '#2563eb', badgeBg: 'bg-blue-50 text-blue-800 border-blue-200' },
  { key: 'Magdalena Caldense', label: 'Magdalena Caldense', color: '#059669', badgeBg: 'bg-emerald-50 text-emerald-800 border-emerald-200' },
  { key: 'Alto Occidente',     label: 'Alto Occidente',     color: '#7c3aed', badgeBg: 'bg-violet-50 text-violet-800 border-violet-200' },
  { key: 'Bajo Occidente',     label: 'Bajo Occidente',     color: '#d97706', badgeBg: 'bg-amber-50 text-amber-800 border-amber-200' },
  { key: 'Norte',              label: 'Norte',              color: '#0284c7', badgeBg: 'bg-sky-50 text-sky-800 border-sky-200' },
  { key: 'Alto Oriente',       label: 'Alto Oriente',       color: '#e11d48', badgeBg: 'bg-rose-50 text-rose-800 border-rose-200' },
]

export const SUBREGION_COLOR_MAP = Object.fromEntries(
  SUBREGIONES_CALDAS.map(s => [s.key, s.color])
)

export const MUNICIPIOS_CALDAS = [
  // 1. Centro Sur (5)
  { key: 'MANIZALES',   label: 'Manizales',   codigo: '17001', subregion: 'Centro Sur',         color: '#2563eb', metaBase: 1500 },
  { key: 'VILLAMARIA',  label: 'Villamaría',  codigo: '17873', subregion: 'Centro Sur',         color: '#16a34a', metaBase: 450 },
  { key: 'CHINCHINA',   label: 'Chinchiná',   codigo: '17174', subregion: 'Centro Sur',         color: '#8b5cf6', metaBase: 420 },
  { key: 'NEIRA',       label: 'Neira',       codigo: '17486', subregion: 'Centro Sur',         color: '#0284c7', metaBase: 220 },
  { key: 'PALESTINA',   label: 'Palestina',   codigo: '17524', subregion: 'Centro Sur',         color: '#e11d48', metaBase: 180 },
  // 2. Magdalena Caldense (4)
  { key: 'LA DORADA',   label: 'La Dorada',   codigo: '17380', subregion: 'Magdalena Caldense', color: '#059669', metaBase: 500 },
  { key: 'SAMANA',      label: 'Samaná',      codigo: '17662', subregion: 'Magdalena Caldense', color: '#10b981', metaBase: 180 },
  { key: 'VICTORIA',    label: 'Victoria',    codigo: '17867', subregion: 'Magdalena Caldense', color: '#14b8a6', metaBase: 100 },
  { key: 'NORCASIA',    label: 'Norcasia',    codigo: '17495', subregion: 'Magdalena Caldense', color: '#0d9488', metaBase: 90 },
  // 3. Alto Occidente (5)
  { key: 'RIOSUCIO',    label: 'Riosucio',    codigo: '17614', subregion: 'Alto Occidente',     color: '#7c3aed', metaBase: 380 },
  { key: 'SUPIA',       label: 'Supía',       codigo: '17777', subregion: 'Alto Occidente',     color: '#9333ea', metaBase: 240 },
  { key: 'FILADELFIA',  label: 'Filadelfia',  codigo: '17272', subregion: 'Alto Occidente',     color: '#a855f7', metaBase: 110 },
  { key: 'MARMATO',     label: 'Marmato',     codigo: '17442', subregion: 'Alto Occidente',     color: '#6d28d9', metaBase: 100 },
  { key: 'LA MERCED',   label: 'La Merced',   codigo: '17388', subregion: 'Alto Occidente',     color: '#c084fc', metaBase: 80 },
  // 4. Bajo Occidente (5)
  { key: 'ANSERMA',     label: 'Anserma',     codigo: '17042', subregion: 'Bajo Occidente',     color: '#d97706', metaBase: 280 },
  { key: 'VITERBO',     label: 'Viterbo',     codigo: '17877', subregion: 'Bajo Occidente',     color: '#f59e0b', metaBase: 150 },
  { key: 'RISARALDA',   label: 'Risaralda',   codigo: '17616', subregion: 'Bajo Occidente',     color: '#ea580c', metaBase: 120 },
  { key: 'BELALCAZAR',  label: 'Belalcázar',  codigo: '17088', subregion: 'Bajo Occidente',     color: '#fb923c', metaBase: 120 },
  { key: 'SAN JOSE',    label: 'San José',    codigo: '17665', subregion: 'Bajo Occidente',     color: '#b45309', metaBase: 70 },
  // 5. Norte (4)
  { key: 'AGUADAS',     label: 'Aguadas',     codigo: '17013', subregion: 'Norte',              color: '#0284c7', metaBase: 200 },
  { key: 'SALAMINA',    label: 'Salamina',    codigo: '17653', subregion: 'Norte',              color: '#0ea5e9', metaBase: 160 },
  { key: 'PACORA',      label: 'Pácora',      codigo: '17513', subregion: 'Norte',              color: '#0369a1', metaBase: 130 },
  { key: 'ARANZAZU',    label: 'Aranzazu',    codigo: '17050', subregion: 'Norte',              color: '#38bdf8', metaBase: 120 },
  // 6. Alto Oriente (4)
  { key: 'PENSILVANIA', label: 'Pensilvania', codigo: '17541', subregion: 'Alto Oriente',       color: '#e11d48', metaBase: 180 },
  { key: 'MANZANARES',  label: 'Manzanares',  codigo: '17433', subregion: 'Alto Oriente',       color: '#f43f5e', metaBase: 160 },
  { key: 'MARQUETALIA', label: 'Marquetalia', codigo: '17444', subregion: 'Alto Oriente',       color: '#be123c', metaBase: 140 },
  { key: 'MARULANDA',   label: 'Marulanda',   codigo: '17446', subregion: 'Alto Oriente',       color: '#fb7185', metaBase: 50 },
]

export function normTerritorio(s) {
  return String(s || '')
    .toUpperCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .trim()
}

export const MUNICIPIO_BY_KEY = Object.fromEntries(
  MUNICIPIOS_CALDAS.map(m => [m.key, m])
)

export function getSubregionDeMunicipio(nombre) {
  return MUNICIPIO_BY_KEY[normTerritorio(nombre)]?.subregion || 'Centro Sur'
}
