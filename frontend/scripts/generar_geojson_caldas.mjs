import { writeFileSync, mkdirSync } from 'fs'
import https from 'https'
import path from 'path'
import { fileURLToPath } from 'url'

const __dirname = path.dirname(fileURLToPath(import.meta.url))

const MUNICIPIOS_CENTRO_SUR = [
  { codigo: '17001', nombre: 'Manizales',  nombre_upper: 'MANIZALES',  query: 'Manizales, Caldas, Colombia' },
  { codigo: '17873', nombre: 'Villamaría', nombre_upper: 'VILLAMARIA', query: 'Villamaría, Caldas, Colombia' },
  { codigo: '17174', nombre: 'Chinchiná',  nombre_upper: 'CHINCHINA',  query: 'Chinchiná, Caldas, Colombia' },
  { codigo: '17524', nombre: 'Palestina',  nombre_upper: 'PALESTINA',  query: 'Palestina, Caldas, Colombia' },
  { codigo: '17486', nombre: 'Neira',      nombre_upper: 'NEIRA',      query: 'Neira, Caldas, Colombia' },
]

function sleep(ms) {
  return new Promise(r => setTimeout(r, ms))
}

function fetchJson(url) {
  return new Promise((resolve, reject) => {
    https.get(url, {
      headers: {
        'User-Agent': 'MapaElectoralCaldas/2.0 (contacto@mapaelectoral.co)',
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

// Redondea coordenadas a 5 decimales (~1.1 m de precisión) para mantener archivo ligero
function roundCoords(coords) {
  if (typeof coords[0] === 'number') {
    return [Number(coords[0].toFixed(5)), Number(coords[1].toFixed(5))]
  }
  return coords.map(roundCoords)
}

const features = []

for (const m of MUNICIPIOS_CENTRO_SUR) {
  const url = `https://nominatim.openstreetmap.org/search?q=${encodeURIComponent(m.query)}&format=json&polygon_geojson=1&limit=3`
  console.log(`Descargando límite oficial de alta precisión para ${m.nombre}...`)
  const results = await fetchJson(url)

  // Elegir el resultado que sea polígono administrativo (Polygon o MultiPolygon)
  const hit = results.find(r =>
    r.geojson && (r.geojson.type === 'Polygon' || r.geojson.type === 'MultiPolygon')
  )

  if (!hit) {
    throw new Error(`No se encontró polígono para ${m.nombre}`)
  }

  const geometry = {
    type: hit.geojson.type,
    coordinates: roundCoords(hit.geojson.coordinates),
  }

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
console.log(`\nGuardado: ${outPath}`)
console.log(`Tamaño final: ${(JSON.stringify(output).length / 1024).toFixed(1)} KB`)
