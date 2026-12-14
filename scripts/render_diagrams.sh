#!/usr/bin/env bash
set -euo pipefail

# Regenera todos los diagramas PNG del repositorio desde sus fuentes oficiales
# (.puml con plantuml/plantuml:1.2025.2 y .mmd con minlag/mermaid-cli:11.4.2).
ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

echo "[1/4] Renderizando Casos de Uso (6 archivos .puml)..."
docker run --rm -v "${ROOT_DIR}:/work" -w /work plantuml/plantuml:1.2025.2 -tpng -o ../imagenes_png \
  docs/diagramas_casos_de_uso/codigo_puml/cu_general_sistema.puml \
  docs/diagramas_casos_de_uso/codigo_puml/cu_modulo_1_autenticacion.puml \
  docs/diagramas_casos_de_uso/codigo_puml/cu_modulo_2_inventario.puml \
  docs/diagramas_casos_de_uso/codigo_puml/cu_modulo_3_ventas.puml \
  docs/diagramas_casos_de_uso/codigo_puml/cu_modulo_4_reportes.puml \
  docs/diagramas_casos_de_uso/codigo_puml/cu_modulo_5_catalogo.puml

echo "[2/4] Renderizando Diagramas de Secuencia (8 archivos .puml)..."
docker run --rm -v "${ROOT_DIR}:/work" -w /work plantuml/plantuml:1.2025.2 -tpng -o ../imagenes_png \
  docs/diagramas_secuencia/codigo_puml/ds_01_autenticacion_sanctum.puml \
  docs/diagramas_secuencia/codigo_puml/ds_02_registro_producto_variantes.puml \
  docs/diagramas_secuencia/codigo_puml/ds_03_transaccion_venta_pos.puml \
  docs/diagramas_secuencia/codigo_puml/ds_04_ajuste_inventario_kardex.puml \
  docs/diagramas_secuencia/codigo_puml/ds_05_generacion_reporte_ventas.puml \
  docs/diagramas_secuencia/codigo_puml/ds_06_gestion_usuarios.puml \
  docs/diagramas_secuencia/codigo_puml/ds_07_catalogo_digital_publico.puml \
  docs/diagramas_secuencia/codigo_puml/ds_08_anulacion_venta.puml

echo "[3/4] Renderizando Diagrama Entidad-Relación (1 archivo .mmd)..."
docker run --rm -v "${ROOT_DIR}:/data" minlag/mermaid-cli:11.4.2 \
  -i /data/docs/diagrama_entidad_relacion.mmd \
  -o /data/docs/diagrama_entidad_relacion.png \
  -b white --scale 2

echo "[4/4] Renderizando Diagramas DFD Niveles 0, 1 y 2 (3 archivos .mmd)..."
for dfd in \
  docs/diagramas_dfd/dfd_nivel_0_contexto.mmd \
  docs/diagramas_dfd/dfd_nivel_1_general.mmd \
  docs/diagramas_dfd/dfd_nivel_2_proceso_ventas.mmd
do
  docker run --rm -v "${ROOT_DIR}:/data" minlag/mermaid-cli:11.4.2 \
    -i "/data/${dfd}" \
    -o "/data/${dfd%.mmd}.png" \
    -b white --scale 2
done

echo "✅ Renderizado completo de los 18 diagramas PNG."
