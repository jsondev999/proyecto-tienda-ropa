#!/usr/bin/env python3
"""
Verificador Automatizado de Rúbrica Extensa — Unidad II + Rúbrica ESIS (SYSELL Web v2.0)
Evalúa 40 criterios distribuidos en 8 Dimensiones (100 pts) y 8 Compuertas Bloqueantes (G1..G8).
Devuelve código de salida 0 únicamente si el puntaje es 100/100 y 0 gates fallaron.
"""

from __future__ import annotations

import json
import os
import re
import socket
import subprocess
import sys
import tempfile
import time
import urllib.error
import urllib.request
import xml.etree.ElementTree as ET
from dataclasses import dataclass
from pathlib import Path
from typing import Any, Callable, Dict, List, Tuple

ROOT = Path(__file__).resolve().parent.parent


@dataclass
class CriterionResult:
    cid: str
    dim: str
    points: int
    passed: bool
    detail: str


def run_cmd(cmd: List[str], cwd: Path = ROOT, env: Dict[str, str] | None = None, timeout: int = 120) -> Tuple[int, str, str]:
    merged_env = os.environ.copy()
    if env:
        merged_env.update(env)
    proc = subprocess.run(
        cmd,
        cwd=str(cwd),
        env=merged_env,
        capture_output=True,
        text=True,
        timeout=timeout,
    )
    return proc.returncode, proc.stdout, proc.stderr


def load_yaml_via_ruby(path: Path) -> Any:
    code, out, err = run_cmd(
        ["ruby", "-ryaml", "-rjson", "-e", "puts JSON.generate(YAML.load_file(ARGV[0]))", str(path)]
    )
    if code != 0:
        raise RuntimeError(f"YAML parse failed for {path}: {err}")
    return json.loads(out)


def read_text(rel_path: str) -> str:
    p = ROOT / rel_path
    return p.read_text(encoding="utf-8") if p.exists() else ""


_NO_PROXY_OPENER = urllib.request.build_opener(urllib.request.ProxyHandler({}))


def http_json(url: str, method: str = "GET", body: Any = None, headers: Dict[str, str] | None = None) -> Tuple[int, Dict[str, str], Any]:
    data = None if body is None else json.dumps(body).encode("utf-8")
    req_headers = {"Accept": "application/json"}
    if body is not None:
        req_headers["Content-Type"] = "application/json"
    if headers:
        req_headers.update(headers)
    req = urllib.request.Request(url, data=data, headers=req_headers, method=method)
    try:
        with _NO_PROXY_OPENER.open(req, timeout=5) as resp:
            raw = resp.read().decode("utf-8")
            return resp.status, dict(resp.headers), json.loads(raw) if raw else None
    except urllib.error.HTTPError as err:
        raw = err.read().decode("utf-8")
        return err.code, dict(err.headers), json.loads(raw) if raw else None


def find_free_port() -> int:
    with socket.socket(socket.AF_INET, socket.SOCK_STREAM) as s:
        s.bind(("127.0.0.1", 0))
        return int(s.getsockname()[1])


def check_d1() -> List[CriterionResult]:
    readme = read_text("README.md")
    acuerdo = read_text("docs/acuerdos/acuerdo_trabajo_equipo.md")
    guia = read_text("docs/guia_informe_final_rubrica_esis.md")
    matriz_tsk = read_text("docs/historias_de_usuario/matriz_tasks_sprint_backlog.md")
    cap2 = read_text("informe/capitulos/capitulo2_marco_metodologico_swebok.tex")

    files_5 = [readme, acuerdo, guia, matriz_tsk, cap2]
    johan_ok = (
        all(("Product Owner" in f or "PO" in f) and "Johan" in f for f in files_5)
        and "Johan Anibal Mamani Catacora | 🛡️ Tech Lead" not in readme
        and "Johan Anibal Mamani Catacora" in readme
        and "Product Owner" in readme
    )
    aron_ok = all(
        "Aron" in f and ("Tech Lead" in f or "Líder Técnico" in f) for f in files_5
    )
    others_ok = all(
        "Luis" in f and "UI/UX" in f and "Giorgini" in f and "QA" in f and "Scrum Master" in f
        for f in files_5
    )
    links_needed = [
        "docs/rubrica_verificacion_unidad2.md",
        "docs/arquitectura_12_factor.md",
        "docs/code_review_matriz_hrt.md",
        "docs/adr/README.md",
        "CONTRIBUTING.md",
        "SECURITY.md",
        "CHANGELOG.md",
    ]
    missing_links = [lk for lk in links_needed if lk not in readme]
    return [
        CriterionResult("D1.1", "D1", 3, johan_ok, "Johan = Product Owner / PM en los 5 documentos" if johan_ok else "Inconsistencia en rol de Johan"),
        CriterionResult("D1.2", "D1", 3, aron_ok, "Aron = Tech Lead / Dev Full-Stack en los 5 documentos" if aron_ok else "Inconsistencia en rol de Aron"),
        CriterionResult("D1.3", "D1", 2, others_ok, "Luis = UI/UX & Analista, Giorgini = QA & SM en los 5 documentos" if others_ok else "Inconsistencia en roles Luis/Giorgini"),
        CriterionResult("D1.4", "D1", 2, not missing_links, "Índice README completo" if not missing_links else f"Faltan enlaces en README: {missing_links}"),
    ]


def check_d2() -> List[CriterionResult]:
    gov_files = ["CONTRIBUTING.md", "SECURITY.md", "CODE_OF_CONDUCT.md", "CHANGELOG.md", ".editorconfig"]
    missing_gov = [f for f in gov_files if not (ROOT / f).is_file() or (ROOT / f).stat().st_size < 100]

    gh_files = [
        ".github/CODEOWNERS",
        ".github/PULL_REQUEST_TEMPLATE.md",
        ".github/ISSUE_TEMPLATE/config.yml",
        ".github/ISSUE_TEMPLATE/task.yml",
        ".github/ISSUE_TEMPLATE/bug_report.yml",
        ".github/ISSUE_TEMPLATE/impediment.yml",
    ]
    missing_gh = [f for f in gh_files if not (ROOT / f).is_file()]

    acuerdo = read_text("docs/acuerdos/acuerdo_trabajo_equipo.md")
    std = read_text("docs/estandares_arquitectura/estandares_arquitectura_desarrollo.md")
    tbd_ok = (
        "Trunk-Based Development" in acuerdo
        and "Trunk-Based Development" in std
        and "24 h" in acuerdo
        and "0001-trunk-based-development.md" in acuerdo
    )

    adrs = [
        "docs/adr/README.md",
        "docs/adr/0001-trunk-based-development.md",
        "docs/adr/0002-clean-architecture-cqrs-php.md",
        "docs/adr/0003-autenticacion-sanctum-dual-y-bloqueo-rf06.md",
        "docs/adr/0004-sin-pasarela-pagos-y-idempotencia-offline.md",
    ]
    missing_adrs = [f for f in adrs if not (ROOT / f).is_file()]

    locks_ok = (ROOT / "package-lock.json").is_file() and (ROOT / "backend/composer.lock").is_file()

    code, out, _ = run_cmd(["git", "tag", "--list"])
    tags = [t.strip() for t in out.splitlines() if t.strip()]
    semver_tags = [t for t in tags if re.match(r"^v\d+\.\d+\.\d+", t)]

    return [
        CriterionResult("D2.1", "D2", 3, not missing_gov, "5 archivos de gobernanza presentes" if not missing_gov else f"Faltan: {missing_gov}"),
        CriterionResult("D2.2", "D2", 3, not missing_gh, "CODEOWNERS, PR template e ISSUE_TEMPLATEs completos" if not missing_gh else f"Faltan: {missing_gh}"),
        CriterionResult("D2.3", "D2", 3, tbd_ok, "Trunk-Based Development documentado en acuerdo y estándares" if tbd_ok else "Falta alinear política TBD"),
        CriterionResult("D2.4", "D2", 2, not missing_adrs, "Índice y ADRs 0001..0004 creados" if not missing_adrs else f"Faltan ADRs: {missing_adrs}"),
        CriterionResult("D2.5", "D2", 2, locks_ok, "package-lock.json y backend/composer.lock presentes" if locks_ok else "Falta algún lockfile"),
        CriterionResult("D2.6", "D2", 2, bool(semver_tags), f"Tags SemVer: {semver_tags}" if semver_tags else "git tag --list sin tag SemVer"),
    ]


def check_d3() -> List[CriterionResult]:
    oa_path = ROOT / "docs/api/openapi.yaml"
    if not oa_path.is_file():
        return [CriterionResult(f"D3.{i}", "D3", pts, False, "Falta docs/api/openapi.yaml") for i, pts in [(1, 2), (2, 3), (3, 2), (4, 3), (5, 2), (6, 3)]]

    raw_oa = oa_path.read_text(encoding="utf-8")
    spec = load_yaml_via_ruby(oa_path)

    has_nullable = bool(re.search(r"^\s*nullable\s*:", raw_oa, re.MULTILINE))
    d3_1 = spec.get("openapi") == "3.1.0" and not has_nullable

    paths = spec.get("paths", {})
    http_methods = {"get", "post", "put", "patch", "delete"}
    op_ids: List[str] = []
    missing_op_id = 0
    missing_resp_schema = 0
    missing_req_body: List[str] = []
    list_ops_missing_page: List[str] = []

    for p_name, p_obj in paths.items():
        for m, op in p_obj.items():
            if m not in http_methods:
                continue
            oid = op.get("operationId")
            if oid:
                op_ids.append(oid)
            else:
                missing_op_id += 1
            resps = op.get("responses", {})
            for r_code, r_obj in resps.items():
                content = r_obj.get("content", {})
                if not content or not any("schema" in media for media in content.values()):
                    missing_resp_schema += 1
            if m in {"post", "put", "patch"} and p_name != "/auth/logout":
                if "requestBody" not in op:
                    missing_req_body.append(f"{m.upper()} {p_name}")
            if m == "get" and p_name in {"/usuarios", "/productos", "/inventario", "/inventario/ajustes", "/ventas", "/auditoria", "/catalogo"}:
                p_names = []
                for param in op.get("parameters", []):
                    if "$ref" in param:
                        p_names.append(param["$ref"].split("/")[-1])
                    else:
                        p_names.append(param.get("name", ""))
                if not any("page" in x.lower() for x in p_names):
                    list_ops_missing_page.append(p_name)

    d3_2 = missing_op_id == 0 and len(op_ids) >= 37 and len(op_ids) == len(set(op_ids))
    d3_3 = (
        "/health/live" in paths
        and "/health/ready" in paths
        and paths["/health/live"].get("get", {}).get("security") == []
        and paths["/health/ready"].get("get", {}).get("security") == []
    )
    d3_4 = missing_resp_schema == 0 and not missing_req_body and not list_ops_missing_page

    schemas = spec.get("components", {}).get("schemas", {})
    schemas_text = json.dumps(schemas, ensure_ascii=False)
    prod_pub_props = (schemas.get("ProductoPublico") or {}).get("properties", {})
    d3_5 = (
        '"writeOnly": true' in schemas_text
        and '"readOnly": true' in schemas_text
        and '"request_id"' in schemas_text
        and "409" in paths.get("/inventario/ajustes", {}).get("post", {}).get("responses", {})
        and "409" in paths.get("/ventas", {}).get("post", {}).get("responses", {})
        and "precio_compra" not in prod_pub_props
    )

    rc_lint, out_lint, err_lint = run_cmd(["npx", "--no-install", "redocly", "lint", "docs/api/openapi.yaml"])
    html_exists = (ROOT / "docs/api/api-reference.html").is_file() and (ROOT / "docs/api/api-reference.html").stat().st_size > 1000
    d3_6 = rc_lint == 0 and html_exists

    return [
        CriterionResult("D3.1", "D3", 2, d3_1, "OpenAPI 3.1.0 válido con 0 nullable" if d3_1 else f"openapi={spec.get('openapi')}, has_nullable={has_nullable}"),
        CriterionResult("D3.2", "D3", 3, d3_2, f"{len(op_ids)} operationId únicos" if d3_2 else f"missing={missing_op_id}, total={len(op_ids)}, unique={len(set(op_ids))}"),
        CriterionResult("D3.3", "D3", 2, d3_3, "/health/live y /health/ready públicos presentes" if d3_3 else "Faltan endpoints /health/live o /health/ready"),
        CriterionResult("D3.4", "D3", 3, d3_4, "100% schemas response, requestBody y paginación" if d3_4 else f"resp_missing={missing_resp_schema}, req_missing={missing_req_body}, page_missing={list_ops_missing_page}"),
        CriterionResult("D3.5", "D3", 2, d3_5, "writeOnly/readOnly, request_id, 409 Conflict y catálogo sin precio_compra" if d3_5 else "Falta regla OWASP, request_id o 409 en openapi.yaml"),
        CriterionResult("D3.6", "D3", 3, d3_6, "redocly lint 0 errores + api-reference.html generado" if d3_6 else f"redocly rc={rc_lint}, html={html_exists}: {(out_lint + err_lint)[:200]}"),
    ]


def check_d4() -> List[CriterionResult]:
    layers = [
        "backend/composer.json",
        "backend/phpunit.xml",
        "backend/app/Domain",
        "backend/app/Application",
        "backend/app/Infrastructure",
        "backend/app/Presentation/Http",
        "backend/public/index.php",
    ]
    d4_1 = all((ROOT / p).exists() for p in layers)

    login_handler = read_text("backend/app/Application/Auth/LoginCommandHandler.php")
    d4_2 = "intentos_fallidos" in login_handler or "registrarFallo" in login_handler or "MAX_INTENTOS" in login_handler

    cat_repo = read_text("backend/app/Domain/Catalogo/PrendaPublica.php")
    d4_3 = bool(cat_repo) and "precio_compra" not in cat_repo

    venta_handler = read_text("backend/app/Application/Ventas/RegistrarVentaHandler.php")
    venta_entity = read_text("backend/app/Domain/Ventas/Venta.php")
    pdo_venta = read_text("backend/app/Infrastructure/Persistence/PdoVentaRepository.php")
    d4_4 = (
        "TICK-L" in venta_handler or "TICK-L" in pdo_venta
    ) and (
        "Sin Valor Tributario" in venta_entity
        and "FOR UPDATE" in pdo_venta
        and "client_uuid" in venta_handler
    )

    clover_path = Path(tempfile.gettempdir()) / "sysell-clover.xml"
    if clover_path.exists():
        clover_path.unlink()
    rc_unit, out_unit, err_unit = run_cmd(
        ["phpdbg", "-qrr", "backend/bin/run-coverage.php", str(clover_path)],
        timeout=120,
    )
    cov_pct = 0.0
    if rc_unit == 0 and clover_path.is_file():
        tree = ET.parse(clover_path)
        metrics = tree.getroot().find("./project/metrics")
        if metrics is not None:
            stmts = int(metrics.attrib.get("statements", 0))
            covered = int(metrics.attrib.get("coveredstatements", 0))
            cov_pct = (covered / stmts * 100.0) if stmts > 0 else 0.0
    d4_5 = rc_unit == 0 and cov_pct >= 80.0

    # Smoke test HTTP real
    port = find_free_port()
    log_file = Path(tempfile.gettempdir()) / "sysell-smoke-verify.log"
    sqlite_file = Path(tempfile.gettempdir()) / "sysell-smoke-verify.sqlite"
    if log_file.exists():
        log_file.unlink()
    if sqlite_file.exists():
        sqlite_file.unlink()
    env = os.environ.copy()
    env.update({
        "APP_ENV": "test",
        "DB_DRIVER": "sqlite",
        "DB_SQLITE_FILE": str(sqlite_file),
        "APP_TOKEN_SECRET": "test_secret_sysell_unidad2_32_chars_ok",
        "SYSELL_LOG_FILE": str(log_file),
    })
    server = subprocess.Popen(
        ["php", "-S", f"127.0.0.1:{port}", "-t", "backend/public", "backend/public/index.php"],
        cwd=str(ROOT),
        env=env,
        stdout=subprocess.PIPE,
        stderr=subprocess.PIPE,
        text=True,
    )
    smoke_ok = False
    smoke_msg = ""
    try:
        base = f"http://127.0.0.1:{port}/api/v1"
        for _ in range(30):
            try:
                st, _, _ = http_json(f"{base}/health/live")
                if st == 200:
                    break
            except Exception:
                time.sleep(0.1)
        s_live, _, b_live = http_json(f"{base}/health/live")
        s_ready, _, _ = http_json(f"{base}/health/ready")
        s_cat, _, b_cat = http_json(f"{base}/catalogo")
        cat_str = json.dumps(b_cat or {})

        # 3 fallos consecutivos -> 401, 401, 403
        s_f1, _, _ = http_json(f"{base}/auth/login", "POST", {"username": "vendedor1", "password": "wrong", "client_mode": "pos_token"})
        s_f2, _, _ = http_json(f"{base}/auth/login", "POST", {"username": "vendedor1", "password": "wrong", "client_mode": "pos_token"})
        s_f3, _, _ = http_json(f"{base}/auth/login", "POST", {"username": "vendedor1", "password": "wrong", "client_mode": "pos_token"})

        # Login exitoso vendedor2
        s_ok, _, b_ok = http_json(f"{base}/auth/login", "POST", {"username": "vendedor2", "password": "Vendedor1234!", "client_mode": "pos_token"})
        token = ((b_ok or {}).get("data") or {}).get("token", "")
        auth_h = {"Authorization": f"Bearer {token}"}

        # Venta 201 (cliente intenta enviar precio falso, servidor usa precio real 129.90)
        s_v201, _, b_v201 = http_json(
            f"{base}/ventas",
            "POST",
            {
                "client_uuid": "11111111-1111-4111-8111-111111111111",
                "descuento": 0,
                "items": [{"variante_id": 1, "cantidad": 1, "precio_unitario": 1.00}],
                "pagos": [{"metodo_pago_id": 1, "monto": 129.90, "monto_recibido": 150.00}],
            },
            auth_h,
        )
        # Pago inconsistente 422
        s_v422, _, _ = http_json(
            f"{base}/ventas",
            "POST",
            {
                "items": [{"variante_id": 1, "cantidad": 1}],
                "pagos": [{"metodo_pago_id": 1, "monto": 10.00}],
            },
            auth_h,
        )
        # Stock insuficiente 409
        s_v409, _, _ = http_json(
            f"{base}/ventas",
            "POST",
            {
                "items": [{"variante_id": 1, "cantidad": 9999}],
                "pagos": [{"metodo_pago_id": 1, "monto": 1298870.10}],
            },
            auth_h,
        )

        logs_raw = log_file.read_text(encoding="utf-8") if log_file.is_file() else ""
        has_redacted = "[REDACTED]" in logs_raw and "request_id" in logs_raw and "Vendedor1234!" not in logs_raw
        venta_total = (((b_v201 or {}).get("data") or {}).get("total"))

        smoke_ok = (
            s_live == 200
            and s_ready == 200
            and s_cat == 200
            and "precio_compra" not in cat_str
            and (s_f1, s_f2, s_f3) == (401, 401, 403)
            and s_ok == 200
            and bool(token)
            and s_v201 == 201
            and float(venta_total or 0) == 129.90
            and s_v422 == 422
            and s_v409 == 409
            and has_redacted
            and bool((b_live or {}).get("request_id"))
        )
        smoke_msg = (
            f"live={s_live}, ready={s_ready}, cat={s_cat}, lock=({s_f1},{s_f2},{s_f3}), "
            f"login={s_ok}, venta201={s_v201}(total={venta_total}), 422={s_v422}, 409={s_v409}, redacted={has_redacted}"
        )
    except Exception as exc:
        smoke_msg = f"Error smoke HTTP: {exc}"
    finally:
        server.terminate()
        try:
            server.wait(timeout=3)
        except subprocess.TimeoutExpired:
            server.kill()
        if sqlite_file.exists():
            sqlite_file.unlink()

    return [
        CriterionResult("D4.1", "D4", 3, d4_1, "Clean Architecture (4 capas) + CQRS presente" if d4_1 else "Faltan capas en backend/"),
        CriterionResult("D4.2", "D4", 3, d4_2, "Bloqueo al 3er fallo consecutivo implementado" if d4_2 else "Falta lógica RF-06 en LoginCommandHandler"),
        CriterionResult("D4.3", "D4", 3, d4_3, "Catálogo público excluye precio_compra" if d4_3 else "Posible fuga de precio_compra en PrendaPublica"),
        CriterionResult("D4.4", "D4", 4, d4_4, "Venta POS ACID, FOR UPDATE, client_uuid y ticket RF-76" if d4_4 else "Faltan controles ACID/API3 en Ventas"),
        CriterionResult("D4.5", "D4", 4, d4_5, f"PHPUnit OK con cobertura de líneas = {cov_pct:.2f}% (>= 80%)" if d4_5 else f"PHPUnit rc={rc_unit}, cov={cov_pct:.2f}%: {out_unit[-250:]}"),
        CriterionResult("D4.6", "D4", 3, smoke_ok, smoke_msg),
    ]


def check_d5() -> List[CriterionResult]:
    acuerdo = read_text("docs/acuerdos/acuerdo_trabajo_equipo.md")
    pr_tpl = read_text(".github/PULL_REQUEST_TEMPLATE.md")
    hrt_doc = read_text("docs/code_review_matriz_hrt.md")

    tags = ["[Bloqueante]", "[Importante]", "[Nit]", "[Pregunta]", "P0", "P1", "P2", "P3", "LGTM", "HRT"]
    d5_1 = all(t in acuerdo for t in tags)
    d5_2 = all(t in pr_tpl for t in ["[Bloqueante]", "[Importante]", "[Nit]", "[Pregunta]", "RED", "GREEN", "REFACTOR", "AAA", "OBS-01", "LGTM"])
    d5_3 = bool(hrt_doc) and all(t in hrt_doc for t in ["OBS-01", "OBS-02", "OBS-03", "LGTM", "TDD"])

    return [
        CriterionResult("D5.1", "D5", 3, d5_1, "Taxonomía HRT P0-P3 formalizada en acuerdo" if d5_1 else "Faltan etiquetas HRT en acuerdo_trabajo_equipo.md"),
        CriterionResult("D5.2", "D5", 4, d5_2, "PR template incluye HUD TDD + HRT + OBS-01..N + LGTM" if d5_2 else "Falta HUD TDD o HRT en PULL_REQUEST_TEMPLATE.md"),
        CriterionResult("D5.3", "D5", 3, d5_3, "Matriz OBS-01..N documentada con remediación TDD" if d5_3 else "Falta docs/code_review_matriz_hrt.md completo"),
    ]


def check_d6() -> List[CriterionResult]:
    files_to_scan = [
        "docker-compose.yml",
        "backend/Dockerfile",
        "scripts/render_diagrams.sh",
        ".github/workflows/docs-validation.yml",
        ".github/workflows/publish-image.yml",
    ]
    bad_latest = []
    for rel in files_to_scan:
        lines = [ln for ln in read_text(rel).splitlines() if not ln.lstrip().startswith("#")]
        txt = "\n".join(lines)
        if ":latest" in txt or "releases/latest" in txt:
            bad_latest.append(rel)
    render_sh = read_text("scripts/render_diagrams.sh")
    untagged_render = (
        ("plantuml/plantuml " in render_sh or "plantuml/plantuml\n" in render_sh)
        or ("minlag/mermaid-cli " in render_sh or "minlag/mermaid-cli\n" in render_sh)
    )
    d6_1 = not bad_latest and not untagged_render

    df = read_text("backend/Dockerfile")
    from_count = len(re.findall(r"^FROM\s+", df, re.MULTILINE))
    user_lines = re.findall(r"^USER\s+(\S+)", df, re.MULTILINE)
    d6_2 = (
        from_count >= 2
        and bool(user_lines)
        and all(u.lower() not in {"root", "0"} for u in user_lines)
        and "HEALTHCHECK" in df
        and "STOPSIGNAL SIGTERM" in df
        and (ROOT / ".dockerignore").is_file()
        and (ROOT / "backend/.dockerignore").is_file()
    )

    dc = load_yaml_via_ruby(ROOT / "docker-compose.yml") if (ROOT / "docker-compose.yml").is_file() else {}
    svcs = dc.get("services", {})
    mysql_svc = svcs.get("mysql", {})
    pma_svc = svcs.get("phpmyadmin", {})
    api_svc = svcs.get("api", {})
    d6_3 = (
        "healthcheck" in mysql_svc
        and isinstance(pma_svc.get("depends_on"), dict)
        and pma_svc["depends_on"].get("mysql", {}).get("condition") == "service_healthy"
        and "healthcheck" in api_svc
        and isinstance(api_svc.get("depends_on"), dict)
        and api_svc["depends_on"].get("mysql", {}).get("condition") == "service_healthy"
    )

    f12 = read_text("docs/arquitectura_12_factor.md")
    romans = ["I", "II", "III", "IV", "V", "VI", "VII", "VIII", "IX", "X", "XI", "XII"]
    d6_4 = bool(f12) and all(f"**{r}**" in f12 for r in romans)

    return [
        CriterionResult("D6.1", "D6", 3, d6_1, "0 usos de :latest ni imágenes sin tag" if d6_1 else f"latest={bad_latest}, untagged_render={untagged_render}"),
        CriterionResult("D6.2", "D6", 3, d6_2, f"Dockerfile multi-stage ({from_count} stages), USER {user_lines}, HEALTHCHECK, SIGTERM, .dockerignore" if d6_2 else "Incumplimiento en backend/Dockerfile o .dockerignore"),
        CriterionResult("D6.3", "D6", 2, d6_3, "healthcheck en mysql/api + condition: service_healthy" if d6_3 else "Falta healthcheck o service_healthy en docker-compose.yml"),
        CriterionResult("D6.4", "D6", 2, d6_4, "Matriz de 12 Factores verificada" if d6_4 else "Falta docs/arquitectura_12_factor.md completo"),
    ]


def check_d7() -> List[CriterionResult]:
    ci_path = ROOT / ".github/workflows/docs-validation.yml"
    pub_path = ROOT / ".github/workflows/publish-image.yml"
    ci_txt = read_text(".github/workflows/docs-validation.yml")
    pub_txt = read_text(".github/workflows/publish-image.yml")

    if not ci_txt or not pub_txt:
        return [CriterionResult(f"D7.{i}", "D7", pts, False, "Falta workflow CI/CD") for i, pts in [(1, 2), (2, 2), (3, 3), (4, 3)]]

    ci = load_yaml_via_ruby(ci_path)
    pub = load_yaml_via_ruby(pub_path)
    # Ruby YAML carga `on:` como booleano `true` -> clave JSON `"true"`
    on_ci = ci.get("on") or ci.get("true") or ci.get(True) or {}
    push_paths = (on_ci.get("push") or {}).get("paths") or []
    d7_1 = (
        ci.get("permissions", {}).get("contents") == "read"
        and "workflow_dispatch" in on_ci
        and "concurrency" in ci
        and "backend/**" in push_paths
        and "docker-compose.yml" in push_paths
    )

    d7_2 = (
        "npm ci" in ci_txt
        and "npm install -g" not in ci_txt
        and "releases/latest" not in ci_txt
        and "plantuml-" in ci_txt
    )

    d7_3 = (
        "redocly lint" in ci_txt
        and "phpunit" in ci_txt
        and "80" in ci_txt
        and "docker build" in ci_txt
    )

    on_pub = pub.get("on") or pub.get("true") or pub.get(True) or {}
    push_branches = (on_pub.get("push") or {}).get("branches") or []
    pub_jobs = pub.get("jobs", {})
    has_pkg_write = any((j.get("permissions") or {}).get("packages") == "write" for j in pub_jobs.values())
    d7_4 = (
        push_branches == ["main"]
        and has_pkg_write
        and "ghcr.io" in pub_txt
        and "github.sha" in pub_txt
        and "digest" in pub_txt.lower()
    )

    return [
        CriterionResult("D7.1", "D7", 2, d7_1, "Permisos read, workflow_dispatch, concurrency y paths ampliados" if d7_1 else "Faltan controles en trigger/permisos de docs-validation.yml"),
        CriterionResult("D7.2", "D7", 2, d7_2, "Dependencias CI fijadas con npm ci y versiones explícitas" if d7_2 else "Dependencias sin fijar en CI"),
        CriterionResult("D7.3", "D7", 3, d7_3, "CI ejecuta redocly lint, PHPUnit >=80% y docker build" if d7_3 else "Falta algún gate bloqueante en docs-validation.yml"),
        CriterionResult("D7.4", "D7", 3, d7_4, "publish-image.yml separado solo en main con packages: write y digest GHCR" if d7_4 else "Error en configuración de publish-image.yml"),
    ]


def check_d8() -> List[CriterionResult]:
    matriz_tsk = read_text("docs/historias_de_usuario/matriz_tasks_sprint_backlog.md")
    ruta = read_text("docs/sprints/ruta_critica_y_dependencias.md")
    d8_1 = (
        "Trunk-Based Development" in matriz_tsk
        and "redocly" in matriz_tsk.lower()
        and "TDD" in matriz_tsk
        and "12-Factor" in matriz_tsk
        and "Slice Vertical" in ruta
    )

    rc_md, out_md, err_md = run_cmd(
        ["npx", "--no-install", "markdownlint-cli2", "--config", ".markdownlint-cli2.jsonc", "docs/**/*.md", "!docs/legacy_v1.0/**", "*.md"]
    )
    # Link check local rápido en python (archivos y anclas internas) para no depender de paquete npm si faltara
    rc_links, out_links, err_links = run_cmd(
        ["python3", "-c", r"""
import os, re, sys, urllib.parse
from pathlib import Path
root = Path('.')
files = [root/'README.md', root/'INFORME_ANALISIS_Y_MEJORAS.md', root/'CONTRIBUTING.md', root/'SECURITY.md', root/'CODE_OF_CONDUCT.md', root/'CHANGELOG.md']
files += [p for p in (root/'docs').rglob('*.md') if 'legacy_v1.0' not in p.parts]
broken = []
for f in files:
    if not f.exists(): continue
    txt = f.read_text(encoding='utf-8')
    txt_no_code = re.sub(r'```.*?```', '', txt, flags=re.S)
    for m in re.finditer(r'\[[^\]]+\]\(([^)]+)\)', txt_no_code):
        target = m.group(1).strip().split(' ')[0]
        if target.startswith(('http://','https://','mailto:','#')): continue
        path_part = urllib.parse.unquote(target.split('#')[0])
        if not path_part: continue
        resolved = (f.parent / path_part).resolve()
        if not resolved.exists():
            broken.append(f'{f}: {target}')
if broken:
    print('\n'.join(broken)); sys.exit(1)
"""]
    )
    d8_2 = rc_md == 0 and rc_links == 0

    cap10 = read_text("informe/capitulos/capitulo10_devops_conclusiones.tex")
    pdf_ok = (ROOT / "informe/main.pdf").is_file() and (ROOT / "informe/main.pdf").stat().st_size > 100_000
    d8_3 = pdf_ok and "ghcr" in cap10.lower() and "redocly" in cap10.lower()

    gi = read_text(".gitignore")
    seeds = read_text("database/seeds.sql")
    ds03 = read_text("docs/diagramas_secuencia/codigo_puml/ds_03_transaccion_venta_pos.puml")
    ds04 = read_text("docs/diagramas_secuencia/codigo_puml/ds_04_ajuste_inventario_kardex.puml")
    std_arq = read_text("docs/estandares_arquitectura/estandares_arquitectura_desarrollo.md")
    ep03 = read_text("docs/historias_de_usuario/EP-03_inventario_kardex_alertas.md")
    ep04 = read_text("docs/historias_de_usuario/EP-04_punto_de_venta_pos.md")
    cp_doc = read_text("docs/casos_de_prueba.md")

    seeds_clean = "Admin1234!" not in seeds and "Vendedor1234!" not in seeds
    http409_synced = (
        "HTTP 400" not in ds03
        and "HTTP 400" not in ds04
        and "HTTP 400" not in ep03
        and "HTTP 400" not in ep04
        and "HTTP 400" not in cp_doc
        and '"request_id"' in std_arq
    )
    d8_4 = "guias/" in gi and "backend/vendor/" in gi and "backend/coverage.xml" in gi and seeds_clean and http409_synced

    return [
        CriterionResult("D8.1", "D8", 3, d8_1, "Backlog y Ruta Crítica actualizados con Unidad II" if d8_1 else "Faltan referencias Unidad II en backlog/ruta crítica"),
        CriterionResult("D8.2", "D8", 3, d8_2, "markdownlint-cli2 (0 errores) y enlaces locales íntegros" if d8_2 else f"md_rc={rc_md} ({(out_md+err_md)[:150]}), links_rc={rc_links} ({out_links[:150]})"),
        CriterionResult("D8.3", "D8", 2, d8_3, "informe/capitulo10 y main.pdf actualizados" if d8_3 else "Falta actualizar cap10 o recompilar informe/main.pdf"),
        CriterionResult("D8.4", "D8", 2, d8_4, ".gitignore, seeds sin claves en claro y HTTP 409/request_id sincronizados" if d8_4 else f"Falló higiene/sync: seeds_clean={seeds_clean}, http409_synced={http409_synced}"),
    ]


def main() -> int:
    checks: List[Callable[[], List[CriterionResult]]] = [
        check_d1, check_d2, check_d3, check_d4, check_d5, check_d6, check_d7, check_d8
    ]
    results: List[CriterionResult] = []
    for fn in checks:
        results.extend(fn())

    total_pts = sum(r.points for r in results)
    earned_pts = sum(r.points for r in results if r.passed)

    dims: Dict[str, List[CriterionResult]] = {}
    for r in results:
        dims.setdefault(r.dim, []).append(r)

    print("=" * 84)
    print("VERIFICADOR AUTOMATIZADO — RÚBRICA EXTENSA UNIDAD II + ESIS (SYSELL Web v2.0)")
    print("=" * 84)
    failed_gates = 0
    for dim, items in dims.items():
        d_earned = sum(i.points for i in items if i.passed)
        d_total = sum(i.points for i in items)
        gate_pass = all(i.passed for i in items)
        if not gate_pass:
            failed_gates += 1
        gate_label = "GATE PASS" if gate_pass else "GATE FAIL"
        print(f"\n[{dim}] {d_earned}/{d_total} pts — {gate_label}")
        for it in items:
            mark = "PASS" if it.passed else "FAIL"
            print(f"  - {it.cid:<5} [{mark}] ({it.points} pts): {it.detail}")

    print("\n" + "=" * 84)
    print(f"PUNTAJE FINAL: {earned_pts} / {total_pts} pts | GATES FALLIDOS: {failed_gates} / {len(dims)}")
    print("=" * 84)
    return 0 if (earned_pts == total_pts and failed_gates == 0) else 1


if __name__ == "__main__":
    sys.exit(main())
