#!/usr/bin/env python3
"""
Extractor oficial DIVIPOLE 2026 — Departamento de Caldas (27 municipios, 6 subregiones).
Lee `divipole_definitiva_2026.pdf`, extrae todas las filas del departamento 09 (CALDAS)
usando extracción de tablas de pdfplumber, valida integridad numérica y geográfica,
y genera JSON + CSV listos para los seeders y Excel.
"""

import csv
import json
import os
import re
import unicodedata
from collections import defaultdict
from pypdf import PdfReader
import pdfplumber

PDF_PATH = "divipole_definitiva_2026.pdf"
OUT_JSON = "backend/database/data/caldas_divipole_2026.json"
OUT_CSV  = "backend/database/data/caldas_divipole_2026.csv"

# 27 municipios oficiales de Caldas agrupados por sus 6 subregiones + código DIVIPOLA DANE
MUNICIPIOS_CALDAS = {
    # 1. Centro Sur (5)
    "MANIZALES":   {"nombre": "Manizales",   "divipola": "17001", "subregion": "Centro Sur"},
    "VILLAMARIA":  {"nombre": "Villamaría",  "divipola": "17873", "subregion": "Centro Sur"},
    "CHINCHINA":   {"nombre": "Chinchiná",   "divipola": "17174", "subregion": "Centro Sur"},
    "NEIRA":       {"nombre": "Neira",       "divipola": "17486", "subregion": "Centro Sur"},
    "PALESTINA":   {"nombre": "Palestina",   "divipola": "17524", "subregion": "Centro Sur"},
    # 2. Alto Occidente (5)
    "FILADELFIA":  {"nombre": "Filadelfia",  "divipola": "17272", "subregion": "Alto Occidente"},
    "LA MERCED":   {"nombre": "La Merced",   "divipola": "17388", "subregion": "Alto Occidente"},
    "MARMATO":     {"nombre": "Marmato",     "divipola": "17442", "subregion": "Alto Occidente"},
    "RIOSUCIO":    {"nombre": "Riosucio",    "divipola": "17614", "subregion": "Alto Occidente"},
    "SUPIA":       {"nombre": "Supía",       "divipola": "17777", "subregion": "Alto Occidente"},
    # 3. Bajo Occidente (5)
    "ANSERMA":     {"nombre": "Anserma",     "divipola": "17042", "subregion": "Bajo Occidente"},
    "BELALCAZAR":  {"nombre": "Belalcázar",  "divipola": "17088", "subregion": "Bajo Occidente"},
    "RISARALDA":   {"nombre": "Risaralda",   "divipola": "17616", "subregion": "Bajo Occidente"},
    "SAN JOSE":    {"nombre": "San José",    "divipola": "17665", "subregion": "Bajo Occidente"},
    "VITERBO":     {"nombre": "Viterbo",     "divipola": "17877", "subregion": "Bajo Occidente"},
    # 4. Norte (4)
    "AGUADAS":     {"nombre": "Aguadas",     "divipola": "17013", "subregion": "Norte"},
    "ARANZAZU":    {"nombre": "Aranzazu",    "divipola": "17050", "subregion": "Norte"},
    "PACORA":      {"nombre": "Pácora",      "divipola": "17513", "subregion": "Norte"},
    "SALAMINA":    {"nombre": "Salamina",    "divipola": "17653", "subregion": "Norte"},
    # 5. Alto Oriente (4)
    "MANZANARES":  {"nombre": "Manzanares",  "divipola": "17433", "subregion": "Alto Oriente"},
    "MARQUETALIA": {"nombre": "Marquetalia", "divipola": "17444", "subregion": "Alto Oriente"},
    "MARULANDA":   {"nombre": "Marulanda",   "divipola": "17446", "subregion": "Alto Oriente"},
    "PENSILVANIA": {"nombre": "Pensilvania", "divipola": "17541", "subregion": "Alto Oriente"},
    # 6. Magdalena Caldense (4)
    "LA DORADA":   {"nombre": "La Dorada",   "divipola": "17380", "subregion": "Magdalena Caldense"},
    "NORCASIA":    {"nombre": "Norcasia",    "divipola": "17495", "subregion": "Magdalena Caldense"},
    "SAMANA":      {"nombre": "Samaná",      "divipola": "17662", "subregion": "Magdalena Caldense"},
    "VICTORIA":    {"nombre": "Victoria",    "divipola": "17867", "subregion": "Magdalena Caldense"},
}

def norm(s: str) -> str:
    s = unicodedata.normalize("NFD", str(s or ""))
    s = "".join(c for c in s if unicodedata.category(c) != "Mn")
    return re.sub(r"\s+", " ", s).upper().strip()

def clean_cell(val) -> str:
    if val is None:
        return ""
    return re.sub(r"\s+", " ", str(val)).strip()

def to_int(val) -> int:
    s = re.sub(r"[^\d]", "", str(val or ""))
    return int(s) if s else 0

def to_float(val):
    s = str(val or "").strip().replace(",", ".")
    try:
        return float(s)
    except ValueError:
        return None

def find_caldas_pages(pdf_path: str):
    reader = PdfReader(pdf_path)
    pages = []
    for idx, page in enumerate(reader.pages):
        txt = page.extract_text() or ""
        if re.search(r"\b09\s+\d{3}\s+\d{2}\s+\d{2}\s+CALDAS\b", txt):
            pages.append(idx)
    return pages

def main():
    print(f"Buscando páginas de CALDAS (dd=09) en {PDF_PATH}...")
    caldas_pages = find_caldas_pages(PDF_PATH)
    print(f"Páginas encontradas ({len(caldas_pages)}): {caldas_pages[0]+1} a {caldas_pages[-1]+1}")

    puestos = []
    anomalias = []

    with pdfplumber.open(PDF_PATH) as pdf:
        for p_idx in caldas_pages:
            page = pdf.pages[p_idx]
            tables = page.extract_tables()
            for table in tables:
                for row in table:
                    if not row or len(row) < 10:
                        continue
                    cells = [clean_cell(c) for c in row]
                    # Columnas típicas DIVIPOLE: dd, mm, zz, pp, departamento, municipio, puesto, mujeres, hombres, total, mesas, comuna, direccion, lat, lng
                    # Algunas veces pdfplumber fusiona dd mm zz pp en las primeras celdas. Detectamos por 'CALDAS'.
                    caldas_col = None
                    for ci, c in enumerate(cells[:6]):
                        if norm(c) == "CALDAS":
                            caldas_col = ci
                            break
                    if caldas_col is None:
                        continue

                    # Extraer código dd-mm-zz-pp de las celdas anteriores a CALDAS
                    prefix_nums = re.findall(r"\d+", " ".join(cells[:caldas_col]))
                    if len(prefix_nums) >= 4:
                        dd, mm, zz, pp = prefix_nums[0].zfill(2), prefix_nums[1].zfill(3), prefix_nums[2].zfill(2), prefix_nums[3].zfill(2)
                        if dd != "09":
                            continue
                        codigo = f"{dd}-{mm}-{zz}-{pp}"
                    else:
                        continue

                    rest = cells[caldas_col + 1:]
                    if len(rest) < 8:
                        anomalias.append(f"Fila incompleta pág {p_idx+1}: {cells}")
                        continue

                    muni_raw  = rest[0]
                    puesto    = rest[1]
                    mujeres   = to_int(rest[2])
                    hombres   = to_int(rest[3])
                    total     = to_int(rest[4])
                    mesas     = to_int(rest[5])
                    comuna    = rest[6] if len(rest) > 6 else ""
                    direccion = rest[7] if len(rest) > 7 else ""
                    lat       = to_float(rest[8]) if len(rest) > 8 else None
                    lng       = to_float(rest[9]) if len(rest) > 9 else None

                    muni_key = norm(muni_raw)
                    meta_muni = MUNICIPIOS_CALDAS.get(muni_key)
                    if not meta_muni:
                        anomalias.append(f"Municipio no reconocido '{muni_raw}' en {codigo}")
                        continue

                    if mujeres + hombres != total:
                        anomalias.append(f"Suma no coincide en {codigo} ({muni_raw} - {puesto}): {mujeres}+{hombres}!={total}")

                    coord_ok = (
                        lat is not None and lng is not None
                        and 4.7 <= lat <= 5.9
                        and -76.1 <= lng <= -74.5
                    )
                    if not coord_ok:
                        anomalias.append(f"Coord fuera de rango o nula en {codigo} ({meta_muni['nombre']} - {puesto}): lat={lat}, lng={lng}")

                    puestos.append({
                        "codigo_registraduria": codigo,
                        "departamento": "CALDAS",
                        "subregion": meta_muni["subregion"],
                        "municipio": meta_muni["nombre"],
                        "municipio_key": muni_key,
                        "codigo_divipola": meta_muni["divipola"],
                        "nombre": puesto,
                        "mujeres": mujeres,
                        "hombres": hombres,
                        "censo_total": total,
                        "total_mesas": mesas,
                        "comuna": comuna or None,
                        "direccion": direccion or None,
                        "latitud": lat,
                        "longitud": lng,
                    })

    # Guardar JSON y CSV
    os.makedirs(os.path.dirname(OUT_JSON), exist_ok=True)
    with open(OUT_JSON, "w", encoding="utf-8") as f:
        json.dump(puestos, f, ensure_ascii=False, indent=2)

    with open(OUT_CSV, "w", encoding="utf-8-sig", newline="") as f:
        writer = csv.writer(f, delimiter=";")
        writer.writerow([
            "CODIGO_REGISTRADURIA", "SUBREGION", "MUNICIPIO", "CODIGO_DIVIPOLA",
            "PUESTO", "MUJERES", "HOMBRES", "CENSO_TOTAL", "MESAS",
            "COMUNA_CORREGIMIENTO", "DIRECCION", "LATITUD", "LONGITUD"
        ])
        for p in puestos:
            writer.writerow([
                p["codigo_registraduria"], p["subregion"], p["municipio"], p["codigo_divipola"],
                p["nombre"], p["mujeres"], p["hombres"], p["censo_total"], p["total_mesas"],
                p["comuna"] or "", p["direccion"] or "", p["latitud"] or "", p["longitud"] or ""
            ])

    # Resumen por Subregión y Municipio
    by_sub = defaultdict(lambda: {"munis": set(), "puestos": 0, "mujeres": 0, "hombres": 0, "censo": 0, "mesas": 0})
    by_muni = defaultdict(lambda: {"subregion": "", "puestos": 0, "mujeres": 0, "hombres": 0, "censo": 0, "mesas": 0})

    for p in puestos:
        s = by_sub[p["subregion"]]
        s["munis"].add(p["municipio"])
        s["puestos"] += 1
        s["mujeres"] += p["mujeres"]
        s["hombres"] += p["hombres"]
        s["censo"]   += p["censo_total"]
        s["mesas"]   += p["total_mesas"]

        m = by_muni[p["municipio"]]
        m["subregion"] = p["subregion"]
        m["puestos"] += 1
        m["mujeres"] += p["mujeres"]
        m["hombres"] += p["hombres"]
        m["censo"]   += p["censo_total"]
        m["mesas"]   += p["total_mesas"]

    print("\n================ CONSOLIDADO CALDAS 2026 ================")
    print(f"Total municipios encontrados: {len(by_muni)} / 27")
    print(f"Total puestos:  {len(puestos)}")
    print(f"Total mujeres:  {sum(p['mujeres'] for p in puestos):,}")
    print(f"Total hombres:  {sum(p['hombres'] for p in puestos):,}")
    print(f"Total censo:    {sum(p['censo_total'] for p in puestos):,}")
    print(f"Total mesas:    {sum(p['total_mesas'] for p in puestos):,}")

    print("\n--- POR SUBREGIÓN ---")
    for sub in ["Centro Sur", "Alto Occidente", "Bajo Occidente", "Norte", "Alto Oriente", "Magdalena Caldense"]:
        d = by_sub[sub]
        print(f"{sub:20s} | {len(d['munis'])} munis | {d['puestos']:3d} puestos | {d['mujeres']:7,} M | {d['hombres']:7,} H | {d['censo']:7,} censo | {d['mesas']:4d} mesas")

    print("\n--- POR MUNICIPIO ---")
    for muni, d in sorted(by_muni.items(), key=lambda kv: (kv[1]["subregion"], kv[0])):
        print(f"[{d['subregion']:18s}] {muni:14s} | {d['puestos']:2d} puestos | {d['mujeres']:7,} M | {d['hombres']:7,} H | {d['censo']:7,} censo | {d['mesas']:4d} mesas")

    faltantes = set(v["nombre"] for v in MUNICIPIOS_CALDAS.values()) - set(by_muni.keys())
    if faltantes:
        print("\n⚠️ MUNICIPIOS FALTANTES:", faltantes)

    print(f"\nAnomalías detectadas ({len(anomalias)}):")
    for a in anomalias[:30]:
        print("  -", a)

    print(f"\nArchivos generados:\n  - {OUT_JSON}\n  - {OUT_CSV}")

if __name__ == "__main__":
    main()
