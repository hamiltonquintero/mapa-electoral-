import { writeFileSync, mkdirSync } from 'fs'
import https from 'https'
import path from 'path'
import { fileURLToPath } from 'url'

const __dirname = path.dirname(fileURLToPath(import.meta.url))

const MUNICIPIOS_CALDAS = [
  // 1. Centro Sur (5)
  { codigo: '17001', nombre: 'Manizales',   nombre_upper: 'MANIZALES',   subregion: 'Centro Sur',         query: 'Manizales, Caldas, Colombia' },
  { codigo: '17873', nombre: 'Villamaría',  nombre_upper: 'VILLAMARIA',  subregion: 'Centro Sur',         query: 'Villamaría, Caldas, Colombia' },
  { codigo: '17174', nombre: 'Chinchiná',   nombre_upper: 'CHINCHINA',   subregion: 'Centro Sur',         query: 'Chinchiná, Caldas, Colombia' },
  { codigo: '17486', nombre: 'Neira',       nombre_upper: 'NEIRA',       subregion: 'Centro Sur',         query: 'Neira, Caldas, Colombia' },
  { codigo: '17524', nombre: 'Palestina',   nombre_upper: 'PALESTINA',   subregion: 'Centro Sur',         query: 'Palestina, Caldas, Colombia' },
  // 2. Alto Occidente (5)
  { codigo: '17272', nombre: 'Filadelfia',  nombre_upper: 'FILADELFIA',  subregion: 'Alto Occidente',     query: 'Filadelfia, Caldas, Colombia' },
  { codigo: '17388', nombre: 'La Merced',   nombre_upper: 'LA MERCED',   subregion: 'Alto Occidente',     query: 'La Merced, Caldas, Colombia' },
  { codigo: '17442', nombre: 'Marmato',     nombre_upper: 'MARMATO',     subregion: 'Alto Occidente',     query: 'Marmato, Caldas, Colombia' },
  { codigo: '17614', nombre: 'Riosucio',    nombre_upper: 'RIOSUCIO',    subregion: 'Alto Occidente',     query: 'Riosucio, Caldas, Colombia' },
  { codigo: '17777', nombre: 'Supía',       nombre_upper: 'SUPIA',       subregion: 'Alto Occidente',     query: 'Supía, Caldas, Colombia' },
  // 3. Bajo Occidente (5)
  { codigo: '17042', nombre: 'Anserma',     nombre_upper: 'ANSERMA',     subregion: 'Bajo Occidente',     query: 'Anserma, Caldas, Colombia' },
  { codigo: '17088', nombre: 'Belalcázar',  nombre_upper: 'BELALCAZAR',  subregion: 'Bajo Occidente',     query: 'Belalcázar, Caldas, Colombia' },
  { codigo: '17616', nombre: 'Risaralda',   nombre_upper: 'RISARALDA',   subregion: 'Bajo Occidente',     query: 'Risaralda, Bajo Occidente, Caldas, Colombia' },
  { codigo: '17665', nombre: 'San José',    nombre_upper: 'SAN JOSE',    subregion: 'Bajo Occidente',     query: 'San José, Caldas, Colombia' },
  { codigo: '17877', nombre: 'Viterbo',     nombre_upper: 'VITERBO',     subregion: 'Bajo Occidente',     query: 'Viterbo, Caldas, Colombia' },
  // 4. Norte (4)
  { codigo: '17013', nombre: 'Aguadas',     nombre_upper: 'AGUADAS',     subregion: 'Norte',              query: 'Aguadas, Caldas, Colombia' },
  { codigo: '17050', nombre: 'Aranzazu',    nombre_upper: 'ARANZAZU',    subregion: 'Norte',              query: 'Aranzazu, Caldas, Colombia' },
  { codigo: '17513', nombre: 'Pácora',      nombre_upper: 'PACORA',      subregion: 'Norte',              query: 'Pácora, Caldas, Colombia' },
  { codigo: '17653', nombre: 'Salamina',    nombre_upper: 'SALAMINA',    subregion: 'Norte',              query: 'Salamina, Caldas, Colombia' },
  // 5. Alto Oriente (4)
  { codigo: '17433', nombre: 'Manzanares',  nombre_upper: 'MANZANARES',  subregion: 'Alto Oriente',       query: 'Manzanares, Caldas, Colombia' },
  { codigo: '17444', nombre: 'Marquetalia', nombre_upper: 'MARQUETALIA', subregion: 'Alto Oriente',       query: 'Marquetalia, Caldas, Colombia' },
  { codigo: '17446', nombre: 'Marulanda',   nombre_upper: 'MARULANDA',   subregion: 'Alto Oriente',       query: 'Marulanda, Caldas, Colombia' },
  { codigo: '17541', nombre: 'Pensilvania', nombre_upper: 'PENSILVANIA', subregion: 'Alto Oriente',       query: 'Pensilvania, Caldas, Colombia' },
  // 6. Magdalena Caldense (4)
  { codigo: '17380', nombre: 'La Dorada',   nombre_upper: 'LA DORADA',   subregion: 'Magdalena Caldense', query: 'La Dorada, Caldas, Colombia' },
  { codigo: '17495', nombre: 'Norcasia',    nombre_upper: 'NORCASIA',    subregion: 'Magdalena Caldense', query: 'Norcasia, Caldas, Colombia' },
  { codigo: '17662', nombre: 'Samaná',      nombre_upper: 'SAMANA',      subregion: 'Magdalena Caldense', query: 'Samaná, Caldas, Colombia' },
  { codigo: '17867', nombre: 'Victoria',    nombre_upper: 'VICTORIA',    subregion: 'Magdalena Caldense', query: 'Victoria, Caldas, Colombia' },
]

function sleep(ms) {
  return new Promise(r => setTimeout(r, ms))
}

function fetchJson(url) {
  return new Promise((resolve, reject) => {
    https.get(url, {
      headers: {
        'User-Agent': 'MapaElectoralCaldas/3.0 (contacto@mapaelectoral.co)',
        'Accept': 'application/json',
      },
    }, res => {
      if (res.statusCode === 301 || res.statusCode === 302) {
        return fetchJson(res.headers.location).then(resolve).catch(reject)
      }
      let data = ''
      res.on('data', chunk => data += chunk)
      res.on('end', () => {
        try {
          resolve(JSON.parse(data))
        } catch (e) {
          reject(new Error(`Invalid JSON from ${url}: ${data.slice(0, 200)}`))
        }
      })
      res.on('error', reject)
    }).on('error', reject)
  })
}

// Simplificación Douglas-Peucker suave (~22m) para mantener los 27 polígonos precisos y livianos
function sqSegDist(p, p1, p2) {
  let x = p1[0], y = p1[1]
  let dx = p2[0] - x, dy = p2[1]
  if (dx !== 0 || dy !== 0) {
    const t = ((p[0] - x) * dx + (p[1] - y) * dy) / (dx * dx + dy * dy)
    if (t > 1) { x = p2[0]; y = p2[1] }
    else if (t > 0) { x += dx * t; y += dy * t }
  }
  dx = p[0] - x
  dy = p[1] - y
  return dx * dx + dy * dy
}

function simplifyDP(points, sqTol) {
  const len = points.length
  if (len <= 4) return points
  const markers = new Uint8Array(len)
  markers[0] = markers[len - 1] = 1
  const stack = [[0, len - 1]]
  while (stack.length) {
    const [first, last] = stack.pop()
    let maxSqDist = 0, index = 0
    for (let i = first + 1; i < last; i++) {
      const sqDist = sqSegDist(points[i], points[first], points[last])
      if (sqDist > maxSqDist) { index = i; maxSqDist = sqDist }
    }
    if (maxSqDist > sqTol) {
      markers[index] = 1
      if (index - first > 1) stack.push([first, index])
      if (last - index > 1) stack.push([index, last])
    }
  }
  const out = []
  for (let i = 0; i < len; i++) if (markers[i]) out.push(points[i])
  return out
}

function cleanRing(ring, tol = 0.0002) {
  const simplified = simplifyDP(ring, tol * tol)
  return simplified.map(pt => [Number(pt[0].toFixed(5)), Number(pt[1].toFixed(5))])
}

function processGeometry(geojson) {
  if (geojson.type === 'Polygon') {
    return {
      type: 'Polygon',
      coordinates: geojson.coordinates.map(r => cleanRing(r)),
    }
  }
  return {
    type: 'MultiPolygon',
    coordinates: geojson.coordinates.map(poly => poly.map(r => cleanRing(r))),
  }
}

const features = []

for (const m of MUNICIPIOS_CALDAS) {
  const url = `https://nominatim.openstreetmap.org/search?q=${encodeURIComponent(m.query)}&format=json&polygon_geojson=1&limit=5`
  console.log(`Descargando límite oficial para ${m.nombre} (${m.subregion})...`)
  let results = await fetchJson(url)

  // Preferir resultados que sean boundary administrativo dentro de Caldas
  let hit = results.find(r =>
    r.geojson &&
    r.class === 'boundary' &&
    r.type === 'administrative' &&
    (r.geojson.type === 'Polygon' || r.geojson.type === 'MultiPolygon') &&
    (r.display_name || '').toLowerCase().includes('caldas')
  ) || results.find(r =>
    r.geojson &&
    (r.geojson.type === 'Polygon' || r.geojson.type === 'MultiPolygon') &&
    (r.display_name || '').toLowerCase().includes('caldas')
  ) || results.find(r =>
    r.geojson && (r.geojson.type === 'Polygon' || r.geojson.type === 'MultiPolygon')
  )

  if (!hit) {
    // Reintento con query simple
    await sleep(1100)
    const fallbackUrl = `https://nominatim.openstreetmap.org/search?q=${encodeURIComponent(m.nombre + ', Caldas, Colombia')}&format=json&polygon_geojson=1&limit=5`
    results = await fetchJson(fallbackUrl)
    hit = results.find(r =>
      r.geojson && (r.geojson.type === 'Polygon' || r.geojson.type === 'MultiPolygon')
    )
  }

  if (!hit) {
    throw new Error(`No se encontró polígono para ${m.nombre}`)
  }

  const geometry = processGeometry(hit.geojson)
  const vertices = geometry.type === 'Polygon'
    ? geometry.coordinates[0].length
    : geometry.coordinates.reduce((acc, p) => acc + p[0].length, 0)

  console.log(`  ✓ ${m.nombre} (${m.codigo}): ${geometry.type} con ${vertices} vértices (${hit.display_name})`)

  features.push({
    type: 'Feature',
    properties: {
      codigo_divipola: m.codigo,
      nombre: m.nombre,
      nombre_upper: m.nombre_upper,
      subregion: m.subregion,
    },
    geometry,
  })

  // Respetar política de uso de Nominatim (1 req/s)
  await sleep(1100)
}

const output = { type: 'FeatureCollection', features }
const outPath = path.join(__dirname, '../public/geojson/caldas_municipios.geojson')
mkdirSync(path.dirname(outPath), { recursive: true })
writeFileSync(outPath, JSON.stringify(output), 'utf8')
console.log(`\nGuardado (${features.length}/27 municipios): ${outPath}`)
console.log(`Tamaño final: ${(JSON.stringify(output).length / 1024).toFixed(1)} KB`)
